# TASKS: koperasi

Aturan: kerjakan SATU task per sesi. Baca REQUIREMENTS.md, ARCHITECTURE.md,
dan RULES.md sebelum mulai. Centang task hanya jika "Selesai jika" terpenuhi.

## Fase 0: Setup
- [X] **T1. Setup backend Laravel**
  Buat proyek Laravel di `backend/`, hubungkan ke MySQL lewat `.env`.
  Selesai jika: `php artisan migrate` berjalan tanpa error.
- [X] **T2. Setup frontend Vue**
  Buat proyek Vue (Vite) di `frontend/`, atur CORS di Laravel.
  Selesai jika: frontend bisa memanggil satu endpoint contoh dari backend.

## Fase 1: Database
- [X] **T3. Migration dan model Product**
  Tabel `products` (name, price, stock unsigned, is_active) sesuai ARCHITECTURE.md.
  Selesai jika: migration berjalan, model Product ada.
- [X] **T4. Migration dan model transaksi**
  Tabel `transactions` dan `transaction_items` dengan foreign key.
  Selesai jika: relasi antar model berfungsi.
- [X] **T5. Seeder data barang**
  Isi 8-10 barang contoh (pulpen, buku, air mineral, dll.).
  Selesai jika: `php artisan db:seed` mengisi tabel products.

## Fase 2: Inti Backend (The 30% Hard Problem)
- [X] **T6. GET /api/products**
  Daftar barang aktif beserta stok.
  Selesai jika: endpoint mengembalikan JSON barang dari database.
- [X] **T7. CheckoutService dan POST /api/checkout**
  `DB::transaction`, `lockForUpdate`, urut by product_id, total dihitung
  di backend, rollback jika satu item gagal.
  Selesai jika: checkout normal menyimpan transaksi dan mengurangi stok.
- [X] **T8. Tes checkout**
  Tes: sukses, item stok habis (semua rollback, stok utuh), barang tidak
  ada, input tidak valid, harga dari klien diabaikan.
  Selesai jika: semua tes lulus.
- [X] **T9. Tes konflik dan simulasi online**
  Buat POST /api/simulate-online-purchase. Uji dua request bersamaan untuk
  stok terakhir (misal dengan skrip dua request paralel).
  Selesai jika: hanya satu berhasil, stok tidak pernah negatif.
- [X] **T10. Riwayat transaksi**
  GET /api/transactions dan GET /api/transactions/{id}.
  Selesai jika: riwayat tampil beserta detail barang.

## Fase 3: Frontend Inti
- [X] **T11. Modul API dan halaman daftar barang**
  Semua panggilan API lewat `src/api/`. Tampilkan nama, harga, stok.
  Selesai jika: daftar barang tampil di layar kasir.
- [X] **T12. Keranjang belanja**
  Tambah, ubah jumlah, hapus item, total otomatis.
  Selesai jika: keranjang bekerja tanpa memanggil backend.
- [X] **T13. Checkout dan penanganan error**
  Tombol Checkout (nonaktif saat loading), tampilkan pesan error backend,
  muat ulang stok setelah gagal.
  Selesai jika: checkout sukses dan gagal terlihat jelas di UI.
- [X] **T14. Halaman riwayat**
  Daftar transaksi dan detailnya.
  Selesai jika: riwayat tampil dan sesuai database.

## Fase 4: Kelola Barang (prioritas 2)
- [X] **T15. Backend kelola barang**
  POST /api/products, PUT /api/products/{id}, POST /api/products/{id}/restock
  (pakai lock, menambah bukan menimpa).
  Selesai jika: ketiga endpoint bekerja dengan validasi.
- [X] **T16. Tes restock**
  Tes: restock normal, jumlah tidak valid, restock bersamaan dengan penjualan.
  Selesai jika: semua tes lulus.
- [X] **T17. Halaman Kelola Barang**
  Formulir tambah barang, ubah harga/nama, tombol tambah stok.
  Selesai jika: kasir bisa menambah barang dan stok dari UI.
- [X] **T18. Nonaktifkan barang (opsional)**
  PATCH /api/products/{id}/deactivate dan tombol di UI.
  Selesai jika: barang nonaktif hilang dari daftar jual, riwayat tetap utuh.

## Fase 5: Finalisasi dan Demo
- [X] **T19. Skenario demo edge case**
  Siapkan cara memicu skenario 30% saat presentasi (tombol atau skrip):
  checkout 5 barang, barang ke-4 diambil pembeli online di tengah proses.
  Selesai jika: demo bisa diulang dan hasilnya rollback dengan pesan jelas.
  Cara memicu: tombol di halaman `/demo` atau `php artisan demo:edge-case`.
- [X] **T20. README**
  Cara instal, menjalankan, dan menguji.
  Selesai jika: orang lain bisa menjalankan proyek dari README.
- [X] **T21. Review akhir**
  Cek semua Acceptance Criteria di REQUIREMENTS.md dan commit terakhir.
  Selesai jika: semua kotak tercentang, repo bersih.

