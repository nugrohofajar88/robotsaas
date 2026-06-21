<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Support\Tenancy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        Product::create($this->validated($request));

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
        Product::findOrFail($product)->update($this->validated($request));

        return redirect()->route('products.index')->with('status', 'Produk diperbarui.');
    }

    public function destroy(int $product): RedirectResponse
    {
        Product::findOrFail($product)->delete();

        return back()->with('status', 'Produk dihapus.');
    }

    private function validated(Request $request): array
    {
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

    private function categories()
    {
        return Category::orderBy('name')->get();
    }
}
