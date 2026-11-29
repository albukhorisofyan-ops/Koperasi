# ARCHITECTURE: Koperasi

## 1. Gambaran 3-Tier dan Dua Jalur Akses
```
[Pelanggan (guest)] --> [Vue: Katalog Publik]
        --GET /api/products (publik)--> [Laravel REST API (MVC)] --SQL--> [MySQL InnoDB]

[Admin/Kasir] --> [Vue: Login + Area Admin]
        --POST /api/login--> [Laravel REST API]
        --Authorization: Bearer <token>--> [Laravel REST API]
```
- **Klien (Vue):** satu aplikasi dengan dua area: katalog publik untuk
  Pelanggan dan area admin untuk Admin/Kasir.
- **Backend (Laravel):** routing, validasi, autentikasi Sanctum, aturan bisnis,
  dan transaksi database.
- **Database (MySQL):** penyimpanan data, token akses, dan jaminan ACID.

## 2. Aktor dan Matriks Akses
| Area | Pelanggan (guest) | Admin/Kasir (login) |
|---|---|---|
| Katalog barang dan stok | Ya | Ya |
| Login/logout | Tidak | Ya |
| Keranjang dan checkout | Tidak | Ya |
| Kelola barang dan stok | Tidak | Ya |
| Riwayat transaksi | Tidak | Ya |
| Simulasi pembeli online | Tidak | Ya |
| Demo edge case | Tidak | Ya |

Catatan:
- Hanya ada satu peran internal, yaitu Admin/Kasir. Tidak ada kolom `role`,
  tabel `roles`, atau gate/policy berbasis role.
- Pelanggan adalah guest tanpa akun dan tanpa token.
- Pembatasan akses dilakukan di backend dengan middleware `auth:sanctum`.
  Route guard frontend hanya membantu pengalaman pengguna.

## 3. Struktur Folder
```
koperasi/
├── backend/    (Laravel)
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/   # AuthController, CheckoutController, ProductController, ...
│   │   │   └── Requests/      # LoginRequest, CheckoutRequest, StoreProductRequest, ...
│   │   ├── Models/            # User, Product, Transaction, TransactionItem
│   │   └── Services/          # AuthService, CheckoutService (beku), ProductService, ...
│   ├── database/
│   │   ├── migrations/        # users, personal_access_tokens, products, transactions, ...
│   │   └── seeders/           # ProductSeeder, AdminUserSeeder
│   └── routes/api.php
├── frontend/   (Vue)
│   └── src/
│       ├── api/               # client.js, auth.js, products.js, checkout.js, transactions.js
│       ├── composables/       # useAuth.js, useCart.js
│       ├── router/            # route publik dan admin + guard
│       └── views/             # PublicCatalogView, LoginView, CashierView, ManageProductsView, ...
├── REQUIREMENTS.md
├── ARCHITECTURE.md
├── RULES.md
└── TASKS.md
```

## 4. Skema Database (ERD)
```mermaid
erDiagram
    users ||--o{ personal_access_tokens : "memiliki token"
    products ||--o{ transaction_items : "dijual dalam"
    transactions ||--|{ transaction_items : "berisi"
    users {
        bigint id PK
        string name
        string email UK
        string password "hash, tidak pernah dikembalikan"
        timestamps
    }
    personal_access_tokens {
        bigint id PK
        string tokenable_type
        bigint tokenable_id
        string name
        string token UK "hash token"
        text abilities
        timestamp last_used_at
        timestamp expires_at
        timestamps
    }
    products {
        bigint id PK
        string name
        int price
        int stock "unsigned, tidak boleh negatif"
        boolean is_active "false = nonaktif"
        timestamps
    }
    transactions {
        bigint id PK
        int total
        timestamps
    }
    transaction_items {
        bigint id PK
        bigint transaction_id FK
        bigint product_id FK
        int quantity
        int price_at_purchase
        int subtotal
    }
```
Catatan:
- Harga disimpan sebagai bilangan bulat (rupiah), tanpa desimal.
- `price_at_purchase` menyimpan harga saat transaksi, agar riwayat tidak
  berubah jika harga barang diubah nanti.
- `stock` bertipe unsigned sebagai lapisan pengaman kedua di database.
- `is_active` dipakai untuk menonaktifkan barang tanpa menghapus riwayat.
- Foreign key dari `transaction_items.product_id` mencegah penghapusan
  barang yang sudah pernah terjual.
- `users` tidak memiliki kolom `role` karena hanya ada satu peran internal.
- `transactions` tidak memiliki `user_id`. Riwayat bersifat global untuk semua
  Admin/Kasir. Menambahkan `user_id` memerlukan perubahan alur checkout di luar
  `CheckoutService`, sehingga tidak dilakukan.
- `personal_access_tokens` adalah tabel bawaan Laravel Sanctum untuk token
  Bearer.

## 5. Alur Autentikasi Sanctum
1. Admin/Kasir membuka halaman `/login`.
2. Klien mengirim `POST /api/login` dengan `{ email, password }`.
3. `LoginRequest` memvalidasi format input. Endpoint diberi rate limit.
4. `AuthService` memverifikasi kredensial. Jika gagal, kembalikan 401 dengan
   pesan umum `"Email atau password salah"`.
