<?php
namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class StoreController
{
    
    public function home()
    {
        // Daftar produk rekomendasi sesuai urutan
        $recommendedSlugs = [
            'utility-09-pants',
            'after-midnight-tee',
            'chain-tag',
            'echo-grid-tee',
        ];

        // Ambil produk rekomendasi
        $products = Product::where('is_active', true)
            ->whereIn('slug', $recommendedSlugs)
            ->get()
            ->sortBy(fn ($p) => array_search($p->slug, $recommendedSlugs))
            ->values();

        // Tambahkan produk lain jika rekomendasi kurang dari 4
        if ($products->count() < 4) {
            $extra = Product::where('is_active', true)
                ->whereNotIn('id', $products->pluck('id'))
                ->orderByDesc('id')
                ->take(4 - $products->count())
                ->get();

            $products = $products->concat($extra);
        }

        return view('home', [
            'products' => $products
        ]);
    }

    public function shop(Request $r)
    {
        $q = Product::where('is_active', true);
        $search = trim((string) $r->query('q', ''));
        $category = $r->query('category');
        $sort = $r->query('sort');

        if ($search !== '') {
            $q->where(fn ($x) => $x->where('name', 'like', '%' . $search . '%')
                ->orWhere('description', 'like', '%' . $search . '%'));
        }

        $hasCategory = array_key_exists((string) $category, Product::CATEGORIES);
        if ($hasCategory) {
            $q->where('category', $category);
        }

        if ($sort === 'price_asc') {
            if ($hasCategory) {
                $q->orderByRaw('CASE WHEN old_price IS NOT NULL AND old_price > price THEN 0 ELSE 1 END');
            }
            $q->orderBy('price');
        } elseif ($sort === 'price_desc') {
            if ($hasCategory) {
                $q->orderByRaw('CASE WHEN old_price IS NOT NULL AND old_price > price THEN 0 ELSE 1 END');
            }
            $q->orderByDesc('price');
        } elseif ($sort === 'new') {
            // Koleksi terbaru: MONO CODE TEE tampil pertama (no 1), lalu diikuti produk terbaik/unggulan
            $order = ['mono-code-tee', 'void-signal-tee', 'utility-09-pants', 'noir-cargo', 'after-midnight-tee', 'vector-division-tee', 'echo-grid-tee', 'signal-flare-tee', 'signal-sweater', 'grid-bag', 'codicia-core-tee', 'codicia-cap', 'static-wash-tee', 'chain-tag', 'code-socks'];
            $case = 'CASE slug';
            foreach ($order as $i => $slug) {
                $case .= " WHEN '" . $slug . "' THEN " . $i;
            }
            $case .= ' ELSE ' . count($order) . ' END';
            $q->orderByRaw($case)->orderByDesc('id');
        } else {
            if ($hasCategory) {
                // Setiap kategori mendahulukan produk yang memiliki diskon di card awal
                $q->orderByRaw('CASE WHEN old_price IS NOT NULL AND old_price > price THEN 0 ELSE 1 END')
                ->orderByRaw('CASE WHEN old_price IS NOT NULL AND old_price > price THEN (old_price - price) ELSE 0 END DESC')
                ->orderBy('id');
            } else {
                $q->orderBy('id');
            }
        }

        return view('shop', ['products' => $q->paginate(12)->withQueryString()]);
    }

    public function show(Product $product)
    {
        abort_unless($product->is_active, 404);

        return view('product', [
            'product' => $product,
            'reviews' => $product->reviews()->with('user')->latest()->get(),
            'related' => Product::where('is_active', true)
                ->where('category', $product->category)
                ->where('id', '!=', $product->id)
                ->take(4)
                ->get(),
        ]);
    }
}