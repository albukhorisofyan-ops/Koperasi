# RULES: Koperasi

File ini wajib dibaca AI sebelum menulis atau mengubah kode.
Rujukan: REQUIREMENTS.md, ARCHITECTURE.md, TASKS.md.

## 1. Aturan Inti: Integritas Data (ACID)
1. Semua operasi yang mengubah stok WAJIB di dalam `DB::transaction()`.
2. Checkout bersifat all-or-nothing. Jika satu item gagal, lempar exception
   agar seluruh transaksi rollback. Jangan pernah menangkap error lalu
   melanjutkan dengan transaksi sebagian.
3. Sebelum membaca stok untuk diubah, ambil barisnya dengan `lockForUpdate()`
   di dalam transaksi. Dilarang pola "baca stok, cek di PHP, lalu update"
   tanpa lock.
4. Urutkan item berdasarkan `product_id` sebelum dikunci (cegah deadlock).
5. Stok tidak boleh negatif. Cek di kode DAN pasang pengaman di database
   (kolom unsigned atau CHECK constraint).
6. Restock menambah stok saat ini (`stock + n`), tidak boleh menimpa dengan
   nilai dari klien.
7. Tabel memakai mesin InnoDB.
8. Transaksi yang sudah tersimpan tidak boleh diubah atau dihapus.
9. **`CheckoutService` adalah komponen beku.** Jangan mengubah signature,
   isi method, urutan locking, perhitungan total, atau perilaku rollback.
   Autentikasi tidak boleh disisipkan ke dalam service ini.

## 2. Aturan Autentikasi dan Otorisasi
1. Hanya ada SATU peran internal: **Admin/Kasir**. Jangan menambahkan kolom
   `role`, tabel `roles`, gate, atau policy berbasis role.
2. **Pelanggan adalah guest.** Jangan membuat akun, tabel, atau model khusus
   pelanggan. Pelanggan hanya boleh mengakses katalog publik.
3. Endpoint publik hanya:
   - `GET /api/products`
   - `POST /api/login`
   - `GET /api/ping` (health check tanpa data sensitif)
   Semua endpoint lain WAJIB memakai middleware `auth:sanctum`.
4. Login memakai Laravel Sanctum dengan token Bearer. Jangan mengganti ke
   session cookie, JWT pihak ketiga, atau mekanisme lain tanpa persetujuan.
5. Password wajib di-hash (cast `hashed` Laravel). Jangan pernah menyimpan
   atau mengembalikan password plain-text.
6. Field `password`, `remember_token`, dan data token sensitif wajib
   di-`$hidden` pada model. Response user tidak boleh memuat hash password.
7. Token dibuat dengan `createToken()`, dikembalikan sekali ke klien, dan
   dikirim melalui header `Authorization: Bearer <token>`.
8. Logout wajib menghapus token yang sedang dipakai
   (`currentAccessToken()->delete()`), bukan hanya menghapus token di klien.
9. Jangan menaruh token di URL, query string, atau log. Jangan mencatat header
   `Authorization` maupun password.
10. Login gagal memakai pesan umum (`"Email atau password salah"`) agar tidak
    membocorkan apakah email terdaftar.
11. Endpoint login wajib diberi rate limit (misalnya `throttle:5,1`).
12. Jangan menyediakan registrasi publik. Akun Admin/Kasir dibuat lewat
    `AdminUserSeeder`; kredensial dapat diatur melalui `.env`
    (`ADMIN_EMAIL`, `ADMIN_PASSWORD`) dengan nilai default khusus demo.
13. Route guard frontend hanya untuk UX. Jangan mengandalkan guard untuk
    keamanan; backend tetap sumber kebenaran.
14. `CheckoutService` tidak boleh diubah untuk kebutuhan autentikasi. Proteksi
    checkout dilakukan di route/middleware, bukan di dalam service.

## 3. Aturan Keamanan dan Validasi
1. Jangan percaya data dari klien. Harga, subtotal, dan total SELALU dihitung
   ulang di backend dari data database.
2. Validasi semua input memakai Form Request Laravel (jumlah bulat > 0,
   harga > 0, product_id harus ada, email valid, password wajib).
3. Gunakan Eloquent atau query binding. Dilarang menyusun SQL dari string
   input.
4. Jangan tampilkan stack trace atau detail error internal ke klien. Detail
   dicatat di log.
5. Konfigurasi dan kredensial hanya di `.env`. Jangan commit `.env`.
6. CORS hanya mengizinkan origin frontend yang tepercaya. Jangan memakai
   wildcard untuk request ber-token di produksi.
