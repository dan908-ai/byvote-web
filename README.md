<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="frontend/public/img/byvote-logo-on-blue.svg">
    <img src="frontend/public/img/byvote-logo-on-light.svg" alt="by.vote" width="200">
  </picture>
</p>

<h1 align="center">by.vote</h1>

<p align="center">
  <strong>Beli Kuota, Dapat Suara, Dukung Jagoanmu.</strong><br>
  Konsep e-voting berbasis pembelian produk by.U untuk tugas Sistem Informasi tim Inlife.
</p>

<p align="center">
  <a href="https://byvote-web.vercel.app">Demo live</a> ·
  <a href="#fitur">Fitur</a> ·
  <a href="#menjalankan-di-lokal">Menjalankan di lokal</a> ·
  <a href="#deploy-ke-vercel">Deploy</a> ·
  <a href="#keamanan">Keamanan</a>
</p>

---

## Tentang

**by.vote** mengubah setiap pembelian kartu perdana, paket kuota, atau ballot by.U menjadi **minimal 2 suara**.
Suara masuk ke **Dompet Suara** milik akun, lalu bebas dibagikan ke tim, duta, atau kandidat mana pun pada event yang sedang dibuka.
Klasemen, feed dukungan, dan Top 10 Pendukung tampil secara live.

> Ini adalah prototipe untuk tugas kuliah. Harga, kuota, dan pembayaran adalah **simulasi**, bukan produk resmi Telkomsel/by.U.

## Fitur

| Modul | Yang bisa dilakukan |
|---|---|
| Beranda | Hero, statistik, event berlangsung, cara kerja, paket unggulan, ballot, FAQ |
| Event | Daftar event dengan filter **Buka / Segera / Selesai** dan pencarian |
| Arena | Kategori, kartu kandidat, hitung mundur, feed dukungan, Top 10 Pendukung, update live tiap 10 detik |
| Klasemen & Info | Peringkat per kategori dan aturan event |
| Profil kandidat | Bio, peringkat, porsi suara, pendukung teratas, pesan dukungan, tombol bagikan |
| Toko | Kartu perdana, paket by.U, dan ballot, masing-masing dengan label **+X suara** |
| Checkout | Ringkasan, metode bayar simulasi, status berhasil, kembali otomatis ke kandidat (Flow B) |
| Dompet Suara | Saldo, suara yang segera kedaluwarsa, riwayat masuk/keluar |
| Akun | Nama tampilan, mode “Pendukung rahasia”, riwayat transaksi dan vote |
| Masuk | Nomor by.U + OTP (simulasi, kode tampil di layar) dan 2 suara sambutan untuk nomor baru |
| Panitia | Statistik event, grafik suara per jam, klasemen, ekspor CSV |
| Admin | Tabel konversi produk ke suara, moderasi pesan, bekukan akun, audit log |

### Aturan bisnis yang diterapkan

- Setiap pembelian memberi **≥ 2 suara** (kartu 2, paket 2/5/10, ballot 2/10/50/100).
- Suara berlaku **90 hari** dan dipakai **FIFO** (yang paling cepat kedaluwarsa lebih dulu).
- Vote hanya saat event **Buka**; maksimal **500 suara per akun per kategori per hari**.
- Pengurangan saldo dan penambahan suara kandidat terjadi dalam **satu transaksi database** (atomik).
- Pesan dukungan maksimal 100 karakter dan disaring dari kata kasar.
- Satu nomor = satu akun; suara sambutan hanya sekali per nomor.

## Arsitektur

Repo ini berisi dua aplikasi yang di-deploy terpisah:

| Folder | Isi | Deploy |
|---|---|---|
| `backend/` | **Laravel 13** sebagai API JSON (`/api/...`), login token **Sanctum**, Eloquent, seeder data demo | Proyek Vercel sendiri, runtime `vercel-php` |
| `frontend/` | Aplikasi web **Vite + Tailwind CSS 4 + JavaScript vanilla** (SPA), desain sama dengan versi sebelumnya | Proyek Vercel sendiri, preset Vite |

Frontend memanggil backend lewat `VITE_API_URL`, dan backend hanya menerima origin yang ada di `FRONTEND_URL` (CORS). Token login disimpan di `localStorage` dan dikirim sebagai `Authorization: Bearer`.

Database: **PostgreSQL** (mis. Neon) untuk data permanen, atau snapshot **SQLite** demo bila `DATABASE_URL` kosong.

## Menjalankan di lokal

Prasyarat: PHP 8.3+, Composer, Node.js 20+.

```bash
# backend, http://localhost:8000
cd backend
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate --seed
php artisan serve

# frontend, http://localhost:5173 (terminal lain)
cd frontend
cp .env.example .env.local     # VITE_API_URL=http://localhost:8000
npm install && npm run dev
```

### Akun demo

Masuk di `/masuk`. Kode OTP tampil di layar (mode prototipe, `BYVOTE_SHOW_DEMO_OTP=true`), dan halaman masuk juga punya tombol pintas untuk tiap akun.