5. Jika berhasil, buat token Sanctum dengan `createToken()`.
6. Response berisi data user (tanpa password) dan plain-text token. Token hanya
   ditampilkan sekali.
7. Klien menyimpan token dan mengirim header
   `Authorization: Bearer <token>` pada setiap request admin.
8. Middleware `auth:sanctum` memvalidasi token. Token tidak valid atau tidak ada
   menghasilkan 401.
9. Saat logout, klien memanggil `POST /api/logout`; backend menghapus token yang
   sedang dipakai. Klien menghapus token lokal dan kembali ke halaman login.
10. Jika klien menerima 401 pada request lain, token lokal dibersihkan dan user
    diarahkan ke `/login`.
11. Saat aplikasi dimuat dan token tersimpan, klien memanggil `GET /api/me`
    untuk memvalidasi sesi. Jika 401, token lokal dibersihkan.

**Keputusan:** memakai token Bearer, bukan Sanctum SPA cookie. Alasan:
frontend sudah memakai `fetch` melalui `src/api/client.js`, pengembangan
memakai proxy Vite, dan mode token tidak memerlukan alur CSRF cookie. Dengan
demikian autentikasi tetap sederhana dan konsisten dengan struktur yang ada.

## 6. Proteksi Route
### 6.1 Endpoint Publik
| Method | Endpoint | Fungsi |
|---|---|---|
| GET | `/api/products` | Katalog barang aktif dan stok untuk Pelanggan |
| POST | `/api/login` | Login Admin/Kasir, mengembalikan token |
| GET | `/api/ping` | Health check, tanpa data sensitif |

### 6.2 Endpoint Admin/Kasir (`auth:sanctum`)
| Method | Endpoint | Fungsi |
|---|---|---|
| GET | `/api/me` | Profil Admin/Kasir yang sedang login |
| POST | `/api/logout` | Cabut token yang sedang dipakai |
| POST | `/api/products` | Tambah barang baru |
| PUT | `/api/products/{id}` | Ubah nama atau harga |
| POST | `/api/products/{id}/restock` | Tambah stok (jumlah tambahan) |
| PATCH | `/api/products/{id}/deactivate` | Nonaktifkan barang |
| POST | `/api/checkout` | Checkout multi-item (all-or-nothing) |
| GET | `/api/transactions` | Riwayat transaksi |
| GET | `/api/transactions/{id}` | Detail satu transaksi |
| POST | `/api/simulate-online-purchase` | Simulasi pembeli online (demo) |
| POST | `/api/demo/edge-case` | Jalankan skenario demo konflik stok |

Catatan:
- `GET /api/products` tetap publik karena dibutuhkan Pelanggan. Endpoint ini
  hanya mengembalikan barang aktif, sehingga barang nonaktif tidak bocor ke
  katalog publik.
- Halaman kelola barang memakai endpoint publik yang sama untuk membaca daftar
  barang aktif, tetapi semua operasi tulis tetap memerlukan token.
- Tidak ada endpoint registrasi publik.

## 7. Alur Checkout (CheckoutService Tidak Diubah)
1. Route `POST /api/checkout` dilindungi `auth:sanctum`. Request tanpa token
   ditolak 401 sebelum mencapai controller.
2. Klien mengirim `{ items: [{ product_id, quantity }] }`.
3. Backend memvalidasi input.
4. `CheckoutService::checkout()` menjalankan `DB::transaction`:
   a. Urutkan item berdasarkan `product_id` (hindari deadlock).
   b. Untuk tiap item: ambil produk dengan `lockForUpdate()`.
   c. Jika barang tidak aktif atau stok < quantity: lempar error,
      seluruh transaksi rollback.
   d. Kurangi stok, hitung subtotal dari harga di database.
5. Simpan `transactions` dan `transaction_items`.
6. COMMIT. Kembalikan struk ke klien.

**Penting:** autentikasi hanya ditambahkan di route/middleware. Isi
`CheckoutService` tidak berubah: tidak ada parameter user baru, tidak ada
perubahan locking, dan tidak ada perubahan perhitungan total/rollback.

## 8. Alur Restock
1. Route dilindungi `auth:sanctum`.
2. Klien mengirim `{ quantity }` (bilangan bulat > 0).
3. `DB::transaction`: ambil produk dengan `lockForUpdate()`.
4. Tambahkan `quantity` ke stok saat ini, simpan, COMMIT.

## 9. Alur Simulasi Pembeli Online dan Demo
Endpoint `/api/simulate-online-purchase` menerima `{ product_id, quantity }`
dan mengurangi stok dengan aturan locking yang sama seperti checkout. Endpoint
ini hanya untuk Admin/Kasir yang sudah login dan dipakai saat demo untuk
menciptakan konflik stok di tengah proses checkout.

Endpoint `/api/demo/edge-case` juga hanya untuk Admin/Kasir. Halaman `/demo`
di frontend ikut dilindungi route guard.