7. Token Sanctum sebaiknya memiliki masa berlaku (misalnya 12 jam) dan dicabut
   saat logout. Untuk demo lokal, masa berlaku dapat dikonfigurasi di
   `config/sanctum.php`.
8. Jangan mengirim token ke endpoint publik yang tidak membutuhkannya.
9. Gunakan HTTPS di produksi. Token di `localStorage` rentan jika terjadi XSS,
   sehingga jangan merender HTML mentah dari input pengguna.

## 4. Aturan Arsitektur
1. Struktur MVC + Service. Controller tipis: terima request, panggil service,
   kembalikan response.
2. Logika bisnis dan transaksi hanya di Service (`AuthService`,
   `CheckoutService`, `ProductService`, `TransactionService`, `DemoService`),
   bukan di Controller atau Model.
3. Satu controller menangani satu tanggung jawab. Jangan menaruh query kompleks
   atau aturan bisnis di controller.
4. `AuthController` menangani login, logout, dan profil. Verifikasi kredensial
   dan pembuatan/penghapusan token diletakkan di `AuthService`.
5. Semua panggilan API dari frontend lewat `src/api/`. Dilarang memanggil
   `fetch` langsung dari komponen/view.
6. Token disuntikkan secara terpusat di `src/api/client.js`. Komponen tidak
   boleh menulis header `Authorization` sendiri.
7. State autentikasi dikelola di `src/composables/useAuth.js`. Jangan menyebar
   status login ke banyak komponen secara ad-hoc.
8. Halaman publik dan admin dipisahkan. `PublicCatalogView` tidak boleh
   mengimpor `useCart` atau API checkout.
9. Route admin wajib memakai `meta.requiresAuth` dan guard router. Jika token
   tidak ada atau 401, arahkan ke `/login`.
10. Pertahankan struktur, penamaan, dan gaya kode yang sudah ada. Jangan
    melakukan refactor besar yang tidak diminta.

## 5. Aturan Pengujian
1. Setiap endpoint baru wajib memiliki feature test.
2. Tes autentikasi minimal mencakup:
   - login sukses menghasilkan token,
   - login gagal ditolak dengan pesan umum,
   - logout mencabut token,
   - guest mendapat 401 pada endpoint admin,
   - `GET /api/products` tetap 200 tanpa token,
   - password/token tidak muncul di response user.
3. Tes fitur lama yang memanggil endpoint admin wajib memakai
   `actingAs()` atau `Sanctum::actingAs()`. Jangan melemahkan middleware
   (misalnya menghapus `auth:sanctum`) hanya agar tes lama lulus.
4. Tes `CheckoutService` dan skenario rollback/locking tidak boleh diubah
   perilakunya. Jika perlu penyesuaian, hanya tambahkan autentikasi pada
   pemanggilan HTTP di test.
5. Jalankan `php artisan test` dan pastikan semua tes lulus sebelum menandai
   task selesai.
6. Jangan mengarahkan tes ke database produksi. Gunakan database tes yang
   terpisah dan bersihkan data sesuai pola tes yang ada.

## 6. Larangan Perubahan
1. Jangan mengubah `CheckoutService`.
2. Jangan menambahkan role, tabel role, atau registrasi publik.
3. Jangan membuka endpoint admin tanpa `auth:sanctum`.
4. Jangan menambahkan `user_id` ke `transactions` hanya untuk audit; itu di
   luar cakupan dan memerlukan perubahan alur checkout di luar
   `CheckoutService`.
5. Jangan mengubah aturan stok, locking, atau perhitungan total.
6. Jangan commit `.env`, token, atau kredensial.

## 7. Aturan Pesanan Online
1. Semua perubahan stok dari pesanan WAJIB di dalam `DB::transaction()` dengan
   `lockForUpdate()`, item diurutkan berdasarkan product_id.
2. Tandai diambil dan batalkan WAJIB mengunci baris pesanan dan memeriksa
   status `menunggu` di dalam transaksi (mencegah proses ganda).
3. Tandai diambil tidak boleh mengurangi stok. Batalkan mengembalikan stok
   tepat satu kali.
4. Harga dihitung di backend. Jangan percaya harga dari klien.
5. Endpoint publik pesanan wajib memakai throttle dan validasi batas
   (maks 5 jenis barang, 10 pcs per barang).
6. Data pesanan hanya dibuka lewat kode pesanan. Jangan sediakan daftar
   pesanan untuk publik.
7. `CheckoutService` tidak boleh diubah oleh pekerjaan pesanan.
8. Tes pesanan wajib mencakup: dua pesanan berebut stok terakhir, batal dua
   kali, dan pesanan versus checkout kasir.