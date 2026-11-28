# Koperasi POS

Sistem Point of Sales (POS) sederhana untuk koperasi kampus. Kasir dapat menjual
barang multi-item, melihat riwayat transaksi, serta mengelola barang dan stok.

Fokus utama proyek ini adalah **integritas stok**: checkout bersifat
**all-or-nothing**, memakai database transaction dan row locking (`lockForUpdate`),
sehingga stok tidak pernah negatif walaupun ada pembelian bersamaan.

## Daftar Isi

- [Fitur](#fitur)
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
- Simulasi pembeli online untuk menguji konflik stok.
- Halaman demo khusus untuk memicu skenario konflik stok saat presentasi.

## Teknologi

| Lapisan | Teknologi |
|---|---|
| Frontend | Vue 3 + Vite + Vue Router |
| Backend | Laravel 13 (REST API, MVC + Service) |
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
│   │   ├── Models/             # Product, Transaction, TransactionItem
│   │   └── Services/           # CheckoutService, ProductService, DemoService
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/
│   ├── routes/api.php
│   └── tests/Feature/
├── frontend/           # Vue 3 + Vite
│   └── src/
│       ├── api/        # Semua pemanggilan API
│       ├── composables/ # State keranjang
│       └── views/      # Kasir, Kelola Barang, Riwayat, Demo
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

Generate application key, jalankan migration, lalu isi data barang contoh:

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

### Terminal 1 — Backend

```bash
cd backend
php artisan serve
```

Backend berjalan di `http://127.0.0.1:8000`.

### Terminal 2 — Frontend

```bash
cd frontend
npm run dev
```

Buka **http://localhost:5173** di browser.

Vite sudah dikonfigurasi mem-proxy request `/api` ke backend di port `8000`,
jadi frontend dan backend bisa berjalan di port berbeda tanpa masalah CORS.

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
```

> Tes menggunakan database yang dikonfigurasi di `.env`. Jangan arahkan ke
> database produksi. Beberapa tes membuat dan membersihkan datanya sendiri.

### Uji Manual Singkat

1. Buka halaman **Kasir**.
2. Tambahkan beberapa barang ke keranjang dan ubah jumlahnya.
3. Klik **Proses Checkout** → transaksi berhasil dan stok berkurang.
4. Buka **Riwayat Transaksi** → transaksi dan detail barang tampil.
5. Buka **Kelola Barang** → coba tambah barang, ubah harga, dan restock.
6. Nonaktifkan barang → barang hilang dari daftar jual, riwayat tetap utuh.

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

Ada dua cara memicu demo:

### Lewat UI (tombol)

1. Jalankan backend dan frontend.
2. Buka menu **Demo Edge Case** di `http://localhost:5173/demo`.
3. Klik **Jalankan Demo**.
4. Halaman akan menampilkan timeline, perbandingan stok, dan status rollback.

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

| Method | Endpoint | Fungsi |
|---|---|---|
| GET | `/products` | Daftar barang aktif dan stok |
| POST | `/products` | Tambah barang baru |
| PUT | `/products/{id}` | Ubah nama atau harga barang |
| POST | `/products/{id}/restock` | Tambah stok (jumlah tambahan) |
| PATCH | `/products/{id}/deactivate` | Nonaktifkan barang |
| POST | `/checkout` | Checkout multi-item (all-or-nothing) |
| GET | `/transactions` | Riwayat transaksi |
| GET | `/transactions/{id}` | Detail satu transaksi |
| POST | `/simulate-online-purchase` | Simulasi pembeli online |
| POST | `/demo/edge-case` | Jalankan skenario demo konflik stok |

## Contoh Request

> Contoh di bawah memakai `curl` gaya bash (macOS/Linux/Git Bash). Di Windows
> PowerShell, gunakan `curl.exe` atau `Invoke-RestMethod`, atau uji lewat UI/Postman.

### Checkout

```bash
curl -X POST http://127.0.0.1:8000/api/checkout \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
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
  -d '{ "product_id": 4, "quantity": 1 }'
```

### Restock

```bash
curl -X POST http://127.0.0.1:8000/api/products/1/restock \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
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
| Demo mengembalikan 409 | Demo membutuhkan MySQL/MariaDB, bukan SQLite. Periksa `DB_CONNECTION` di `.env`. |
| Tes gagal karena tabel tidak ada | Jalankan `php artisan migrate` pada database yang dipakai `.env`. |
| Perubahan `.env` tidak terbaca | Jalankan `php artisan config:clear`. |

## Dokumen Proyek

- [REQUIREMENTS.md](REQUIREMENTS.md) — kebutuhan, aturan bisnis, acceptance criteria.
- [ARCHITECTURE.md](ARCHITECTURE.md) — arsitektur 3-tier, skema database, alur checkout.
- [RULES.md](RULES.md) — aturan integritas data, keamanan, dan arsitektur.
- [TASKS.md](TASKS.md) — daftar task pengerjaan.

## Catatan

- Versi ini **tanpa login dan tanpa role admin**.
- File `.env` berisi kredensial dan tidak boleh di-commit.
- Transaksi yang sudah tersimpan tidak boleh diubah atau dihapus.
- Barang yang pernah terjual tidak dihapus permanen; gunakan fitur nonaktifkan.