## Fase 6: Perubahan Peran (Admin/Kasir dan Pelanggan)
- [X] **T22. Perbarui dokumen untuk peran baru**
  Sesuaikan REQUIREMENTS.md, ARCHITECTURE.md, RULES.md, dan TASKS.md:
  Admin/Kasir wajib login memakai Sanctum, Pelanggan tanpa login hanya melihat
  katalog dan stok. Tambahkan T22-T27. `CheckoutService` tetap tidak diubah.
  Selesai jika: keempat dokumen konsisten, T23-T27 tercatat, dan tidak ada kode
  aplikasi yang diubah.

- [X] **T23. Backend autentikasi Sanctum dan proteksi route**
  Sanctum sudah terpasang. Tambah `AuthController`, `AuthService`, dan
  `LoginRequest`; buat `POST /api/login`, `POST /api/logout`, `GET /api/me`
  (ganti route `/api/user` lama). Lindungi semua endpoint admin dengan
  `auth:sanctum`, biarkan `GET /api/products` publik. Tambah `AdminUserSeeder`
  (daftarkan di `DatabaseSeeder`) dengan email/password dari `.env`
  (`ADMIN_EMAIL`, `ADMIN_PASSWORD`) dan default demo
  `admin@koperasi.test` / `password`. Beri rate limit pada login.
  Selesai jika: login menghasilkan token Bearer, logout mencabut token, guest
  mendapat 401 di endpoint admin, katalog tetap publik, dan `CheckoutService`
  tidak berubah.

- [X] **T24. Tes autentikasi dan otorisasi backend**
  Tes login sukses/gagal, logout, guest 401, katalog publik 200, dan password/
  token tidak terekspos. Sesuaikan tes fitur lama (checkout, restock, produk,
  transaksi, demo) agar memakai `actingAs()`/`Sanctum::actingAs()` tanpa
  melemahkan middleware.
  Selesai jika: semua tes lulus, termasuk seluruh tes checkout dan konflik stok.

- [X] **T25. Frontend login, auth state, dan route guard**
  Buat halaman `/login`, `src/api/auth.js`, dan `src/composables/useAuth.js`.
  Simpan token, validasi sesi lewat `GET /api/me` saat aplikasi dimuat,
  suntikkan `Authorization: Bearer` di `src/api/client.js` hanya untuk request
  admin (request publik seperti katalog tidak mengirim token), tangani 401
  secara terpusat, lindungi route admin dengan guard, dan tambah tombol logout
  di header.
  Selesai jika: Admin/Kasir bisa login/logout, halaman admin tidak bisa dibuka
  tanpa token, dan token tidak dikirim ke endpoint publik.

- [X] **T26. Halaman katalog publik dan penyesuaian area admin**
  Jadikan `/` sebagai katalog publik read-only (nama, harga, stok) tanpa
  keranjang/checkout. Pindahkan kasir ke `/kasir`, sesuaikan header/navigasi,
  dan pastikan kelola barang, riwayat, serta demo hanya untuk Admin/Kasir.
  Checkout tetap memakai `CheckoutService` tanpa perubahan.
  Selesai jika: Pelanggan dapat melihat katalog tanpa login dan tidak menemukan
  aksi checkout/kelola; Admin/Kasir tetap bisa checkout dan mengelola barang.

- [X] **T27. Tes end-to-end, README, dan review akhir**
  Uji alur Pelanggan dan Admin/Kasir, perbarui README (akun demo, login,
  endpoint publik/admin), dan cek Acceptance Criteria baru di REQUIREMENTS.md.
  Pastikan `CheckoutService` tidak berubah.
  Selesai jika: semua tes lulus, README akurat, acceptance criteria peran baru
  tercentang, dan repo bersih.

  ## Fase 6: Pesanan Online
- [x] **T28. Perbarui dokumen** (REQUIREMENTS, ARCHITECTURE, RULES, TASKS).
  Selesai jika: dokumen memuat bagian pesanan online.
- [X] **T29. Tabel dan model pesanan**
  `orders` dan `order_items`, model Order dan OrderItem.
  Selesai jika: migrasi berjalan, relasi model berfungsi.
- [ ] **T30. Buat pesanan (publik) dan tesnya**
  POST /api/orders, OrderService, validasi, throttle.
  Selesai jika: stok berkurang, dua pesanan berebut stok terakhir hanya satu berhasil.
- [ ] **T31. Endpoint kasir dan tesnya**
  Daftar pesanan, tandai diambil, batalkan.
  Selesai jika: diambil membuat transaksi tanpa mengurangi stok, batal mengembalikan stok sekali.
- [ ] **T32. Halaman pelanggan: pesan**
  Tombol pesan, formulir nama dan WA, kode pesanan, tampilan "dipesan" di katalog.
  Selesai jika: pelanggan bisa memesan dari /katalog.
- [ ] **T33. Halaman Pesanan untuk kasir**
  Daftar pesanan, tombol tandai diambil dan batalkan.
  Selesai jika: kasir dapat memproses pesanan dari layar.
- [ ] **T34. Perbarui demo dan README**
  Selesai jika: demo pelanggan versus kasir dapat diulang.