<?php

namespace App\Support;

use App\Models\Product;
use App\Models\Tenant;

/**
 * Merangkai daftar produk tenant menjadi teks ringkas untuk konteks AI
 * (balasan chat & caption). Kosong → string kosong.
 */
class ProductCatalog
{
    public static function forTenant(Tenant $tenant, int $limit = 100): string
    {
        $products = $tenant->products()->with('category')
            ->orderBy('nama_produk')->limit($limit)->get();

        return $products->map(fn (Product $p) => self::line($p))->implode("\n");
    }

    public static function line(Product $p): string
    {
        $parts = '- '.$p->nama_produk;
        if ($p->category) {
            $parts .= " [{$p->category->name}]";
        }
        $parts .= ': Rp '.number_format($p->harga, 0, ',', '.').', stok '.$p->qty;
        if ($p->keterangan) {
            $parts .= ' — '.$p->keterangan;
        }

        return $parts;
    }
}
