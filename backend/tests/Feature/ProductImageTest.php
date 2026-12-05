<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductImageTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->user = User::create([
            'name'     => 'Admin Image Test',
            'email'    => 'admin-image-' . uniqid() . '@koperasi.test',
            'password' => Hash::make('password'),
        ]);
    }

    public function test_guest_cannot_upload_product_image(): void
    {
        $product = $this->createProduct();

        $response = $this->post(
            "/api/products/{$product->id}/image",
            ['image' => $this->fakeImage('foto.jpg')],
            ['Accept' => 'application/json'],
        );

        $response->assertStatus(401);
        $this->assertNull($product->fresh()->image_path);
    }

    public function test_create_product_accepts_optional_image(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->post(
            '/api/products',
            [
                'name' => 'Barang Bergambar',
                'price' => 9000,
                'stock' => 7,
                'image' => $this->fakeImage('barang.jpg'),
            ],
            ['Accept' => 'application/json'],
        );

        $response->assertStatus(201)
            ->assertJsonPath('message', 'Barang berhasil ditambahkan');

        $product = Product::findOrFail($response->json('data.id'));

        $this->assertNotNull($product->image_path);
        $this->assertSame('/storage/' . $product->image_path, $response->json('data.image_url'));
        Storage::disk('public')->assertExists($product->image_path);
    }

    public function test_authenticated_user_can_upload_product_image(): void
    {
        Sanctum::actingAs($this->user);

        $product = $this->createProduct();

        $response = $this->post(
            "/api/products/{$product->id}/image",
            ['image' => $this->fakeImage('foto.jpg')],
            ['Accept' => 'application/json'],
        );

        $response->assertStatus(200)
            ->assertJsonPath('message', 'Gambar barang berhasil diperbarui');

        $product->refresh();

        $this->assertNotNull($product->image_path);
        $this->assertSame('/storage/' . $product->image_path, $response->json('data.image_url'));
        Storage::disk('public')->assertExists($product->image_path);
    }

    public function test_product_image_rejects_wrong_file_type(): void
    {
        Sanctum::actingAs($this->user);

        $product = $this->createProduct();

        $response = $this->post(
            "/api/products/{$product->id}/image",
            ['image' => UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf')],
            ['Accept' => 'application/json'],
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['image']);

        $this->assertNull($product->fresh()->image_path);
    }

    public function test_product_image_rejects_file_larger_than_two_megabytes(): void
    {
        Sanctum::actingAs($this->user);

        $product = $this->createProduct();

        $response = $this->post(
            "/api/products/{$product->id}/image",
            ['image' => UploadedFile::fake()->create('besar.jpg', 2049, 'image/jpeg')],
            ['Accept' => 'application/json'],
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['image']);

        $this->assertNull($product->fresh()->image_path);
    }

    public function test_replacing_image_deletes_the_old_file(): void
    {
        Sanctum::actingAs($this->user);

        $oldPath = 'products/gambar-lama.jpg';
        Storage::disk('public')->put($oldPath, 'old-image');

        $product = $this->createProduct(['image_path' => $oldPath]);

        $response = $this->post(
            "/api/products/{$product->id}/image",
            ['image' => $this->fakeImage('gambar-baru.jpg')],
            ['Accept' => 'application/json'],
        );

        $response->assertStatus(200);

        $product->refresh();

        $this->assertNotSame($oldPath, $product->image_path);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($product->image_path);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createProduct(array $attributes = []): Product
    {
        return Product::create(array_merge([
            'name' => 'Barang Uji Gambar',
            'price' => 5000,
            'stock' => 10,
            'is_active' => true,
        ], $attributes));
    }

    private function fakeImage(string $name): UploadedFile
    {
        return UploadedFile::fake()->create($name, 10, 'image/jpeg');
    }
}
