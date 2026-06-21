# RobotSaaS — TODO & Status

SaaS omnichannel multi-tenant (posting sosial media + CRM WhatsApp).
Stack: Laravel 13 (PHP 8.4/Herd), MySQL `chatbot_saas`. Semua fitur TDD — **80 Feature test hijau**.

> Catatan dev: jalankan artisan/test dari **dalam folder ini** (autoloader bentrok dgn chatbot-crm). Pakai PHP 8.4 Herd, bukan XAMPP 8.2.

---

## ✅ Selesai

- [x] **Fondasi multi-tenant** — `Tenancy` service, trait `BelongsToTenant` (global scope + auto-isi tenant_id)
- [x] **Auth + registrasi** — daftar otomatis buat Tenant (trial 14 hari, paket Free) + owner
- [x] **Admin panel** (`/admin`) — lintas-tenant, kelola tenant + onboarding WhatsApp (Model A); gate via `ADMIN_EMAILS`
- [x] **Kredensial per-tenant** — `channel_connections` (token terenkripsi) + `TenantCredentials`
- [x] **OAuth Meta onboarding** — connect FB Page + Instagram (posting-only scopes); verified live
- [x] **Posting FB + Instagram** — `TenantContentPublisher` (pakai token tenant); verified live (FB+IG)
- [x] **Caption AI** — `CaptionGenerator` (Gemini REST, standalone); verified live
- [x] **Generate gambar AI** — `ImageGenerator` (OpenRouter `google/gemini-2.5-flash-image`); verified live
- [x] **Upload gambar** (compose + per-produk) — disk `public_uploads` (tanpa symlink, ramah hosting)
- [x] **Brand & persona per-tenant** — caption pakai brand/tone tiap tenant
- [x] **WhatsApp CRM** — gateway Wablas/Fonnte per-tenant, inbound→lead, AI auto-reply (persona chat + jeda global), Inbox operator (balas manual + toggle AI)
- [x] **Produk & Kategori** per-tenant (+ foto produk)
- [x] **Produk → AI** — AI balas chat & buat caption dari katalog produk (harga/stok)
- [x] **Pipeline / CRM stages** — kanban (Baru→Terkualifikasi→Negosiasi→Closing→Selesai)

---

## ⬜ Belum — "skala & rapi"

- [ ] **Team/anggota + tenant switcher** — undang user ke 1 workspace (role owner/admin/agent), kelola anggota, switcher pindah workspace (pivot `tenant_user` sudah ada)
- [ ] **Queue untuk AI inbound** — pindahkan auto-reply WhatsApp ke background job (webhook balas cepat, tahan saat ramai). Butuh worker di hosting (cron/supervisor)
- [ ] **Jadwal posting** — post FB/IG terjadwal (kolom `scheduled_at` + status, scheduler publish yg jatuh tempo)

## ⬜ Belum — lain

- [ ] **Deploy ke hosting** — UNLOCK penting: WhatsApp inbound (Wablas POST webhook) + posting **gambar** ke Meta (Meta ambil URL gambar) hanya jalan saat app publik
- [ ] **Billing + metering** — enforce kuota paket + catat pemakaian + pembayaran (Midtrans/Stripe). Spec kuota sudah disepakati → lihat **[METERING.md](METERING.md)** (Free: 30 post / 30 gambar / 50 balas WA per 30 hari; posting per platform; reset rolling 30 hari)
- [ ] **Lead scoring** — skor otomatis lead (panas/hangat/dingin); field `temperature`/`score` sudah ada
- [ ] **Dashboard statistik** — angka lead, chat, postingan
- [ ] **Refresh token Meta otomatis** — IG token ~60 hari (`isExpiring()` sudah ada, scheduler belum)

---

## 📝 Catatan penting (saat deploy)

- **Gambar & WhatsApp butuh host publik.** Lokal: bisa diuji via cloudflared tunnel. Hosting: pastikan domain publik.
- **Meta app** robotsaas = "RoboSaas" (App ID `1534163271434615`, **Development mode**) — cukup utk ≤beberapa klien beta tanpa App Review/NIB. Set OAuth Redirect URI sesuai domain hosting.
- **Webhook URL** WhatsApp: `https://<domain>/api/webhooks/wablas` (atau `/fonnte`) — pasang di dashboard Wablas + daftarkan via `/admin` atau `php artisan wa:connect`.
- **Storage**: gambar di `public/uploads` (tanpa symlink). Pastikan folder writable.
- **`.env`**: `APP_URL` = domain hosting; isi `GEMINI_API_KEY`, `OPENROUTER_API_KEY`, `META_*`, `ADMIN_EMAILS`.
- **Test**: `phpunit.xml` mengosongkan key eksternal + `Http::preventStrayRequests()` → test tak pernah panggil API nyata.

---

## 🔭 Berikutnya

Sistem dicukupkan dulu di sini. **Tahap selanjutnya: bahas DESAIN** (arah produk / arsitektur / UI) sebelum lanjut coding.
