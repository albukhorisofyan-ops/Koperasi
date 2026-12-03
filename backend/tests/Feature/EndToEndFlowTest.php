<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EndToEndFlowTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Pastikan tidak ada registrasi publik dan tidak ada kolom role di tabel users.
     */
    public function test_no_public_registration_and_no_role_column(): void
    {
        $this->assertFalse(Schema::hasColumn('users', 'role'));

        $response = $this->postJson('/api/register', [
            'name'     => 'Guest',
            'email'    => 'guest@koperasi.test',
            'password' => 'password123',
        ]);

        $response->assertStatus(404);
    }

    /**
     * Pastikan guest (Pelanggan) mendapat 401 di seluruh endpoint Admin/Kasir.
     */
    public function test_guest_receives_401_on_all_admin_endpoints(): void
    {
        $adminEndpoints = [
            ['GET', '/api/me'],
            ['POST', '/api/logout'],
            ['POST', '/api/products'],
            ['PUT', '/api/products/1'],
            ['POST', '/api/products/1/restock'],
            ['PATCH', '/api/products/1/deactivate'],
            ['POST', '/api/checkout'],
            ['GET', '/api/transactions'],
            ['GET', '/api/transactions/1'],
            ['GET', '/api/orders'],
            ['PATCH', '/api/orders/1/pickup'],
            ['PATCH', '/api/orders/1/cancel'],
            ['POST', '/api/simulate-online-purchase'],
            ['POST', '/api/demo/edge-case'],
        ];

        foreach ($adminEndpoints as [$method, $uri]) {
            $response = $this->json($method, $uri);
            $response->assertStatus(401, "Expected 401 for guest on {$method} {$uri}");
        }
    }

    /**
     * Alur end-to-end Pelanggan (tanpa login) dan Admin/Kasir (login -> kelola -> checkout -> riwayat -> logout).
     */
    public function test_end_to_end_customer_and_admin_flows(): void
    {
        $existingActive = Product::create([
            'name'      => 'Air Mineral E2E',
            'price'     => 4000,
            'stock'     => 10,
            'is_active' => true,
        ]);

        $inactiveProduct = Product::create([
            'name'      => 'Barang Nonaktif E2E',
            'price'     => 9000,
            'stock'     => 5,
            'is_active' => false,
        ]);

        // 1. Alur Pelanggan: melihat katalog publik tanpa login (hanya barang aktif)
        $catalogRes = $this->getJson('/api/products');
        $catalogRes->assertStatus(200)
            ->assertJsonFragment([
                'id'    => $existingActive->id,
                'name'  => 'Air Mineral E2E',
                'price' => 4000,
                'stock' => 10,
            ])
            ->assertJsonMissing([
                'id' => $inactiveProduct->id,
            ]);

        // 2. Pelanggan tidak bisa checkout atau melihat riwayat tanpa login
        $this->postJson('/api/checkout', [
            'items' => [['product_id' => $existingActive->id, 'quantity' => 1]],
        ])->assertStatus(401);

        $this->getJson('/api/transactions')->assertStatus(401);

        // 3. Admin/Kasir login
        $admin = User::create([
            'name'     => 'Admin Kasir E2E',
            'email'    => 'admin-e2e-' . uniqid() . '@koperasi.test',
            'password' => Hash::make('rahasia123'),
        ]);

        $this->postJson('/api/login', [
            'email'    => $admin->email,
            'password' => 'salah',
        ])->assertStatus(401)
          ->assertJson(['message' => 'Email atau password salah']);

        $loginRes = $this->postJson('/api/login', [
            'email'    => $admin->email,
            'password' => 'rahasia123',
        ]);
        $loginRes->assertStatus(200);

        $token = $loginRes->json('data.token');
        $this->assertNotEmpty($token);
        $this->assertNull($loginRes->json('data.user.password'));

        // 4. Cek profil admin (/api/me)
        $this->withToken($token)
            ->getJson('/api/me')
            ->assertStatus(200)
            ->assertJsonPath('data.email', $admin->email);

        // 5. Kelola barang: tambah barang baru, ubah harga, dan restock
        $createRes = $this->withToken($token)->postJson('/api/products', [
            'name'  => 'Buku Tulis E2E',
            'price' => 5000,
            'stock' => 5,
        ]);
        $createRes->assertStatus(201);
        $newProductId = $createRes->json('data.id');

        $this->withToken($token)
            ->putJson("/api/products/{$newProductId}", [
                'name'  => 'Buku Tulis E2E Revisi',
                'price' => 6000,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.price', 6000);

        $this->withToken($token)
            ->postJson("/api/products/{$newProductId}/restock", [
                'quantity' => 5,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.stock', 10);

        // 6. Kasir melakukan checkout multi-item (harga klien diabaikan)
        $checkoutRes = $this->withToken($token)->postJson('/api/checkout', [
            'items' => [
                ['product_id' => $existingActive->id, 'quantity' => 2, 'price' => 1],
                ['product_id' => $newProductId, 'quantity' => 3, 'price' => 1],
            ],
            'total' => 5,
        ]);
        $checkoutRes->assertStatus(201);
        $expectedTotal = (4000 * 2) + (6000 * 3); // 8000 + 18000 = 26000
        $this->assertEquals($expectedTotal, $checkoutRes->json('transaction.total'));

        $transactionId = $checkoutRes->json('transaction.id');

        // 7. Riwayat transaksi & detail transaksi sesuai
        $this->withToken($token)
            ->getJson('/api/transactions')
            ->assertStatus(200)
            ->assertJsonFragment([
                'id'    => $transactionId,
                'total' => $expectedTotal,
            ]);

        $this->withToken($token)
            ->getJson("/api/transactions/{$transactionId}")
            ->assertStatus(200)
            ->assertJsonPath('id', $transactionId)
            ->assertJsonCount(2, 'items');

        // 8. Katalog publik mencerminkan stok terbaru setelah checkout (tanpa login)
        $this->getJson('/api/products')
            ->assertStatus(200)
            ->assertJsonFragment(['id' => $existingActive->id, 'stock' => 8])
            ->assertJsonFragment(['id' => $newProductId, 'stock' => 7]);

        // 9. Nonaktifkan barang baru: hilang dari katalog publik, riwayat transaksi tetap utuh
        $this->withToken($token)
            ->patchJson("/api/products/{$newProductId}/deactivate")
            ->assertStatus(200)
            ->assertJsonPath('data.is_active', false);

        $this->getJson('/api/products')
            ->assertStatus(200)
            ->assertJsonMissing(['id' => $newProductId]);

        $this->withToken($token)
            ->getJson("/api/transactions/{$transactionId}")
            ->assertStatus(200)
            ->assertJsonFragment(['product_id' => $newProductId]);

        // 10. Logout mencabut token dan request berikutnya ditolak (401)
        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertStatus(200);

        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/me')->assertStatus(401);
        $this->withToken($token)->postJson('/api/checkout', [
            'items' => [['product_id' => $existingActive->id, 'quantity' => 1]],
        ])->assertStatus(401);
    }
}