| Peran | Nomor | Catatan |
|---|---|---|
| Pengguna | `0812 3456 0001` | Raka, punya saldo suara dan suara yang segera kedaluwarsa |
| Pengguna | `0812 3456 0002` | Bu Sari |
| Pengguna | `0812 3456 0003` | Dimas |
| Panitia | `0811 0000 0002` | Dashboard `/panitia` + ekspor CSV |
| Admin | `0811 0000 0001` | `/admin`: ringkasan, konversi, moderasi, audit, akun, event |

Nomor lain yang valid otomatis membuat akun baru dengan 2 suara sambutan.

Seeder membuat 9 produk, 25 akun, 4 event, 7 kategori, 35 kandidat, ±400 vote, beserta pesanan dan kredit suara yang konsisten. Foto kandidat adalah foto orang biasa dari Unsplash, bukan tokoh publik.

## API

Semua endpoint di bawah `/api`, jawaban JSON.

| Akses | Endpoint |
|---|---|
| Publik | `GET home`, `GET events`, `GET events/{slug}`, `GET events/{slug}/live`, `GET events/{slug}/candidates/{id}`, `GET shop`, `GET products/{slug}` |
| Masuk | `POST auth/otp`, `POST auth/verify` (mengembalikan token), `GET me`, `POST auth/logout` |
| Pengguna | `GET payment-methods`, `POST checkout/{slug}`, `GET orders/{code}`, `POST vote/{id}`, `GET wallet`, `GET/PUT account` |
| Panitia | `GET panitia`, `GET panitia/events/{slug}/export` (CSV) |
| Admin | `admin/counts`, `summary`, `moderation`, `audit`, `accounts`, `products`, `events`, plus aksi ubah/hapus |

## Tes

```bash
cd backend && php artisan test
```

## Deploy ke Vercel (dua proyek)

### 1. Backend

| Pengaturan | Nilai |
|---|---|
| Root Directory | `backend` |
| Framework Preset | Other (build diatur `backend/vercel.json`) |
| Env `APP_KEY` | hasil `php artisan key:generate --show` |
| Env `APP_URL` | URL backend, mis. `https://byvote-api.vercel.app` |
| Env `FRONTEND_URL` | URL frontend, mis. `https://byvote-web.vercel.app` (pisahkan dengan koma bila lebih dari satu) |
| Env `DATABASE_URL` | otomatis terisi saat database Neon dihubungkan lewat tab **Storage** |

Saat cold start pertama, backend menjalankan `byvote:ensure-db`: migrasi dan, bila database masih kosong, mengisi data demo. Untuk mengulang data demo dari awal, ganti nilai env `BYVOTE_RESEED_KEY` (bebas, mis. `ulang-1`) lalu redeploy.

Tanpa `DATABASE_URL`, backend memakai snapshot SQLite di `/tmp` (data bisa hilang saat instance di-recycle). Perbarui snapshot setelah mengubah migrasi atau seeder dengan `php artisan byvote:snapshot`.

### 2. Frontend

| Pengaturan | Nilai |
|---|---|
| Root Directory | `frontend` |
| Framework Preset | Vite (diatur `frontend/vercel.json`) |
| Env `VITE_API_URL` | URL backend tanpa `/api`, mis. `https://byvote-api.vercel.app` |

`VITE_API_URL` dibaca saat build, jadi redeploy frontend setiap kali nilainya berubah.

## Keamanan

- **Autentikasi** nomor + OTP 6 digit (disimpan sebagai hash, berlaku 5 menit, maksimal 5 percobaan, sekali pakai), lalu token Sanctum. Token dicabut saat keluar atau saat akun dibekukan.
- **Rate limit** untuk kirim OTP, verifikasi, vote, checkout, dan endpoint live.
- **Otorisasi**: `role:panitia` / `role:admin`, staf tidak bisa memakai endpoint pelanggan, panitia hanya melihat event miliknya, pesanan hanya bisa dibuka pemiliknya.
- **Integritas suara**: transaksi database + kunci baris, cek saldo, kedaluwarsa, status event, dan batas harian di server.
- **Input/output**: validasi server-side, `role`/`is_blocked` tidak bisa di-mass-assign, CSV dinetralkan dari formula injection, frontend meng-escape semua teks, nomor HP tidak pernah dikirim utuh.
- **CORS** hanya untuk origin frontend yang terdaftar.

## Struktur folder

```
backend/
  app/Http/Controllers/Api/   Auth, Public, Customer, Panitia, Admin
  app/Services/               VoteService, OrderService, OtpService, ProfanityFilter
  app/Support/                Present (bentuk JSON), DemoDatabase, helpers
  database/                   migrations, seeders, demo.sqlite
  routes/api.php, api/index.php (entry Vercel), vercel.json
frontend/
  src/pages/                  home, events, shop, account, auth, help, panitia, admin
  src/lib/                    api, format, ui, nav, ikon
  src/components.js, layout.js, main.js (router)
  public/img, vercel.json
```

## Lisensi

Kode untuk keperluan tugas kuliah. Merek Telkomsel dan by.U disebut sebagai konteks studi kasus.
Foto dari Unsplash mengikuti [Unsplash License](https://unsplash.com/license).
