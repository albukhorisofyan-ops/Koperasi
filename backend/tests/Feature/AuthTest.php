<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use DatabaseTransactions;

    // -------------------------------------------------------------------------
    // Helper: buat user admin uji yang dihapus setelah setiap tes (DatabaseTransactions)
    // -------------------------------------------------------------------------

    private function createAdminUser(string $email = 'admin-test@koperasi.test', string $password = 'secret123'): User
    {
        return User::create([
            'name'     => 'Admin Uji',
            'email'    => $email,
            'password' => Hash::make($password),
        ]);
    }

    // =========================================================================
    // 1. Login sukses
    // =========================================================================

    public function test_login_success_returns_token(): void
    {
        $user = $this->createAdminUser();

        $response = $this->postJson('/api/login', [
            'email'    => $user->email,
            'password' => 'secret123',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['message' => 'Login berhasil']);

        // Token harus ada dan berupa string
        $this->assertNotEmpty($response->json('data.token'));
        $this->assertIsString($response->json('data.token'));
        $this->assertEquals('Bearer', $response->json('data.token_type'));

        // Data user harus ada
        $this->assertEquals($user->email, $response->json('data.user.email'));
    }

    // =========================================================================
    // 2. Login gagal: password salah
    // =========================================================================

    public function test_login_fails_with_wrong_password(): void
    {
        $user = $this->createAdminUser();

        $response = $this->postJson('/api/login', [
            'email'    => $user->email,
            'password' => 'password-salah',
        ]);

        $response->assertStatus(401);
        $response->assertJson(['message' => 'Email atau password salah']);

        // Pastikan tidak ada token dalam response
        $this->assertNull($response->json('data'));
    }

    // =========================================================================
    // 3. Login gagal: email tidak terdaftar
    // =========================================================================

    public function test_login_fails_with_nonexistent_email(): void
    {
        $response = $this->postJson('/api/login', [
            'email'    => 'tidak-ada@koperasi.test',
            'password' => 'password123',
        ]);

        $response->assertStatus(401);
        $response->assertJson(['message' => 'Email atau password salah']);
    }

    // =========================================================================
    // 4. Login gagal: validasi input (email kosong, password kosong)
    // =========================================================================

    public function test_login_validates_input(): void
    {
        // Payload kosong
        $response = $this->postJson('/api/login', []);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email', 'password']);

        // Email bukan format email
        $response = $this->postJson('/api/login', [
            'email'    => 'bukan-email',
            'password' => 'password123',
        ]);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }

    // =========================================================================
    // 5. Logout: token tercabut sehingga request berikutnya 401
    // =========================================================================

    public function test_logout_revokes_token(): void
    {
        $user = $this->createAdminUser();

        // 1. Login untuk mendapat token
        $loginResponse = $this->postJson('/api/login', [
            'email'    => $user->email,
            'password' => 'secret123',
        ]);
        $loginResponse->assertStatus(200);
        $token = $loginResponse->json('data.token');

        // 2. Logout dengan token tersebut
        $logoutResponse = $this->withToken($token)->postJson('/api/logout');
        $logoutResponse->assertStatus(200);
        $logoutResponse->assertJson(['message' => 'Logout berhasil']);

        // Pastikan token benar-benar terhapus dari database
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
        ]);

        // Reset cache guard in-memory pada proses PHPUnit agar request berikutnya
        // benar-benar memvalidasi ulang Bearer token dari database seperti HTTP nyata.
        $this->app['auth']->forgetGuards();

        // 3. Setelah logout, GET /api/me harus mengembalikan 401 (token sudah dicabut)
        $meResponse = $this->withToken($token)->getJson('/api/me');
        $meResponse->assertStatus(401);
    }

    // =========================================================================
    // 6. Guest mendapat 401 di endpoint admin (GET /api/me)
    // =========================================================================

    public function test_guest_gets_401_on_admin_endpoint_me(): void
    {
        $response = $this->getJson('/api/me');
        $response->assertStatus(401);
    }

    // =========================================================================
    // 7. Guest mendapat 401 di endpoint admin (POST /api/checkout)
    // =========================================================================

    public function test_guest_gets_401_on_checkout(): void
    {
        $response = $this->postJson('/api/checkout', [
            'items' => [['product_id' => 1, 'quantity' => 1]],
        ]);
        $response->assertStatus(401);
    }

    // =========================================================================
    // 8. Guest mendapat 401 di endpoint admin (GET /api/transactions)
    // =========================================================================

    public function test_guest_gets_401_on_transactions(): void
    {
        $response = $this->getJson('/api/transactions');
        $response->assertStatus(401);
    }

    // =========================================================================
    // 9. Guest mendapat 401 di endpoint admin (POST /api/products - kelola barang)
    // =========================================================================

    public function test_guest_gets_401_on_create_product(): void
    {
        $response = $this->postJson('/api/products', [
            'name'  => 'Barang Baru',
            'price' => 5000,
            'stock' => 10,
        ]);
        $response->assertStatus(401);
    }

    // =========================================================================
    // 10. Katalog publik (GET /api/products) tetap bisa diakses guest (200)
    // =========================================================================

    public function test_public_catalog_is_accessible_without_auth(): void
    {
        // Tanpa token sama sekali
        $response = $this->getJson('/api/products');
        $response->assertStatus(200);
    }

    // =========================================================================
    // 11. Password tidak terekspos di response login
    // =========================================================================

    public function test_password_is_not_exposed_in_login_response(): void
    {
        $user = $this->createAdminUser();

        $response = $this->postJson('/api/login', [
            'email'    => $user->email,
            'password' => 'secret123',
        ]);

        $response->assertStatus(200);

        // Field 'password' tidak boleh muncul di dalam data user manapun
        $responseBody = $response->json();
        $encoded      = json_encode($responseBody);
        $this->assertStringNotContainsString('secret123', $encoded, 'Password plaintext tidak boleh muncul di response');
        $this->assertNull($response->json('data.user.password'), 'Field password tidak boleh terekspos di data user');
    }

    // =========================================================================
    // 12. Token tidak terekspos di GET /api/me
    // =========================================================================

    public function test_token_is_not_exposed_in_me_endpoint(): void
    {
        $user = $this->createAdminUser();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/me');

        $response->assertStatus(200);
        // GET /api/me hanya mengembalikan data user, bukan token
        $this->assertNull($response->json('data.token'), 'Token tidak boleh terekspos di /api/me');
        $this->assertNull($response->json('data.password'), 'Password tidak boleh terekspos di /api/me');
    }

    // =========================================================================
    // 13. Admin yang terotentikasi bisa mengakses GET /api/me
    // =========================================================================

    public function test_authenticated_admin_can_access_me(): void
    {
        $user = $this->createAdminUser();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/me');

        $response->assertStatus(200);
        $this->assertEquals($user->email, $response->json('data.email'));
        $this->assertEquals($user->name, $response->json('data.name'));
    }
}
