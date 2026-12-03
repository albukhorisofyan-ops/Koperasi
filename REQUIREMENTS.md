# REQUIREMENTS: Koperasi

## 1. Tujuan
Sistem POS (Point of Sales) untuk koperasi kampus. Admin/Kasir memproses
penjualan, mengelola barang dan stok, memproses pesanan online, serta melihat
riwayat transaksi. Pelanggan dapat melihat katalog barang dan sisa stok tanpa
login, serta memesan barang secara online untuk diambil di koperasi.

Fokus utama tetap **integritas stok**: checkout dan pesanan bersifat
all-or-nothing dan tidak boleh menghasilkan stok negatif, termasuk saat
pelanggan online dan kasir berebut barang yang sama.

## 2. Aktor dan Hak Akses
| Aktor | Login | Hak akses |
|---|---|---|
| **Admin/Kasir** | Wajib, memakai Laravel Sanctum | Checkout, kelola barang dan stok, lihat riwayat transaksi, memproses pesanan online (tandai diambil, batalkan), menjalankan demo |
| **Pelanggan** | Tidak perlu login | Melihat katalog, membuat pesanan online (ambil di koperasi, bayar di kasir), melihat status pesanan lewat kode pesanan |

Catatan:
- Hanya ada **satu peran internal**, yaitu Admin/Kasir. Tidak ada pemisahan
  role admin dan kasir, dan tidak ada kolom `role` di database.
- Pelanggan bukan akun pengguna. Pelanggan tidak disimpan di tabel `users`
  dan tidak memiliki token akses. Identitas pelanggan pada pesanan hanya nama
  dan nomor WA.
- Tidak ada registrasi publik. Akun Admin/Kasir dibuat lewat seeder.
- Simulasi pembeli online dan demo edge case tetap ada sebagai alat bantu
  presentasi, dan hanya bisa dipicu oleh Admin/Kasir yang sudah login.

## 3. Fitur Inti (prioritas 1)

### 3.1 Pelanggan (tanpa login)
1. **Katalog publik**: menampilkan nama, harga, sisa stok, dan jumlah yang
   sedang dipesan untuk barang aktif.
2. **Pencarian nama barang**: membantu pelanggan menemukan barang.
3. **Pesanan online (Pre-Order)**: memilih barang dan jumlah, mengisi nama dan
   nomor WA, lalu menerima kode pesanan. Barang diambil di koperasi dan
   dibayar di kasir.
4. **Cek status pesanan** memakai kode pesanan.
5. Pelanggan tidak dapat melakukan checkout kasir, mengubah barang,
   menambah stok, atau melihat riwayat transaksi dan daftar pesanan orang lain.

### 3.2 Admin/Kasir (wajib login)
1. **Login**: memakai email dan password, menghasilkan token Sanctum.
2. **Logout**: mencabut token yang sedang dipakai.
3. **Daftar barang**: menampilkan nama, harga, dan sisa stok.
4. **Keranjang belanja**: tambah barang, ubah jumlah, hapus item, total otomatis.
5. **Checkout multi-item**: backend menghitung total dari harga di database,
   mengurangi stok semua item, dan menyimpan transaksi. Bersifat all-or-nothing.
6. **Riwayat transaksi**: daftar penjualan beserta detail barang dan total.
7. **Kelola pesanan online**: melihat daftar pesanan, menandai pesanan
   diambil (menjadi transaksi), atau membatalkan pesanan (stok kembali).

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
  riwayat, memproses pesanan, atau menjalankan demo.
- Login memakai email dan password. Password disimpan dalam bentuk hash dan
  tidak pernah dikembalikan di response API.
- Login berhasil menghasilkan **token Sanctum**. Klien mengirim token tersebut
  pada header `Authorization: Bearer <token>`.
- Logout mencabut token yang sedang dipakai sehingga tidak bisa digunakan lagi.
- Endpoint publik hanya:
  - `GET /api/products` untuk katalog pelanggan,
  - `POST /api/orders` untuk membuat pesanan (dengan throttle),
  - `GET /api/orders/{code}` untuk melihat status pesanan lewat kode,
  - `POST /api/login` untuk login Admin/Kasir,
  - `GET /api/ping` sebagai health check tanpa data sensitif.
- Semua endpoint lain wajib memakai middleware `auth:sanctum`.
- Pelanggan tidak boleh mengakses checkout, kelola barang, riwayat transaksi,
  daftar pesanan, simulasi pembeli online, atau demo edge case.
- Login gagal harus mengembalikan pesan umum (tidak membocorkan apakah email
  terdaftar atau tidak).
- Percobaan login dibatasi (rate limit) untuk mengurangi brute force.
- Route guard di frontend hanya untuk kenyamanan UI. Sumber kebenaran otorisasi
  tetap middleware backend.
- **`CheckoutService` tidak boleh diubah.** Autentikasi dilakukan di route dan
  middleware, bukan di dalam service. Jangan menambahkan parameter user/actor
  ke `CheckoutService`.
