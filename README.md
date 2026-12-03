<p align="center">
  <img src="public/img/byvote-logo-on-light.svg" alt="by.vote" width="180">
</p>

<h1 align="center">by.vote</h1>

<p align="center">
  <strong>Beli by.U, Dapat Suara, Dukung Jagoanmu.</strong><br>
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

## Teknologi

- **Laravel 13** (PHP 8.3+), Blade, Eloquent
- **Tailwind CSS 4** + Vite, JavaScript vanilla kecil (±1,4 KB gzip), tanpa framework frontend
- Font self-hosted: Plus Jakarta Sans (teks) dan Instrument Serif italic (hanya aksen di headline)
- Database: **SQLite** (lokal & demo) atau **PostgreSQL** (mis. Neon)
- Hosting: **Vercel** dengan runtime komunitas `vercel-php`

## Struktur database

```
users ──< orders >── products
  │         │
  │         └──< vote_credits      (Dompet Suara: amount, remaining, expires_at)
  │
  ├──< votes >── candidates >── categories >── events
  │
  ├──< audit_logs
  └── otp_codes (per nomor)
```

| Tabel | Isi utama |
|---|---|
| `users` | nama tampilan, `msisdn` (unik, tidak pernah tampil publik), role `user/panitia/admin`, `hide_name`, `is_blocked` |
| `otp_codes` | hash kode OTP, percobaan, kedaluwarsa |
| `products` | jenis `kartu/paket/ballot`, harga, `vote_reward` (≥ 2) |
| `orders` | kode ULID, produk, total, metode bayar, status |
| `vote_credits` | sumber suara, jumlah, sisa, tanggal kedaluwarsa |
| `events`, `categories`, `candidates` | Event → Kategori → Kandidat, `votes_count` sebagai cache total |
| `votes` | jumlah, pesan, anonim, `is_hidden` (moderasi) |
| `audit_logs` | jejak login, transaksi, vote, moderasi |

Migrasi ada di `database/migrations`, seeder demo di `database/seeders`.

## Menjalankan di lokal

Prasyarat: PHP 8.3+ (ekstensi `pdo_sqlite`), Composer, Node.js 20+.

```bash
git clone https://github.com/dan908-ai/byvote-web.git
cd byvote-web
composer setup        # install, .env, key, migrate --seed, build aset
php artisan serve     # buka http://localhost:8000
```

Atau langkah manual:

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

### Akun demo

Masuk di `/masuk` dengan nomor berikut. Kode OTP ditampilkan di layar verifikasi (mode prototipe).

| Peran | Nomor | Catatan |
|---|---|---|
| Pengguna | `0812 3456 0001` | Raka, punya saldo ±25 suara dan 3 suara yang segera kedaluwarsa |
| Panitia | `0811 0000 0002` | Dashboard `/panitia` + ekspor CSV |
| Admin | `0811 0000 0001` | `/admin`: konversi, moderasi, audit |

Nomor lain yang valid otomatis membuat akun baru dengan 2 suara sambutan.

### Data demo

Seeder membuat 9 produk, 25 akun, 4 event (2 buka, 1 segera, 1 selesai), 7 kategori, 35 kandidat, ±400 vote, beserta pesanan dan kredit suara yang konsisten (total suara kandidat = jumlah tabel `votes`, dan setiap suara terpakai berasal dari kredit pembelian).

Foto kandidat adalah foto orang biasa dari Unsplash (lisensi gratis), bukan tokoh publik.

## Tes

```bash
php artisan test
```

52 tes fitur dan unit (209 assertion) mencakup: semua halaman publik, alur OTP (kode salah, kedaluwarsa, batas percobaan, rate limit), bonus sambutan sekali per nomor, FIFO saldo, saldo kurang, event tutup/segera, batas harian, validasi input, filter kata kasar dan escape XSS, vote anonim, checkout dan IDOR pesanan, Flow B kembali ke kandidat, hak akses panitia/admin, CSV injection, mass assignment role, header keamanan, dan geser tanggal database demo.

## Deploy ke Vercel

