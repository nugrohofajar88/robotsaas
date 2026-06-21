<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Support\Tenancy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class CategoryController extends Controller
{
    public function index()
    {
        return view('categories.index', [
            'categories' => Category::withCount('products')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, Tenancy $tenancy): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', $this->uniqueRule($tenancy)],
        ]);

        Category::create(['name' => $request->string('name')]);

        return back()->with('status', 'Kategori ditambahkan.');
    }

    public function update(Request $request, int $category, Tenancy $tenancy): RedirectResponse
    {
        $model = Category::findOrFail($category);

        $request->validate([
            'name' => ['required', 'string', 'max:255', $this->uniqueRule($tenancy, $model->id)],
        ]);

        $model->update(['name' => $request->string('name')]);

        return back()->with('status', 'Kategori diperbarui.');
    }

    public function destroy(int $category): RedirectResponse
    {
        Category::findOrFail($category)->delete();

        return back()->with('status', 'Kategori dihapus.');
    }

    /** Unik per tenant (validasi unique builder melewati global scope, jadi scope manual). */
    private function uniqueRule(Tenancy $tenancy, ?int $ignore = null): Unique
    {
        $rule = Rule::unique('categories', 'name')->where('tenant_id', $tenancy->id());

        return $ignore ? $rule->ignore($ignore) : $rule;
    }
}
