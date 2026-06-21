# SaaS Multi-Tenant — Dokumen Desain Awal

> Riset untuk menjadikan **chatbot-crm** (saat ini single-tenant, milik Aterra Realty)
> menjadi **SaaS omnichannel CRM multi-client**.
>
> **Model tenancy yang dipilih:** Single-DB + `tenant_id` + global scope.
> Dokumen ini ditulis di repo lama sebagai titik mulai; pindahkan ke repo baru saat eksekusi.

---

## 1. Prinsip dasar

| Hal | Single-tenant (sekarang) | Multi-tenant (target) |
|---|---|---|
| Pemilik data | 1 bisnis (Aterra) | banyak tenant, terisolasi |
| Kredensial (WA/Meta/AI key) | global di tabel `settings` | per-tenant |
| Config | di-override saat boot (`SettingsServiceProvider`) | resolve **per-request** dari tenant aktif |
| Webhook | 1 endpoint, 1 kredensial | 1 endpoint, **routing ke tenant** by Page/IG/WA id |
| Onboarding | manual (CLI paste token) | **OAuth self-service** |
| Eksekusi AI | sinkron di dalam webhook | **queue/jobs** per tenant |
| Billing | tidak ada | paket + metering + langganan |

**Aturan emas:** setiap baris data milik tepat satu tenant. Tidak ada query yang
boleh berjalan tanpa konteks tenant (kecuali tabel global: `tenants`, `users`, `plans`).

---

## 2. Skema database

### 2.1 Tabel tenancy baru

```
tenants
  id, name, slug (unik), status (trial|active|suspended),
  plan_id (fk plans), trial_ends_at, timestamps

users
  id, name, email (unik), password,
  timestamps
  // user bisa milik >1 tenant → lewat pivot

tenant_user (pivot)
  tenant_id, user_id, role (owner|admin|agent), timestamps

plans
  id, name, price, limits (json: max_messages, max_channels, ai_quota), timestamps

subscriptions
  id, tenant_id, plan_id, provider (stripe|midtrans),
  provider_ref, status, current_period_end, timestamps

usage_counters            // metering untuk billing
  id, tenant_id, period (YYYY-MM),
  ai_text_calls, ai_image_calls, messages_in, messages_out, timestamps
```

### 2.2 Mapping inbound → tenant (kunci routing webhook)

```
channel_connections        // 1 baris = 1 channel milik 1 tenant
  id, tenant_id,
  channel (whatsapp|messenger|instagram),
  external_id,             // Page ID / IGSID / nomor WA device → INDEX UNIK
  access_token (encrypted),
  token_expires_at,        // untuk auto-refresh IG (60 hari)
  app_secret (encrypted),  // verifikasi signature per koneksi bila perlu
  webhook_secret,
  meta (json),
  timestamps
  UNIQUE(channel, external_id)
```

> `external_id` inilah jembatan dari payload webhook ke tenant. Lihat §4.

### 2.3 Tabel domain yang sudah ada → tambah `tenant_id`

Tambahkan kolom `tenant_id` (fk, indexed) + global scope ke:
`contacts`, `conversations`, `messages`, `lead_scores`, `listings`, `settings`, `posts`.

```php
// migration pola
Schema::table('contacts', function (Blueprint $t) {
    $t->foreignId('tenant_id')->after('id')->constrained()->cascadeOnDelete();
    $t->index('tenant_id');
});
```

> **`settings` jadi per-tenant**: ganti unik `code` → unik `(tenant_id, code)`.
> Kredensial channel pindah ke `channel_connections`; `settings` cukup untuk
> brand, persona, toggle, dan preferensi non-rahasia.

---

## 3. Tenant context & isolasi

### 3.1 Resolusi konteks tenant

Dua jalur masuk, dua cara resolve:

1. **Dashboard (user login)** → tenant dari sesi user (`tenant_user`).
   Middleware `SetTenantFromUser` set `Tenant::current()`.
2. **Webhook (tanpa login)** → tenant dari payload (Page/IG/WA id) lewat
   `channel_connections.external_id`. Lihat §4.

### 3.2 Global scope (cegah kebocoran data)

```php
// app/Models/Concerns/BelongsToTenant.php
trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $q) {
            if ($id = app('tenant')?->id) {
                $q->where($q->getModel()->getTable().'.tenant_id', $id);
            }
        });
        static::creating(function ($model) {
            if (! $model->tenant_id && $id = app('tenant')?->id) {
                $model->tenant_id = $id;
            }
        });
    }
}
```

> Pakai `stancl/tenancy` **atau** `spatie/laravel-multitenancy` agar binding
> `app('tenant')`, switching, dan cache/queue tagging tertangani matang —
> tapi trait di atas adalah inti konsepnya bila mau ringan.

### 3.3 Bongkar pola config-override global

`SettingsServiceProvider` sekarang menulis `config()` sekali saat boot — **tidak
boleh** di multi-tenant (config global per-proses, bocor antar request).

Ganti jadi **service resolve per-request**:

```php
// SEBELUM: config('services.meta.page_access_token')  ← global
// SESUDAH:
class TenantCredentials
{
    public function meta(string $channel): ChannelConnection
    {
        return app('tenant')->channelConnections()
            ->where('channel', $channel)->firstOrFail();
    }
}
// MetaService di-inject TenantCredentials, ambil token tenant aktif tiap dipakai.
```

---

## 4. Routing webhook → tenant

Satu endpoint global per platform tetap dipakai. Yang berubah: **identifikasi
tenant dari payload sebelum proses.**

