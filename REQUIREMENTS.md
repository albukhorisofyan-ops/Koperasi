# REQUIREMENTS: Koperasi

## 1. Tujuan
Sistem POS (Point of Sales) untuk koperasi kampus. Admin/Kasir memproses
penjualan, mengelola barang dan stok, serta melihat riwayat transaksi.
Pelanggan dapat melihat katalog barang dan sisa stok tanpa perlu login, serta
dapat membeli dari katalog bila checkout publik opsional diaktifkan
(`PUBLIC_CHECKOUT_ENABLED=true`). Pembayaran disimulasikan.

Fokus utama tetap **integritas stok**: checkout bersifat all-or-nothing dan
tidak boleh menghasilkan stok negatif. Perubahan kebutuhan pada versi ini
adalah pemisahan akses antara Admin/Kasir yang wajib login dan Pelanggan yang
mengakses katalog publik (serta checkout publik opsional).

## 2. Aktor dan Hak Akses
| Aktor | Login | Hak akses |
|---|---|---|
| **Admin/Kasir** | Wajib, memakai Laravel Sanctum | Checkout, kelola barang dan stok, lihat riwayat transaksi, menjalankan demo |
| **Pelanggan** | Tidak perlu login | Melihat daftar barang aktif beserta harga dan sisa stok; checkout publik hanya jika `PUBLIC_CHECKOUT_ENABLED` aktif (pembayaran disimulasikan) |

Catatan:
- Hanya ada **satu peran internal**, yaitu Admin/Kasir. Tidak ada pemisahan
  role admin dan kasir, dan tidak ada kolom `role` di database.
- Pelanggan bukan akun pengguna. Pelanggan tidak disimpan di tabel `users`
  dan tidak memiliki token akses.
- Tidak ada registrasi publik. Akun Admin/Kasir dibuat lewat seeder.
- Pembeli online pada skenario demo bukan aktor baru; ia hanya alat simulasi
  untuk menguji konflik stok dan dipicu oleh Admin/Kasir yang sudah login.

## 3. Fitur Inti (prioritas 1)

### 3.1 Pelanggan (tanpa login)
1. **Katalog publik**: menampilkan nama, harga, dan sisa stok barang aktif.
2. **Pencarian nama barang** (opsional): membantu pelanggan menemukan barang.
3. **Checkout publik opsional**: pelanggan dapat membeli dari katalog melalui
   `POST /api/public/checkout` **hanya jika** `PUBLIC_CHECKOUT_ENABLED=true`
   (`config('koperasi.public_checkout')`). Pembayaran disimulasikan. Jika
   nonaktif, endpoint mengembalikan 404 tanpa memproses apa pun. Pelanggan tetap
   tidak dapat mengubah barang, menambah stok, melihat riwayat transaksi, atau
   mengakses endpoint checkout kasir.

### 3.2 Admin/Kasir (wajib login)
1. **Login**: memakai email dan password, menghasilkan token Sanctum.
2. **Logout**: mencabut token yang sedang dipakai.
3. **Daftar barang**: menampilkan nama, harga, dan sisa stok.
4. **Keranjang belanja**: tambah barang, ubah jumlah, hapus item, total otomatis.
5. **Checkout multi-item**: backend menghitung total dari harga di database,
   mengurangi stok semua item, dan menyimpan transaksi. Bersifat all-or-nothing.
6. **Riwayat transaksi**: daftar penjualan beserta detail barang dan total.

## 4. Fitur Kelola Barang (prioritas 2, khusus Admin/Kasir)
1. **Tambah barang baru**: nama, harga, stok awal.
2. **Tambah stok (restock)**: Admin/Kasir mengirim jumlah tambahan, bukan
   menimpa stok.
3. **Ubah nama dan harga** barang.
4. **Nonaktifkan barang** (opsional): barang yang pernah terjual tidak dihapus
   permanen, hanya ditandai nonaktif agar riwayat tetap utuh.

## 5. Aturan Bisnis

### 5.1 Integritas Stok
- Stok tidak boleh negatif.
- Checkout bersifat **all-or-nothing**: jika satu item gagal, seluruh
  transaksi dibatalkan dan stok semua item kembali seperti semula.
- Harga dan total dihitung di backend, bukan dipercaya dari klien.
- Jumlah beli harus bilangan bulat lebih dari 0.
- Harga harus lebih dari 0. Stok awal harus bilangan bulat >= 0.
- Jumlah restock harus bilangan bulat lebih dari 0.
- Restock menambah dari stok saat ini (bukan menimpa), dilakukan dengan
  penguncian baris agar tidak bentrok dengan penjualan.
- Barang nonaktif tidak muncul di daftar jual dan tidak bisa di-checkout.
- Transaksi yang sudah tersimpan tidak bisa diubah atau dihapus.

### 5.2 Autentikasi dan Otorisasi
- Admin/Kasir wajib login sebelum melakukan checkout, kelola barang, melihat
  riwayat, atau menjalankan demo.
- Login memakai email dan password. Password disimpan dalam bentuk hash dan
  tidak pernah dikembalikan di response API.
- Login berhasil menghasilkan **token Sanctum**. Klien mengirim token tersebut
  pada header `Authorization: Bearer <token>`.
