# RobotSaaS — Design Brief (untuk Google Stitch)

Panduan mendesain UI. Hasil Stitch → kasih ke Claude (screenshot atau export Figma) → diimplement ke Blade + Tailwind.

---

## 1. Produk singkat

**RobotSaaS** = aplikasi web SaaS untuk UMKM: kelola **posting media sosial (Facebook + Instagram)** dan **CRM WhatsApp** dengan bantuan AI, dalam satu dashboard. Multi-tenant (tiap bisnis punya workspace sendiri).

**Fungsi inti:**
- Generate **caption & gambar AI**, lalu posting ke FB/IG
- **Inbox WhatsApp** dengan **balasan AI otomatis** (paham katalog produk)
- **Pipeline lead** (kanban: baru → closing)
- Katalog **produk & kategori**
- Pengaturan **brand & persona AI**

## 2. Target user & nada

- **User:** pemilik UMKM / toko online di Indonesia — **awam teknologi**.
- **Nada desain:** bersih, ramah, modern, **simpel** (bukan dashboard rumit penuh angka). Bahasa Indonesia.
- **Prinsip:** sedikit pilihan per layar, tombol aksi jelas, banyak ruang kosong, ikon membantu.

## 3. Arah visual (saran, bebas diubah)

- **Layout:** sidebar kiri tetap (navigasi) + area konten. Topbar tipis (nama workspace + avatar).
- **Warna chrome app:** 1 warna utama yang ramah & dipercaya (mis. indigo/ungu lembut atau hijau emerald). Netral abu-abu untuk teks/garis. *(Ini warna APLIKASI, terpisah dari brand tiap tenant.)*
- **Sudut membulat** (rounded-xl), bayangan halus, kartu putih di atas latar abu muda.
- **Tipografi:** sans-serif modern (Inter/Plus Jakarta Sans), ukuran nyaman.
- **Mobile-friendly** (UMKM banyak buka dari HP): sidebar jadi menu bawah/hamburger.

## 4. Navigasi (sidebar)

Dashboard · Inbox · Pipeline · Compose (Posting) · Produk · Channels · Pengaturan · *(Admin — hanya developer)*

---

## 5. Daftar layar yang perlu didesain

| # | Layar | Tujuan | Elemen kunci |
|---|---|---|---|
| 1 | **Login / Register** | masuk / buat workspace | form ringkas; register tekankan "Gratis, trial 14 hari" |
| 2 | **Dashboard** | ringkasan + aksi cepat | kartu workspace (paket, trial), tombol besar: Compose, Inbox; ringkasan angka (lead, chat, post) |
| 3 | **Inbox (list)** | daftar chat WhatsApp masuk | list percakapan: nama, cuplikan pesan, badge unread, badge stage, status AI |
| 4 | **Inbox (thread)** | balas 1 percakapan | gelembung chat (lead kiri, AI/operator kanan), kotak balas, toggle "AI aktif/ambil alih", selector stage |
| 5 | **Pipeline** | kanban lead | kolom per tahap (Baru→Terkualifikasi→Negosiasi→Closing→Selesai), kartu lead, jumlah per kolom |
| 6 | **Compose** | buat & posting konten | input prompt → tombol Generate caption (AI); generate/upload gambar + preview; pilih produk; centang FB/IG; tombol Posting; riwayat post |
| 7 | **Produk** | katalog produk | tabel: foto, nama, kategori, harga, qty, aksi; tombol "+ Produk"; link Kategori |
| 8 | **Form Produk** | tambah/edit produk | nama, kategori, harga, qty, keterangan, upload foto + preview |
| 9 | **Kategori** | kelola kategori | daftar + tambah inline + hapus |
| 10 | **Channels** | sambungkan akun | tombol "Sambungkan Facebook & Instagram"; daftar channel tersambung (FB/IG/WA) + status token; catatan WhatsApp via admin |
| 11 | **Pengaturan (Brand)** | atur brand & AI | nama brand, deskripsi bisnis, persona caption, persona chat, toggle "Jeda AI" |
| 12 | **Admin — Tenants** | (developer) daftar tenant | list tenant + jumlah channel |
| 13 | **Admin — Tenant detail** | (developer) kelola 1 tenant | channel tersambung + form sambungkan WhatsApp (provider, device, token, webhook URL) |

---

## 6. Komponen umum (jaga konsisten)

- **Sidebar** + item aktif ter-highlight
- **Card** putih rounded-xl shadow
- **Tombol primer** (warna utama) & **sekunder** (outline)
- **Badge/chip** (unread, stage, status)
- **Tabel** sederhana + baris hover
- **Form field** rapi (label di atas input)
- **Empty state** ramah (ilustrasi/ikon + kalimat ajakan) untuk list kosong
- **Toast/alert** sukses & error

---

## 7. Prompt siap-paste ke Stitch (master)

> Desain aplikasi web SaaS bernama "RobotSaaS" untuk pemilik UMKM Indonesia: mengelola posting Instagram & Facebook dan CRM WhatsApp dengan AI, dalam satu dashboard. Gaya: bersih, modern, ramah, simpel, mobile-friendly, Bahasa Indonesia. Layout sidebar kiri (Dashboard, Inbox, Pipeline, Compose, Produk, Channels, Pengaturan) + konten dengan kartu putih rounded di latar abu muda. Satu warna utama yang ramah & dipercaya. Tipografi Inter. Buat layar: [sebutkan layar dari tabel, mis. "Dashboard", "Inbox chat WhatsApp", "Pipeline kanban", "Compose posting AI", "Produk"].

Tips: desain **per layar** (jangan semua sekaligus) supaya tiap layar detail. Mulai dari yang paling sering dipakai: **Dashboard → Inbox → Compose → Pipeline → Produk**.

---

## 8. Setelah desain jadi

Kasih ke Claude per layar (screenshot atau export Figma). Claude akan implement ke Blade + Tailwind, mengganti UI minimal yang sekarang, sambil menjaga semua logika & route yang sudah ada (80 test hijau).
