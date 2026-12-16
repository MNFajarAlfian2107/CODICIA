<?php
namespace App\Http\Controllers;
use App\Models\{Product,Order,Review};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class AccountController {
public function orders(Request $r)
{
    return view('orders', [
        'orders' => $r->user()
            ->orders()
            ->latest()
            ->paginate(10)
    ]);
}

public function show(Request $r, Order $order, \App\Services\MidtransService $midtrans)
{
    abort_unless($order->user_id === $r->user()->id, 403);

    // Riwayat paket diperbarui otomatis (sekali per 5 menit per pesanan).
    $order = \App\Services\ShipmentSync::touch($order);

    // Setelah kembali dari halaman Midtrans (redirect e-wallet/3DS), sinkronkan status.
    if ($r->has('order_id') || $r->has('transaction_status')) {
        try {
            $order = $midtrans->sync($order);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    return view('order', [
        'order' => $order->load(['items', 'events']),
        'midtrans' => $midtrans,
        'autoPay' => $r->boolean('pay') && $order->canPay(),
        'progress' => \App\Services\ShipmentProgress::summary($order),
    ]);
}
public function wishlist(Request $r)
{
    if ($r->user()) {
        $products = $r->user()
            ->wishlist()
            ->where('is_active', true)
            ->get();
    } else {
        $ids = $r->session()->get('wishlist', []);

        $products = Product::whereIn('id', $ids)
            ->where('is_active', true)
            ->get();
    }

    return view('wishlist', compact('products'));
}

public function toggle(Request $r, Product $product)
{
    abort_unless($product->is_active, 404);

    if ($r->user()) {
        $attached = $r->user()->wishlist()->toggle($product->id);
        $added = !empty($attached['attached']);
        $count = $r->user()->wishlist()->count();
    } else {
        $ids = array_map('intval', (array) $r->session()->get('wishlist', []));
        $added = !in_array((int) $product->id, $ids, true);

        if ($added) {
            $ids[] = (int) $product->id;
        } else {
            $ids = array_values(array_diff($ids, [(int) $product->id]));
        }

        $r->session()->put('wishlist', $ids);
        $count = count($ids);
    }

    if ($r->expectsJson()) {
        return response()->json([
            'success' => true,
            'added' => $added,
            'count' => $count,
            'message' => $added
                ? 'Produk berhasil ditambahkan ke wishlist.'
                : 'Produk dihapus dari wishlist.',
        ]);
    }

    return back()->with('success', $added
        ? 'Produk berhasil ditambahkan ke wishlist.'
        : 'Produk dihapus dari wishlist.');
}



public function review(Request $r, Product $product)
{
    abort_unless($product->is_active, 404);

    // Validasi rating dan komentar
    $data = $r->validate([
        'rating' => 'required|integer|min:1|max:5',
        'comment' => 'required|string|max:1000',
    ]);

    // Simpan atau perbarui ulasan pengguna
    Review::updateOrCreate(
        [
            'product_id' => $product->id,
            'user_id' => $r->user()->id,
        ],
        $data
    );

    return back()
        ->with('success', 'Ulasan berhasil disimpan.')
        ->withFragment('ulasan');
}

 public function profile(){return view('account');}
 public function update(Request $r){$d=$r->validate(['name'=>'required|string|max:100','phone'=>['nullable','regex:/^[0-9+]{8,16}$/',Rule::unique('users')->ignore($r->user()->id)]]);$r->user()->update($d);return back()->with('success','Profil diperbarui.');}
}
