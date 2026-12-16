<?php

namespace App\Support;

/** Daftar id wishlist dimuat sekali per request (menghindari N+1 query di kartu produk). */
class Wishlist
{
    public static function ids(): array
    {
        $request = request();

        if ($request->attributes->has('wishlist_ids')) {
            return $request->attributes->get('wishlist_ids');
        }

        $user = $request->user();
        $ids = $user
            ? $user->wishlist()->pluck('products.id')->map(fn ($i) => (int) $i)->all()
            : array_map('intval', (array) $request->session()->get('wishlist', []));

        $request->attributes->set('wishlist_ids', $ids);

        return $ids;
    }
}
