# RobotSaaS — Metering & Kuota Paket (spec)

Status: **desain disepakati, belum diimplement.** Definisi paket sudah masuk `PlanSeeder`.

---

## 1. Paket & kuota

| Paket | posts | images | wa_replies | Periode | Harga |
|---|---|---|---|---|---|
| **Free (Trial)** | 30 | 30 | 50 | **sekali, 14 hari** | Gratis |
| Pro | 300 | 300 | 1.000 | per bulan (rolling 30 hari) | Rp 149rb |
| Business | ∞ (null) | ∞ | ∞ | per bulan | Rp 499rb |

`null` = tanpa batas. Disimpan di `plans.limits` (JSON).

**Free = trial 14 hari SEKALI.** Jatah di atas berlaku untuk seluruh masa trial (bukan bulanan, tidak reset). Trial berakhir saat **14 hari lewat ATAU jatah habis** (mana lebih dulu) → wajib **upgrade** ke paket berbayar. Tidak ada paket gratis permanen.

## 2. Metrik yang dihitung (3)

| Metrik | Dihitung saat | Catatan |
|---|---|---|
| `posts` | tiap platform berhasil dipublish | **Per platform**: FB+IG sekaligus = **2** |
| `images` | tiap generate gambar AI sukses | upload gambar sendiri **TIDAK** dihitung |
| `wa_replies` | tiap balasan AI terkirim ke WA | balas manual operator **TIDAK** dihitung |

**Gratis (tak dihitung):** caption teks AI, upload gambar, balas manual, terima pesan masuk.

## 3. Periode kuota

**Trial (Free):** TIDAK ada reset. Satu jendela `created_at` → `created_at + 14 hari`. Counter dihitung sekali untuk seluruh masa trial. Lewat 14 hari → `status = expired`.

**Berbayar (Pro/Business):** rolling 30 hari dari awal langganan.
- Anchor = `subscription.started_at` (atau `tenants.created_at` sebelum ada billing).
- Periode aktif = jendela 30 hari yang memuat `now`.
- Lewat periode → counter mulai dari 0 lagi (otomatis karena di-key per periode).

`period_start(now) = anchor + floor((now - anchor) / 30hari) * 30hari`

## 4. Perilaku saat kuota / trial habis

**Per metrik habis (kuota):**

| Metrik habis | Perilaku |
|---|---|
| `posts` | tombol Posting nonaktif + banner "Kuota habis — Upgrade". Fitur lain (yang kuotanya masih) tetap jalan. |
| `images` | tombol Generate gambar nonaktif + ajakan upgrade. Upload sendiri tetap boleh. |
| `wa_replies` | **AI berhenti membalas WA**; pesan tetap masuk & tersimpan; operator masih bisa balas manual. |

**Trial 14 hari berakhir (waktu habis):** `tenants.status = expired`. SEMUA fitur produktif diblok (posting, generate, AI reply). Yang tetap bisa diakses: halaman **Upgrade/Billing**, data lama (read-only). Data tidak dihapus. Middleware `tenant` cek status → redirect ke halaman upgrade bila expired.

Selalu tampilkan sisa kuota + sisa hari trial (mis. "12/30 posting · trial 5 hari lagi") + CTA upgrade.

## 5. Sketsa implementasi (untuk nanti)

**Tabel `usage_counters`:**
```
id, tenant_id, metric (posts|images|wa_replies), period_start (date),
count (unsigned int), timestamps
UNIQUE(tenant_id, metric, period_start)
```

**Service `Quota` (per tenant aktif):**
- `remaining(metric): ?int` — null bila unlimited; else limit − count periode aktif
- `allow(metric, n=1): bool` — cek cukup
- `record(metric, n=1): void` — increment counter periode aktif (upsert)

**Titik pasang (hook):**
- `posts` → di `PostController@store`, setelah tiap platform sukses (`record('posts')` per platform). Cek `allow` sebelum publish tiap platform.
- `images` → di `PostController@generateImage`, cek sebelum panggil, `record` setelah sukses.
- `wa_replies` → di `ChatAutoReply::handle`, cek sebelum generate; `record` setelah terkirim. Bila habis → skip auto-reply (pesan tetap tersimpan).

**UI:** kartu sisa kuota di Dashboard + banner di Compose/Inbox saat mendekati/habis. Disable tombol terkait.

**Catatan:** enforcement ini bagian dari fitur **Billing + metering** di TODO. Pembayaran (Midtrans/Stripe) menyusul; untuk sekarang upgrade bisa manual oleh admin (ubah `tenant.plan_id`).
