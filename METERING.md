# RobotSaaS — Metering & Kuota Paket (spec)

Status: **desain disepakati, belum diimplement.** Definisi paket sudah masuk `PlanSeeder`.

---

## 1. Paket & kuota (per periode bulanan)

| Paket | posts | images | wa_replies | Harga |
|---|---|---|---|---|
| Free | 30 | 30 | 50 | Gratis |
| Pro | 300 | 300 | 1.000 | Rp 149rb |
| Business | ∞ (null) | ∞ | ∞ | Rp 499rb |

`null` = tanpa batas. Disimpan di `plans.limits` (JSON).

## 2. Metrik yang dihitung (3)

| Metrik | Dihitung saat | Catatan |
|---|---|---|
| `posts` | tiap platform berhasil dipublish | **Per platform**: FB+IG sekaligus = **2** |
| `images` | tiap generate gambar AI sukses | upload gambar sendiri **TIDAK** dihitung |
| `wa_replies` | tiap balasan AI terkirim ke WA | balas manual operator **TIDAK** dihitung |

**Gratis (tak dihitung):** caption teks AI, upload gambar, balas manual, terima pesan masuk.

## 3. Periode reset: **rolling 30 hari dari tanggal mulai tenant**

- Anchor = `tenants.created_at` (atau `subscription.started_at` saat sudah ada billing).
- Periode aktif = jendela 30 hari yang memuat `now`, dihitung dari anchor.
- Saat periode lewat → kuota terhitung mulai dari 0 lagi (otomatis karena counter di-key per periode).

`period_start(now) = anchor + floor((now - anchor) / 30hari) * 30hari`

## 4. Perilaku saat kuota habis

| Metrik habis | Perilaku |
|---|---|
| `posts` | tombol Posting nonaktif + banner "Kuota habis — Upgrade". Caption/gambar tetap boleh (kalau kuotanya masih). |
| `images` | tombol Generate gambar nonaktif + ajakan upgrade. Upload sendiri tetap boleh. |
| `wa_replies` | **AI berhenti membalas WA**; pesan tetap masuk & tersimpan; operator masih bisa balas manual. |

Selalu tampilkan sisa kuota (mis. "12/30 posting tersisa") + CTA upgrade.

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
