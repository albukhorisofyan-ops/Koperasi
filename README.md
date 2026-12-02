# Koperasi POS

Sistem Point of Sales (POS) sederhana untuk koperasi kampus. Admin/Kasir dapat
menjual barang multi-item, melihat riwayat transaksi, serta mengelola barang
dan stok. Pelanggan dapat melihat daftar barang dan stok tanpa login.

Fokus utama proyek ini adalah **integritas stok**: checkout bersifat
**all-or-nothing**, memakai database transaction dan row locking (`lockForUpdate`),
sehingga stok tidak pernah negatif walaupun ada pembelian bersamaan.

## Daftar Isi

- [Fitur](#fitur)
- [Peran dan Akun](#peran-dan-akun)
- [Teknologi](#teknologi)
- [Struktur Proyek](#struktur-proyek)
- [Prasyarat](#prasyarat)
- [Instalasi](#instalasi)
- [Menjalankan Aplikasi](#menjalankan-aplikasi)
- [Menguji](#menguji)
- [Demo The 30% Hard Problem](#demo-the-30-hard-problem)
- [Daftar Endpoint API](#daftar-endpoint-api)
- [Contoh Request](#contoh-request)
- [Troubleshooting](#troubleshooting)
- [Dokumen Proyek](#dokumen-proyek)

## Fitur

- Daftar barang aktif beserta harga dan sisa stok.
- Keranjang belanja: tambah, ubah jumlah, hapus item, total otomatis.
- Checkout multi-item dengan total dihitung ulang di backend.
- Rollback otomatis jika salah satu barang stoknya tidak cukup.
- Riwayat transaksi beserta detail barang dan harga saat pembelian.
- Kelola barang: tambah barang, ubah nama/harga, restock, nonaktifkan barang.
- Login Admin/Kasir memakai Laravel Sanctum (token). Halaman kasir dan
  pengelolaan hanya bisa dibuka setelah login.
- Katalog pelanggan (`/katalog`) tanpa login: hanya melihat barang dan stok,
  diperbarui otomatis tiap 30 detik.
- Simulasi pembeli online untuk menguji konflik stok.
- Halaman demo khusus untuk memicu skenario konflik stok saat presentasi.

## Peran dan Akun

| Peran | Akses | Bisa apa |
|---|---|---|
| **Admin/Kasir** | Wajib login | Checkout, kelola barang, riwayat transaksi |
| **Pelanggan** | Tanpa login (`/katalog`) | Hanya melihat daftar barang dan stok |

Akun Admin/Kasir dibuat oleh seeder (`php artisan migrate --seed`):

- Email: `admin@koperasi.test`
- Password: `password`

Kredensial default ini dapat diubah melalui variabel `ADMIN_NAME`, `ADMIN_EMAIL`,
dan `ADMIN_PASSWORD` di `backend/.env`. Tidak ada registrasi publik; ganti
password default jika aplikasi dipakai di luar demo.

## Teknologi

| Lapisan | Teknologi |
|---|---|
| Frontend | Vue 3 + Vite + Vue Router |
| Backend | Laravel 13 (REST API, MVC + Service) |
| Autentikasi | Laravel Sanctum (token) |
| Database | MySQL / MariaDB dengan engine InnoDB |
| Testing | PHPUnit / `php artisan test` |

## Struktur Proyek

```text
Koperasi/
├── backend/            # Laravel REST API
│   ├── app/
│   │   ├── Console/Commands/   # Perintah artisan (termasuk demo:edge-case)
│   │   ├── Http/Controllers/   # Controller tipis
│   │   ├── Http/Requests/      # Validasi input
│   │   ├── Models/             # User, Product, Transaction, TransactionItem
│   │   └── Services/           # AuthService, CheckoutService, ProductService, TransactionService, DemoService
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/
│   ├── routes/api.php
│   └── tests/Feature/
├── frontend/           # Vue 3 + Vite
│   └── src/
│       ├── api/        # Semua pemanggilan API (termasuk login dan token)
│       ├── composables/ # State keranjang
│       ├── router/     # Rute publik, admin, dan route guard
│       └── views/      # Login, Katalog, Kasir, Kelola Barang, Riwayat, Demo
├── ARCHITECTURE.md
├── REQUIREMENTS.md
├── RULES.md
└── TASKS.md
```

## Prasyarat

Pastikan perangkat lunak berikut sudah terpasang:

- **PHP 8.3+** dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`.
- **Composer 2**.
- **Node.js 22.18+** (atau 24.12+) dan **npm**.
- **MySQL 8+** atau **MariaDB** (disarankan lewat XAMPP/Laragon).

Cek versi:

```bash
php -v
composer -V
node -v
npm -v
```

## Instalasi

### 1. Siapkan Database

Jalankan MySQL (misalnya lewat XAMPP Control Panel), lalu buat database:

```sql
CREATE DATABASE koperasi
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

Bisa juga dibuat lewat phpMyAdmin dengan nama database `koperasi`.

### 2. Setup Backend

```bash
cd backend
composer install
```

Salin file environment:

**Windows PowerShell:**

```powershell
Copy-Item .env.example .env
```

**macOS/Linux:**

```bash
cp .env.example .env
```

Buka `backend/.env`, lalu sesuaikan bagian database menjadi MySQL:

```env
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=koperasi
DB_USERNAME=root
DB_PASSWORD=
```

> Sesuaikan `DB_USERNAME` dan `DB_PASSWORD` dengan konfigurasi MySQL Anda.
> File `.env` tidak boleh di-commit ke git.

Generate application key, jalankan migration, lalu isi data barang contoh
dan akun Admin/Kasir:

```bash
php artisan key:generate
php artisan migrate --seed
```

Jika ingin mengulang dari database kosong (**menghapus semua data**):

```bash
php artisan migrate:fresh --seed
```

### 3. Setup Frontend

Buka terminal baru:

```bash
cd frontend
npm install
```

## Menjalankan Aplikasi

Butuh **dua terminal** yang berjalan bersamaan.

### Terminal 1: Backend

```bash
cd backend
php artisan serve
```

Backend berjalan di `http://127.0.0.1:8000`.

### Terminal 2: Frontend

```bash
cd frontend
npm run dev
```

Buka **http://localhost:5173** di browser.

Vite sudah dikonfigurasi mem-proxy request `/api` ke backend di port `8000`,
jadi frontend dan backend bisa berjalan di port berbeda tanpa masalah CORS.

### Alamat Halaman

| Alamat | Untuk siapa | Fungsi |
|---|---|---|
| `/katalog` | Pelanggan | Daftar barang, stok, dan pencarian |
| `/login` | Admin/Kasir | Masuk ke sistem |
| `/` | Admin/Kasir | Kasir: keranjang dan checkout |
| `/products` | Admin/Kasir | Kelola barang dan restock |
| `/transactions` | Admin/Kasir | Riwayat transaksi |
| `/demo` | Presentasi | Demo skenario edge case (tidak ada di menu) |

### Build Frontend untuk Produksi

```bash
cd frontend
npm run build
```

Hasil build ada di `frontend/dist/`.

## Menguji

Pastikan MySQL berjalan dan database sudah dimigrasi sebelum menjalankan tes.

```bash
cd backend
php artisan test
```

Semua tes harus lulus. Contoh menjalankan tes tertentu:

```bash
php artisan test --filter=CheckoutTest
php artisan test --filter=ConcurrencyTest
php artisan test --filter=RestockTest
php artisan test --filter=DemoEdgeCaseTest
php artisan test --filter=AuthTest
php artisan test --filter=EndToEndFlowTest
```

> Tes menggunakan database yang dikonfigurasi di `.env`. Jangan arahkan ke
> database produksi. Beberapa tes membuat dan membersihkan datanya sendiri.

### Uji Manual Singkat

1. Buka `http://localhost:5173/katalog` tanpa login: hanya daftar barang dan stok yang tampil.
2. Buka `http://localhost:5173/login` dan masuk sebagai Admin/Kasir.
3. Di halaman **Kasir**, tambahkan beberapa barang ke keranjang dan ubah jumlahnya.
4. Klik **Proses Checkout**: transaksi berhasil dan stok berkurang.
5. Buka **Riwayat Transaksi**: transaksi dan detail barang tampil.
6. Buka **Kelola Barang**: coba tambah barang, ubah harga, dan restock.
7. Nonaktifkan barang: barang hilang dari daftar jual, riwayat tetap utuh.
8. Klik **Keluar**, lalu buka `/products`: harus diarahkan kembali ke login.

### Uji Konflik Stok dari Terminal

Dua skrip tersedia di folder `backend/`:

```bash
cd backend
php test_concurrency.php
php test_restock_concurrency.php
```

- `test_concurrency.php`: dua request bersamaan memperebutkan stok terakhir.
  Hasil yang benar: satu sukses, satu ditolak, stok akhir `0`.
- `test_restock_concurrency.php`: restock dan penjualan bersamaan.
  Hasil yang benar: stok akhir `12` (10 + 5 - 3), tidak ada update yang hilang.

## Demo The 30% Hard Problem

Skenario: kasir checkout **5 barang**, lalu pembeli online menghabiskan stok
**barang ke-4** di tengah proses checkout. Seluruh transaksi kasir harus
di-rollback dengan pesan error yang jelas.

Demo memakai barang khusus berawalan `[DEMO]`, sehingga stok barang dagangan
yang sebenarnya tidak tersentuh.

Ada dua cara memicu demo:

### Lewat UI (tombol)

1. Jalankan backend dan frontend.
2. Login di `http://localhost:5173/login`.
3. Buka `http://localhost:5173/demo` (tidak ada di menu).
4. Klik **Jalankan Demo**.
5. Halaman akan menampilkan timeline, perbandingan stok, dan status rollback.

### Lewat Terminal (skrip)

```bash
cd backend
php artisan demo:edge-case
```

Contoh output yang diharapkan:

```text
4. [online_purchase] Pembeli online (koneksi database terpisah) membeli 10 pcs [DEMO] Barang 4: stok 10 -> 0.
5. [checkout_failed] Checkout kasir gagal pada barang ke-4: "Stok [DEMO] Barang 4 tidak cukup".
6. [rollback] Transaksi kasir di-rollback. Stok barang 1, 2, 3, dan 5 kembali ke nilai awal.
7. [verification] Transaksi kasir baru: 0. Stok tidak pernah negatif. Demo dapat diulang.
```

Hasil yang benar:

- Barang 1, 2, 3, dan 5 kembali ke stok awal (10).
- Barang 4 menjadi `0` karena memang dibeli pembeli online (bukan oleh checkout kasir).
- Tidak ada transaksi kasir baru yang tersimpan.
- Pesan error menyebut barang yang gagal: `Stok [DEMO] Barang 4 tidak cukup`.

Demo dapat diulang kapan saja. Setiap kali dijalankan, stok 5 barang demo
di-reset ke 10 pcs.

> Demo membutuhkan MySQL/MariaDB karena memakai koneksi database terpisah untuk
> mensimulasikan pembeli online.

## Daftar Endpoint API

Base URL: `http://127.0.0.1:8000/api`

| Method | Endpoint | Akses | Fungsi |
|---|---|---|---|
| GET | `/ping` | Publik | Cek status server API |
| POST | `/login` | Publik | Login, mengembalikan token (rate limit) |
| GET | `/me` | Login | Profil Admin/Kasir yang sedang login |
| POST | `/logout` | Login | Keluar dan cabut token aktif |
| GET | `/products` | Publik | Daftar barang aktif dan stok |
| POST | `/products` | Login | Tambah barang baru |
| PUT | `/products/{id}` | Login | Ubah nama atau harga barang |
| POST | `/products/{id}/restock` | Login | Tambah stok (jumlah tambahan) |
| PATCH | `/products/{id}/deactivate` | Login | Nonaktifkan barang |
| POST | `/checkout` | Login | Checkout multi-item (all-or-nothing) |
| GET | `/transactions` | Login | Riwayat transaksi |
| GET | `/transactions/{id}` | Login | Detail satu transaksi |
| POST | `/simulate-online-purchase` | Login | Simulasi pembeli online |
| POST | `/demo/edge-case` | Login | Jalankan skenario demo konflik stok |

## Contoh Request

> Contoh di bawah memakai `curl` gaya bash (macOS/Linux/Git Bash). Di Windows
> PowerShell, gunakan `curl.exe` atau `Invoke-RestMethod`, atau uji lewat UI/Postman.

Endpoint bertanda "Login" membutuhkan token. Ambil token dulu:

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{ "email": "admin@koperasi.test", "password": "password" }'
```

Salin token dari hasilnya, lalu pakai di header `Authorization` pada contoh
berikut (ganti `<token>`).

### Checkout

```bash
curl -X POST http://127.0.0.1:8000/api/checkout \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{
    "items": [
      { "product_id": 1, "quantity": 2 },
      { "product_id": 2, "quantity": 1 }
    ]
  }'
```

Harga dan total **tidak dikirim** oleh klien. Backend selalu menghitung ulang
dari harga di database.

### Simulasi Pembeli Online

```bash
curl -X POST http://127.0.0.1:8000/api/simulate-online-purchase \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{ "product_id": 4, "quantity": 1 }'
```

### Restock

```bash
curl -X POST http://127.0.0.1:8000/api/products/1/restock \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{ "quantity": 10 }'
```

## Troubleshooting

| Masalah | Penyebab / Solusi |
|---|---|
| `SQLSTATE[HY000] [2002] Connection refused` | MySQL belum berjalan. Jalankan MySQL lewat XAMPP/Laragon atau service MySQL. |
| `Unknown database 'koperasi'` | Database belum dibuat. Jalankan `CREATE DATABASE koperasi;` lalu `php artisan migrate --seed`. |
| `php artisan migrate` gagal konek | Periksa `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD` di `backend/.env`. |
| Halaman frontend kosong / API gagal | Pastikan backend berjalan di port `8000` dan frontend dijalankan dengan `npm run dev`. |
| `Port 8000 already in use` | Jalankan `php artisan serve --port=8001`, lalu sesuaikan proxy di `frontend/vite.config.js`. |
| `Unauthenticated.` di halaman kasir/demo | Belum login atau sesi habis. Login ulang di `/login`. |
| Login ditolak | Pastikan seeder sudah dijalankan (`php artisan migrate --seed`) dan email/password sesuai. |
| Demo mengembalikan 409 | Demo membutuhkan MySQL/MariaDB, bukan SQLite. Periksa `DB_CONNECTION` di `.env`. |
| Tes gagal karena tabel tidak ada | Jalankan `php artisan migrate` pada database yang dipakai `.env`. |
| Perubahan `.env` tidak terbaca | Jalankan `php artisan config:clear`. |

## Dokumen Proyek

- [REQUIREMENTS.md](REQUIREMENTS.md): kebutuhan, aturan bisnis, acceptance criteria.
- [ARCHITECTURE.md](ARCHITECTURE.md): arsitektur 3-tier, skema database, alur checkout.
- [RULES.md](RULES.md): aturan integritas data, keamanan, dan arsitektur.
- [TASKS.md](TASKS.md): daftar task pengerjaan.

## Catatan

- Login memakai token Sanctum. Endpoint selain `GET /api/ping`, `GET /api/products`, dan `POST /api/login` membutuhkan token.
- File `.env` berisi kredensial dan tidak boleh di-commit.
- Transaksi yang sudah tersimpan tidak boleh diubah atau dihapus.
- Barang yang pernah terjual tidak dihapus permanen; gunakan fitur nonaktifkan.