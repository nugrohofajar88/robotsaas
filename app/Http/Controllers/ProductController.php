<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Support\Tenancy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index()
    {
        return view('products.index', [
            'products' => Product::with('category')->orderBy('nama_produk')->get(),
        ]);
    }

    public function create()
    {
        return view('products.form', ['product' => new Product, 'categories' => $this->categories()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['image_path'] = $this->storeImage($request);

        Product::create($data);

        return redirect()->route('products.index')->with('status', 'Produk ditambahkan.');
    }

    public function edit(int $product)
    {
        return view('products.form', [
            'product' => Product::findOrFail($product),
            'categories' => $this->categories(),
        ]);
    }

    public function update(Request $request, int $product): RedirectResponse
    {
        $model = Product::findOrFail($product);
        $data = $this->validated($request);

        if ($path = $this->storeImage($request)) {
            $this->deleteImage($model->image_path);
            $data['image_path'] = $path;
        } elseif ($request->boolean('remove_image')) {
            $this->deleteImage($model->image_path);
            $data['image_path'] = null;
        }

        $model->update($data);

        return redirect()->route('products.index')->with('status', 'Produk diperbarui.');
    }

    public function destroy(int $product): RedirectResponse
    {
        $model = Product::findOrFail($product);
        $this->deleteImage($model->image_path);
        $model->delete();

        return back()->with('status', 'Produk dihapus.');
    }

    private function validated(Request $request): array
    {
        $request->validate([
            'image' => ['nullable', 'image', 'max:8192'], // maks 8MB
        ]);

        return $request->validate([
            'nama_produk' => ['required', 'string', 'max:255'],
            'harga' => ['required', 'integer', 'min:0'],
            'qty' => ['required', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'category_id' => [
                'nullable', 'integer',
                Rule::exists('categories', 'id')->where('tenant_id', app(Tenancy::class)->id()),
            ],
        ]);
    }

    /** Simpan foto produk ke public/uploads (ter-scope tenant), kembalikan path atau null. */
    private function storeImage(Request $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        $dir = 'products/'.(app(Tenancy::class)->id() ?: 'shared');

        return $request->file('image')->storePublicly($dir, 'public_uploads');
    }

    private function deleteImage(?string $path): void
    {
        if ($path) {
            Storage::disk('public_uploads')->delete($path);
        }
    }

    private function categories()
    {
        return Category::orderBy('name')->get();
    }
}