```
POST /api/webhooks/meta
  payload.entry[].id              → Page ID (messenger) / IGSID (instagram)
  → channel_connections.external_id → tenant_id
  → set Tenant::current(tenant)
  → verifikasi signature pakai app_secret koneksi itu
  → MetaInboundService (sekarang tenant-aware)

POST /api/webhooks/wablas (atau fonnte)
  payload.deviceId / nomor tujuan → channel_connections.external_id → tenant
```

Pseudokode middleware:

```php
public function handle(Request $req, Closure $next)
{
    $externalId = $this->extractExternalId($req);     // per platform
    $conn = ChannelConnection::withoutGlobalScopes()
        ->where('external_id', $externalId)->first();
    abort_unless($conn, 404);
    app()->instance('tenant', $conn->tenant);          // set konteks
    $req->attributes->set('connection', $conn);
    return $next($req);
}
```

> Catatan: query `channel_connections` di sini **harus** `withoutGlobalScopes()`
> karena belum ada tenant saat resolve.

---

## 5. OAuth self-service onboarding (bagian terberat)

Ganti `meta:setup-page-token` (manual CLI) dengan flow klik-tombol di dashboard.

### 5.1 Facebook / Instagram (Facebook Login for Business)
1. Klien klik **"Connect Facebook/Instagram"** → redirect ke dialog OAuth Meta
   (scope: `pages_messaging`, `pages_manage_metadata`, `pages_manage_engagement`,
   `pages_read_engagement`, `instagram_basic`, `instagram_manage_messages`, dst).
2. Callback → tukar `code` → **long-lived user token** → ambil `me/accounts`
   → simpan **page access token** per Page ke `channel_connections`.
3. Auto **subscribe webhook** (`subscribed_apps`, field `messages`, `feed`) via API
   — gantikan `meta:subscribe-page` manual.
4. IG: simpan `token_expires_at`; job harian refresh 10 hari sebelum kedaluwarsa
   (logika `meta:refresh-ig-token` sekarang → iterasi semua koneksi IG).

### 5.2 WhatsApp
- **WhatsApp Cloud API (Embedded Signup)** → ideal untuk SaaS, OAuth penuh.
- Atau tetap **Wablas/Fonnte** per-tenant: klien paste API key device-nya
  → simpan di `channel_connections`. Lebih cepat untuk MVP.

> ⚠️ Realita: jangkauan publik Meta butuh **App Review + Business Verification**.
> Sudah jadi blocker di single-tenant; di SaaS ini wajib diselesaikan lebih awal.

---

## 6. Queue & metering

- Semua AI inbound (`AiReply::generate`) pindah ke **job** (`HandleInboundMessage`)
  → webhook balas 200 cepat, AI jalan di worker. Hindari timeout & isolasi beban.
- Job di-tag tenant; set `app('tenant')` di awal `handle()` dari `tenant_id` payload job.
- Tiap pemanggilan AI → increment `usage_counters` (text/image) untuk billing & limit plan.
- **Scheduler global** (lead scoring, refresh IG token) → iterasi semua tenant aktif,
  bukan satu kredensial.

---

## 7. Billing

- Provider: **Stripe** (global) atau **Midtrans** (Indonesia).
- `plans` mendefinisikan limit (pesan/bulan, jumlah channel, kuota AI).
- Enforce limit via cek `usage_counters` vs `plan.limits` sebelum proses.
- Trial → `tenants.trial_ends_at`; suspend saat lewat & belum bayar.
- Opsi **BYOK** (klien bawa AI key sendiri) → kurangi risiko biaya AI-mu.

---

## 8. Apa yang diangkut dari repo lama (≈40% sudah jadi)

| Komponen | Status | Aksi di repo baru |
|---|---|---|
| `WhatsappGateway` contract + Fonnte/Wablas | ✅ matang | inject kredensial per-tenant |
| `MetaService` (channel-aware) | ✅ matang | ambil token dari `channel_connections` |
| `AiReply`, `AiPersona`, `LeadScoringService`, `PostWriter` | ✅ modular & brand-configurable | tambah tenant context + metering |
| Domain model (Contact/Conversation/Message/LeadScore/Post) | ✅ | + `tenant_id` + global scope |
| Konsep DB-driven settings | ✅ | per-tenant (`tenant_id, code`) |
| `SettingsServiceProvider` boot-override | ❌ tidak dipakai | ganti `TenantCredentials` per-request |
| Inbound sinkron | ⚠️ refactor | pindah ke queue |

---

## 9. Urutan eksekusi (fondasi dulu)

1. **Auth + model Tenant + `tenant_user` + global scope** ← tak bisa dilewati.
2. `tenant_id` di semua tabel domain + trait `BelongsToTenant`.
3. **Settings & kredensial per-tenant** (`channel_connections`, bongkar config-override).
4. **Webhook → routing tenant** (middleware resolve by `external_id`).
5. **OAuth self-service onboarding** (Meta dulu, lalu WA Embedded Signup).
6. **Queue** untuk semua AI inbound + **metering**.
7. **Billing** (plan, langganan, enforce limit).

> MVP riset bisa berhenti di langkah 4–5 (multi-tenant fungsional, onboarding
> minimal/manual) sebelum investasi billing penuh.

---

## 10. Risiko & catatan

- **Kebocoran data antar tenant** = bug paling fatal. Tulis test yang memastikan
  query model selalu ter-scope; pertimbangkan `tenant_id` non-null + FK ketat.
- **App Review/Business Verification Meta** = jalur kritis paling lama → mulai paralel.
- **Biaya AI** bisa meledak tanpa metering/limit → pasang sejak awal atau BYOK.
- `withoutGlobalScopes()` hanya di titik resolusi tenant (webhook, login) — jangan
  tersebar, agar isolasi tetap terjaga.

