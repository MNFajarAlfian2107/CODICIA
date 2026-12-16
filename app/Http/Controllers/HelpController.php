<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class HelpController
{
    public function reply(Request $request)
    {
        $data = $request->validate(['message' => 'required|string|max:300']);
        $text = Str::lower(trim($data['message']));
        $products = Product::query()->where('is_active', true);

        // Prioritaskan nama produk agar pertanyaan harga/stok produk tertentu tepat sasaran.
        $allProducts = (clone $products)->get(['name', 'category', 'price', 'stock', 'sizes']);
        foreach ($allProducts as $product) {
            if (Str::contains($text, Str::lower($product->name))) {
                $reply = $product->name . ' harganya Rp' . number_format($product->price, 0, ',', '.') . '. ';
                $reply .= $product->stock > 0
                    ? 'Stoknya masih ada ' . $product->stock . ' pcs. Ukuran yang tersedia: ' . str_replace(',', ', ', $product->sizes) . '.'
                    : 'Sayangnya stoknya sedang habis.';
                return response()->json(['reply' => $reply]);
            }
        }

        // Rekomendasi berdasarkan ulasan yang benar-benar ada.
        if (preg_match('/rekomendasi|rating|terbaik|bagus|favorit/', $text)) {
            $items = Product::where('is_active', true)->whereHas('reviews')
                ->withAvg('reviews', 'rating')->orderByDesc('reviews_avg_rating')->take(3)->get();
            if ($items->isEmpty()) {
                return response()->json(['reply' => 'Belum banyak ulasan yang masuk nih. Kamu lagi cari kaos, hoodie, celana, atau aksesoris?']);
            }
            $list = $items->map(fn ($p) => $p->name . ' (Rp' . number_format($p->price, 0, ',', '.') . ')')->implode(', ');
            return response()->json(['reply' => 'Ini beberapa yang punya ulasan bagus: ' . $list . '. Ada yang menarik buat kamu?']);
        }

        // Pencarian berdasarkan jenis/kategori dengan istilah yang biasa dipakai pelanggan.
        $categoryTerms = [
            'Hoodies' => ['hoodie', 'hoodies', 'sweater hoodie'],
            'T-Shirts' => ['kaos', 't-shirt', 'tshirt', 'tee', 'kaos oblong'],
            'Pants' => ['celana', 'pants', 'cargo', 'jogger'],
            'Sweaters' => ['sweater', 'crewneck'],
            'Accessories' => ['aksesoris', 'aksesoris', 'topi', 'tas', 'socks', 'kaos kaki', 'bag', 'cap'],
        ];
        $matchedCategory = null;
        foreach ($categoryTerms as $category => $terms) {
            foreach ($terms as $term) {
                if (preg_match('/\b' . preg_quote($term, '/') . '\b/u', $text)) {
                    $matchedCategory = $category;
                    break 2;
                }
            }
        }

        if ($matchedCategory) {
            $items = (clone $products)->where('category', $matchedCategory)->orderBy('name')->take(4)->get();
            if ($items->isEmpty()) {
                return response()->json(['reply' => 'Wah, untuk kategori itu belum ada barang yang tersedia. Mau coba kategori lain?']);
            }
            $list = $items->map(function ($p) {
                $stock = $p->stock > 0 ? 'tersedia' : 'stok habis';
                return $p->name . ' — Rp' . number_format($p->price, 0, ',', '.') . ' (' . $stock . ')';
            })->implode('; ');
            return response()->json(['reply' => 'Ada nih, coba cek: ' . $list . '. Kalau ada yang kamu suka, sebutin namanya ya.']);
        }

        if (preg_match('/ongkir|pengiriman|kirim|kurir/', $text)) {
            return response()->json(['reply' => 'Untuk ongkir, saat ini hitungannya Rp15.000 ya. Alamat lengkapnya bisa kamu isi nanti pas checkout.']);
        }

        if (preg_match('/bayar|pembayaran|transfer|qris|cod/', $text)) {
            return response()->json(['reply' => 'Pembayarannya bisa pilih Transfer, QRIS, atau COD saat checkout. Untuk sekarang prosesnya masih demo/manual ya.']);
        }

        if (preg_match('/harga|stok|ukuran|size/', $text)) {
            return response()->json(['reply' => 'Boleh, produk yang mana nih? Tulis nama produknya, nanti aku bantu cek harga, ukuran, dan stoknya.']);
        }

        if (preg_match('/^(hai|halo|hello|hi|pagi|siang|sore|malam)[!. ]*$/u', $text)) {
            return response()->json(['reply' => 'Hai! Lagi cari outfit apa hari ini?']);
        }

        if (preg_match('/cari|mau lihat|mau beli|butuh|nyari|produk/', $text)) {
            return response()->json(['reply' => 'Siap, kita cari bareng. Kamu lagi pengin lihat kaos, hoodie, celana, sweater, atau aksesoris?']);
        }

        if (preg_match('/terima kasih|makasih|thanks/', $text)) {
            return response()->json(['reply' => 'Sama-sama! Kalau masih ada yang mau ditanyain, kabarin aja ya.']);
        }

        return response()->json(['reply' => 'Hmm, biar aku nggak salah nangkep, kamu lagi mau cari produk, cek stok/ukuran, atau tanya soal pengiriman dan pembayaran?']);
    }
}