## 10. Penanganan Error
| Kondisi | HTTP | Pesan |
|---|---|---|
| Belum login atau token tidak valid | 401 | `"Unauthenticated."` |
| Kredensial login salah | 401 | `"Email atau password salah"` |
| Terlalu banyak percobaan login | 429 | `"Terlalu banyak percobaan login. Coba lagi nanti."` |
| Input tidak valid | 422 | Detail kesalahan per field |
| Barang tidak ditemukan | 404 | `"Barang tidak ditemukan"` |
| Stok tidak cukup | 409 | `"Stok {nama barang} tidak cukup"` |
| Barang nonaktif | 409 | `"Barang {nama barang} tidak tersedia"` |
| Error server | 500 | Pesan umum, detail masuk log |

## 11. Struktur Backend (MVC + Service)
- `Controllers`: terima request, panggil service, kembalikan response.
  `AuthController` menangani login, logout, dan profil; `CheckoutController`
  tetap tipis dan tidak mengetahui detail autentikasi.
- `Services/AuthService`: verifikasi kredensial dan pembuatan/penghapusan token.
- `Services/CheckoutService`: seluruh logika transaksi dan locking. **Beku,
  tidak boleh diubah pada perubahan peran ini.**
- `Services/ProductService`: tambah, ubah, restock, nonaktifkan barang.
- `Services/TransactionService`: daftar dan detail riwayat.
- `Services/DemoService`: simulasi pembeli online dan demo edge case.
- `Models`: User, Product, Transaction, TransactionItem.
- `Requests`: LoginRequest, CheckoutRequest, StoreProductRequest,
  UpdateProductRequest, RestockProductRequest, SimulateOnlinePurchaseRequest.
- `Middleware`: `auth:sanctum` pada route admin.

## 12. Struktur Frontend
- `src/api/client.js`: membaca token, menambahkan header
  `Authorization: Bearer` hanya untuk request yang membutuhkan autentikasi
  (`options.auth !== false`), dan menangani 401 secara terpusat. Panggilan
  katalog publik memakai `auth: false` agar token tidak ikut dikirim.
- `src/api/auth.js`: `login`, `logout`, dan `me`.
- `src/composables/useAuth.js`: state user/token, login, logout, dan inisialisasi
  sesi dari penyimpanan lokal.
- `src/router/index.js`: route publik dan admin, guard `meta.requiresAuth`.
- `src/views/PublicCatalogView.vue`: katalog read-only untuk Pelanggan.
- `src/views/LoginView.vue`: form login Admin/Kasir.
- `src/views/CashierView.vue`: kasir, keranjang, dan checkout (admin).
- `src/views/ManageProductsView.vue`: kelola barang (admin).
- `src/views/HistoryView.vue`: riwayat transaksi (admin).
- `src/views/DemoView.vue`: demo edge case (admin).
- `src/App.vue`: header menyesuaikan status login (menu publik vs menu admin).

Rencana route:
| Path | View | Akses |
|---|---|---|
| `/` | PublicCatalogView | Publik |
| `/login` | LoginView | Publik; redirect ke `/kasir` jika sudah login |
| `/kasir` | CashierView | Admin/Kasir |
| `/products` | ManageProductsView | Admin/Kasir |
| `/transactions` | HistoryView | Admin/Kasir |
| `/demo` | DemoView | Admin/Kasir |

Catatan: route `/` yang saat ini dipakai kasir akan dipindahkan ke `/kasir`
pada T26, sehingga `/` bisa menjadi katalog publik.

## 13. Keputusan Desain dan Keamanan
1. **Token-based Sanctum**: token disimpan di `localStorage`, dikirim sebagai
   Bearer token, dan dicabut saat logout. Tidak memakai cookie/CSRF SPA.
2. **Satu peran**: tidak ada kolom `role`, tabel `roles`, atau policy role.
   Autentikasi adalah satu-satunya pembeda Admin/Kasir vs Pelanggan.
3. **Katalog publik memakai endpoint yang sama**: `GET /api/products` hanya
   mengembalikan barang aktif, sehingga tidak perlu endpoint publik terpisah.
4. **Tanpa `user_id` di transaksi**: `CheckoutService` tidak diubah, sehingga
   riwayat tidak mencatat siapa Admin/Kasir yang checkout. Ini keputusan sadar,
   bukan kelalaian.
5. **Frontend guard bukan keamanan**: semua endpoint admin tetap dilindungi
   middleware backend. Menyembunyikan menu di UI tidak cukup.
6. **Token dan password tidak boleh bocor**: password di-hash, field sensitif
   di-`$hidden`, token tidak dicatat di log, dan token tidak ditaruh di URL.
7. **Rate limit login**: endpoint login dibatasi untuk mengurangi brute force.
8. **Tanpa registrasi publik**: akun Admin/Kasir dibuat lewat seeder dan
   kredensial demo dapat diatur melalui `.env`. Default demo:
   `admin@koperasi.test` / `password`; wajib diganti di lingkungan nyata.
