<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductService
{
    /**
     * Get list of all active products.
     *
     * @return Collection<int, Product>
     */
    public function getActiveProducts(): Collection
    {
        return Product::where('is_active', true)
            ->orderBy('id', 'asc')
            ->get();
    }

    /**
     * Create a new product.
     *
     * @param  array{name: string, price: int, stock: int, image_path?: string}  $data
     */
    public function createProduct(array $data): Product
    {
        return Product::create([
            'name' => $data['name'],
            'price' => (int) $data['price'],
            'stock' => (int) $data['stock'],
            'is_active' => true,
            'image_path' => $data['image_path'] ?? null,
        ]);
    }

    /**
     * Update product name or price.
     *
     * @param  array{name?: string, price?: int}  $data
     */
    public function updateProduct(int $id, array $data): ?Product
    {
        $product = Product::find($id);

        if (!$product) {
            return null;
        }

        $updateData = [];
        if (isset($data['name'])) {
            $updateData['name'] = $data['name'];
        }
        if (isset($data['price'])) {
            $updateData['price'] = (int) $data['price'];
        }

        if (!empty($updateData)) {
            $product->update($updateData);
        }

        return $product;
    }

    /**
     * Restock product by adding quantity to current stock with row locking (lockForUpdate).
     */
    public function restockProduct(int $id, int $quantity): ?Product
    {
        return DB::transaction(function () use ($id, $quantity) {
            $product = Product::where('id', $id)
                ->lockForUpdate()
                ->first();

            if (!$product) {
                return null;
            }

            // Menambah stok saat ini (bukan menimpa)
            $product->stock += $quantity;
            $product->save();

            return $product;
        });
    }

    /**
     * Replace a product image and delete the previous file.
     */
    public function updateProductImage(int $id, UploadedFile $image): ?Product
    {
        $product = Product::find($id);

        if (!$product) {
            return null;
        }

        $oldPath = $product->image_path;
        $newPath = $image->store('products', 'public');

        $product->image_path = $newPath;
        $product->save();

        if ($oldPath && $oldPath !== $newPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return $product;
    }

    /**
     * Deactivate a product (set is_active = false) so it no longer appears in sales list.
     */
    public function deactivateProduct(int $id): ?Product
    {
        $product = Product::find($id);

        if (!$product) {
            return null;
        }

        $product->is_active = false;
        $product->save();

        return $product;
    }
}