Laravel berjalan sebagai satu Vercel Function lewat runtime [`vercel-php`](https://github.com/vercel-community/php). File penting:

| File | Fungsi |
|---|---|
| `vercel.json` | runtime PHP, build Vite, routing (aset statis dulu, sisanya ke Laravel), cache header, env |
| `api/index.php` | entry point: siapkan `/tmp/storage`, siapkan database demo, lalu jalankan `public/index.php` |
| `database/demo.sqlite` | snapshot skema + data demo (`php artisan byvote:snapshot`) |
| `app/Support/DemoDatabase.php` | salin snapshot ke `/tmp` saat cold start dan geser semua tanggal ke “sekarang” |

Langkah:

1. Import repo ini di Vercel (Framework Preset: **Other**). `vercel.json` sudah mengatur build.
2. Tambah environment variable **`APP_KEY`** (hasil `php artisan key:generate --show`) sebagai *Sensitive*.
3. Deploy.

### Catatan database di Vercel

Filesystem Vercel hanya bisa ditulis di `/tmp` dan tiap instance function punya `/tmp` sendiri. Mode default (SQLite demo) cocok untuk presentasi: data selalu segar dan event selalu berlangsung, tetapi **vote baru bisa hilang saat instance di-recycle** dan tidak dibagi antar-instance.

Untuk data permanen, pakai Postgres gratis (mis. **Neon** dari Vercel Marketplace):

```bash
# di Vercel → Settings → Environment Variables
DB_CONNECTION=pgsql
DB_URL=postgres://user:pass@host/db?sslmode=require
CACHE_STORE=database

# sekali dari laptop, arahkan .env ke DB yang sama lalu:
php artisan migrate --seed --force
```

Setelah membuat perubahan migrasi atau seeder, perbarui snapshot demo:

```bash
php artisan byvote:snapshot
```

## Keamanan

- **Autentikasi** nomor + OTP 6 digit (di-hash bcrypt, berlaku 5 menit, maksimal 5 percobaan, sekali pakai), session di-regenerate saat login.
- **Rate limit**: kirim OTP 3/menit per IP dan 10/jam per nomor, verifikasi 10/menit, vote 20/menit, checkout 10/menit, endpoint live 60/menit.
- **Otorisasi**: middleware `role:panitia` / `role:admin`, panitia hanya melihat event miliknya, pesanan hanya bisa dibuka pemiliknya (cegah IDOR).
- **Integritas suara**: transaksi database + kunci baris, cek saldo, kedaluwarsa, status event, dan batas harian di server.
- **Input**: validasi server-side, `role`/`is_blocked` tidak bisa di-mass-assign, open redirect setelah login diblokir, CSV export dinetralkan dari formula injection.
- **Output**: semua teks di-escape Blade; nomor HP tidak pernah tampil (hanya versi tersamar di halaman akun pemilik).
- **Header**: Content-Security-Policy dengan nonce, `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, `COOP`, HSTS di HTTPS.
- **Cookie**: session terenkripsi, `Secure`, `HttpOnly`, `SameSite=Lax`, CSRF token di setiap form.
- `composer audit` dan `npm audit`: 0 kerentanan saat dibuat.

## Aksesibilitas & performa

- Kontras warna mengikuti WCAG AA, target sentuh ≥ 44 px, skip link, fokus terlihat, label form, `prefers-reduced-motion`.
- Satu radius untuk wadah (12 px) dan satu untuk kontrol (8 px); foto kandidat berbentuk kotak, bukan bulat.
- Serif italic hanya untuk aksen headline; teks informasi selalu sans tegak agar mudah dibaca.
- Gambar WebP berukuran pas dengan `width`/`height` (tanpa layout shift), lazy-load di bawah lipatan, preload gambar hero.
- CSS ±10 KB dan JS ±1,4 KB (gzip), font self-hosted dengan `font-display: swap`, aset di-cache 1 tahun (immutable).

## Struktur folder

```
app/
  Http/Controllers/     Home, Event, Shop, Checkout, Vote, Wallet, Account, Auth, Panitia, Admin
  Http/Middleware/      EnsureRole, SecurityHeaders
  Models/               User, Product, Order, VoteCredit, Event, Category, Candidate, Vote, AuditLog, OtpCode
  Services/             VoteService, OrderService, OtpService, ProfanityFilter
  Support/              helpers (rupiah, angka), DemoDatabase
database/               migrations, seeders, demo.sqlite
resources/views/        components (kartu, ikon, layout), pages, partials
api/index.php           entry Vercel
```

## Lisensi

Kode untuk keperluan tugas kuliah. Merek Telkomsel dan by.U disebut sebagai konteks studi kasus.
Foto dari Unsplash mengikuti [Unsplash License](https://unsplash.com/license).