- Riwayat transaksi bersifat global untuk semua Admin/Kasir. Tidak ada kolom
  `user_id` di tabel `transactions`.

### 5.3 Pesanan Online (Pre-Order)
- Pesanan dibuat tanpa login. Pelanggan mengisi nama dan nomor WA.
- Nama wajib. Nomor WA hanya angka, 10 sampai 15 digit.
- Maksimal 5 jenis barang per pesanan dan 10 pcs per barang.
- Barang nonaktif tidak bisa dipesan.
- Pembuatan pesanan memakai transaksi database dan penguncian baris; urutan
  item berdasarkan `product_id`; stok tidak boleh negatif.
- Stok langsung berkurang saat pesanan dibuat. Katalog menampilkan jumlah
  "dipesan" (total quantity dari pesanan berstatus `menunggu`).
- Harga dihitung di backend dan disimpan sebagai harga saat memesan.
- Status pesanan: `menunggu`, `diambil`, `dibatalkan`.
- **Tandai diambil**: membuat transaksi (tercatat di Riwayat) TANPA mengurangi
  stok lagi, karena stok sudah berkurang saat memesan.
- **Batalkan**: hanya untuk pesanan `menunggu`, mengembalikan stok tepat satu
  kali.
- Tandai diambil dan batalkan wajib mengunci baris pesanan dan memeriksa
  status `menunggu` di dalam transaksi.
- Pesanan `diambil` atau `dibatalkan` tidak bisa diubah lagi.
- Pelanggan hanya dapat melihat pesanan lewat kode pesanan. Tidak ada daftar
  pesanan publik.
- Pembayaran dilakukan di kasir saat barang diambil. Tidak ada pengantaran.

## 6. The 30% Hard Problem
**Skenario:** Admin/Kasir checkout 5 jenis barang. Saat proses berjalan, stok
barang ke-4 habis karena dipesan oleh pelanggan online (atau lewat simulasi
pembelian online pada demo).

**Hasil yang diharapkan:**
- Seluruh transaksi di-rollback (stok barang 1-5 tidak berubah).
- API mengembalikan error yang menyebut barang mana yang gagal.
- Server tetap berjalan normal.
- Dua checkout atau pesanan bersamaan untuk stok terakhir: hanya satu yang
  berhasil.

**Catatan peran:**
- Checkout hanya bisa dipicu oleh Admin/Kasir yang sudah login.
- Pesanan online dipicu pelanggan tanpa login, dan memakai penguncian baris
  yang sama dengan checkout.
- Endpoint simulasi pembelian online dan demo edge case hanya bisa diakses
  Admin/Kasir.
- Logika inti pada `CheckoutService` tetap sama seperti versi sebelumnya.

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

### 7.3 Pesanan Online (target T28-T34)
- [ ] Membuat pesanan mengurangi stok dan katalog menampilkan jumlah "dipesan".
- [ ] Dua pesanan bersamaan untuk stok terakhir: satu berhasil, satu ditolak.
- [ ] Barang yang dipesan pelanggan membuat checkout kasir yang berebut barang
      itu gagal dengan rollback penuh.
- [ ] Batalkan mengembalikan stok tepat satu kali (batal dua kali tidak
      menambah stok dua kali).
- [ ] Tandai diambil membuat transaksi dan stok tidak berubah lagi.
- [ ] Input pesanan tidak valid (nama kosong, nomor WA salah, jumlah di luar
      batas) ditolak dengan pesan jelas.
- [ ] Endpoint daftar pesanan, tandai diambil, dan batalkan mengembalikan 401
      untuk guest.
- [ ] `CheckoutService` tidak berubah dan seluruh tes lama tetap lulus.

## 8. Batasan Teknis
- Arsitektur 3-tier: Vue (klien), Laravel REST API (MVC), MySQL (InnoDB).
- Satu backend monolit (bukan microservices).
- Transaksi memakai database transaction dan row locking.
- Login memakai **Laravel Sanctum** dengan token Bearer (personal access token),
  bukan session cookie.
- Tabel `users` dan `personal_access_tokens` disediakan Laravel/Sanctum.
- Tabel pesanan: `orders` dan `order_items`.
- Satu peran internal (Admin/Kasir); Pelanggan adalah guest tanpa akun.
- Frontend memakai Vue Router dengan guard untuk route Admin/Kasir.
- `CheckoutService` bersifat beku dan tidak boleh diubah pada perubahan ini.

## 9. Di Luar Cakupan
Registrasi publik, akun pelanggan, multi-role atau pemisahan role admin/kasir,
reset password, verifikasi email, login OAuth/sosial, pembayaran online,
pembatalan otomatis pesanan karena kedaluwarsa, notifikasi WA, pengantaran,
cetak struk fisik, laporan keuangan lanjutan, dan audit trail per pengguna.