- Logout mencabut token yang sedang dipakai sehingga tidak bisa digunakan lagi.
- Endpoint publik hanya:
  - `GET /api/products` untuk katalog pelanggan,
  - `POST /api/login` untuk login Admin/Kasir,
  - `GET /api/ping` sebagai health check tanpa data sensitif,
  - `POST /api/public/checkout` (opsional, hanya aktif jika
    `PUBLIC_CHECKOUT_ENABLED=true`, throttle 20/menit) untuk checkout katalog
    oleh guest dengan pembayaran disimulasikan.
- Semua endpoint lain wajib memakai middleware `auth:sanctum`.
- Pelanggan tidak boleh mengakses checkout kasir (`/api/checkout`), kelola
  barang, riwayat transaksi, simulasi pembeli online, atau demo edge case.
- Login gagal harus mengembalikan pesan umum (tidak membocorkan apakah email
  terdaftar atau tidak).
- Percobaan login dibatasi (rate limit) untuk mengurangi brute force.
- Route guard di frontend hanya untuk kenyamanan UI. Sumber kebenaran otorisasi
  tetap middleware backend.
- **`CheckoutService` tidak boleh diubah.** Autentikasi dan pengecekan config
  checkout publik dilakukan di route/middleware, bukan di dalam service. Jangan
  menambahkan parameter user/actor ke `CheckoutService`; checkout publik memakai
  method `checkout()` yang sama.
- Riwayat transaksi bersifat global untuk semua Admin/Kasir. Tidak ada kolom
  `user_id` di tabel `transactions`. Menambahkan kolom tersebut memerlukan
  perubahan alur checkout di luar `CheckoutService` dan tidak diminta, sehingga
  di luar cakupan.

## 6. The 30% Hard Problem
**Skenario:** Admin/Kasir checkout 5 jenis barang. Saat proses berjalan, stok
barang ke-4 habis karena dibeli lewat simulasi pembelian online.

**Hasil yang diharapkan:**
- Seluruh transaksi di-rollback (stok barang 1-5 tidak berubah).
- API mengembalikan error yang menyebut barang mana yang gagal.
- Server tetap berjalan normal.
- Dua checkout bersamaan untuk stok terakhir: hanya satu yang berhasil.

**Catatan peran:**
- Checkout kasir (`/api/checkout`) hanya bisa dipicu oleh Admin/Kasir yang sudah
  login. Checkout publik opsional dapat dipicu guest melalui
  `/api/public/checkout` hanya jika `PUBLIC_CHECKOUT_ENABLED` aktif, dengan
  pembayaran disimulasikan.
- Endpoint simulasi pembelian online dan demo edge case hanya bisa diakses
  Admin/Kasir.
- Logika inti pada `CheckoutService` tetap sama seperti versi sebelumnya dan
  tidak diubah.

## 7. Acceptance Criteria

### 7.1 Fitur Lama (tetap berlaku)
- [X] Checkout normal: stok berkurang sesuai jumlah, transaksi tercatat.
- [X] Checkout dengan 1 item stok habis: semua rollback, stok semua item utuh.
- [X] Dua request bersamaan saat stok sisa 1: satu sukses, satu ditolak.
- [X] Stok tidak pernah negatif dalam kondisi apa pun.
- [X] Total transaksi dihitung dari harga di database, bukan dari klien.
- [X] Input tidak valid ditolak dengan pesan error jelas.
- [X] Restock bersamaan dengan penjualan tidak menghilangkan salah satunya.
- [X] Barang yang pernah terjual tidak bisa dihapus permanen.

### 7.2 Peran dan Autentikasi (target T23-T27)
- [X] Pelanggan dapat melihat daftar barang dan stok tanpa login.
- [X] Admin/Kasir wajib login untuk checkout, kelola barang, dan riwayat.
- [X] Login dengan kredensial benar menghasilkan token Sanctum.
- [X] Login dengan kredensial salah ditolak dengan pesan umum.
- [X] Logout mencabut token; request berikutnya dengan token itu mendapat 401.
- [X] Guest mendapat 401 pada semua endpoint Admin/Kasir.
- [X] Password dan token tidak pernah muncul di response data user.
- [X] Tidak ada registrasi publik dan tidak ada kolom role di database.
- [X] `CheckoutService` tidak berubah dan seluruh tes checkout lama tetap lulus
      setelah autentikasi ditambahkan.
- [X] Checkout publik hanya aktif jika `PUBLIC_CHECKOUT_ENABLED=true`; jika
      nonaktif mengembalikan 404 dan stok tetap. Pembayaran disimulasikan dan
      `CheckoutService` tetap tidak berubah.

## 8. Batasan Teknis
- Arsitektur 3-tier: Vue (klien), Laravel REST API (MVC), MySQL (InnoDB).
- Satu backend monolit (bukan microservices).
- Transaksi memakai database transaction dan row locking.
- Login memakai **Laravel Sanctum** dengan token Bearer (personal access token),
  bukan session cookie.
- Tabel `users` dan `personal_access_tokens` disediakan Laravel/Sanctum.
- Satu peran internal (Admin/Kasir); Pelanggan adalah guest tanpa akun.
- Frontend memakai Vue Router dengan guard untuk route Admin/Kasir.
- `CheckoutService` bersifat beku dan tidak boleh diubah pada perubahan ini.

## 9. Di Luar Cakupan
Registrasi publik, akun pelanggan, multi-role atau pemisahan role admin/kasir,
reset password, verifikasi email, login OAuth/sosial, pembayaran digital nyata
(pembayaran checkout publik disimulasikan), cetak struk fisik, laporan keuangan
lanjutan, dan audit trail per pengguna.
