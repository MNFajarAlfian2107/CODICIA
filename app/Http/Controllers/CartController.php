<?php

namespace App\Http\Controllers;

use App\Models\{Product, Order};
use App\Services\RajaOngkirService;
use App\Services\ShippingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CartController
{
    private function rows(Request $r)
    {
        $cart = $r->session()->get('cart', []);
        $ps = Product::whereIn('id', array_column($cart, 'id'))->where('is_active', true)->get()->keyBy('id');
        $rows = [];
        foreach ($cart as $key => $v) {
            if ($p = $ps->get($v['id'])) {
                $rows[] = ['key' => $key, 'product' => $p, 'size' => $v['size'], 'qty' => $v['qty'], 'total' => $p->price * $v['qty']];
            }
        }
        return collect($rows);
    }

    /** Berat total keranjang (gram). Minimal 1 gram. */
    private function weightOf(array $cart): int
    {
        $ps = Product::whereIn('id', array_column($cart, 'id'))->get()->keyBy('id');
        $grams = 0;

        foreach ($cart as $v) {
            $p = $ps->get($v['id']);
            $grams += (int) ($p?->weight ?? 300) * (int) $v['qty'];
        }

        return max(1, $grams);
    }

    private function fail($message)
    {
        throw ValidationException::withMessages(['cart' => $message]);
    }

    public function index(Request $r)
    {
        $rows = $this->rows($r);
        return view('cart', compact('rows'));
    }

    public function add(Request $r, Product $product)
    {
        abort_unless($product->is_active, 404);
        $d = $r->validate(['size' => 'required|string|max:20', 'qty' => 'required|integer|min:1|max:99']);
        if (!in_array($d['size'], $product->sizeOptions(), true)) {
            $this->fail('Ukuran tidak tersedia.');
        }
        $cart = $r->session()->get('cart', []);
        $key = $product->id . '-' . md5($d['size']);
        $total = collect($cart)->where('id', $product->id)->sum('qty') + $d['qty'];
        if ($total > $product->stock) {
            $this->fail('Stok tidak mencukupi.');
        }
        $cart[$key] = ['id' => $product->id, 'size' => $d['size'], 'qty' => ($cart[$key]['qty'] ?? 0) + $d['qty']];
        $r->session()->put('cart', $cart);
        $message = 'Produk berhasil ditambahkan ke keranjang.';
        if ($r->expectsJson()) {
            return response()->json(['message' => $message, 'count' => array_sum(array_column($cart, 'qty'))]);
        }

        return redirect()->route('products.show', $product)->with('success', $message);
    }

    public function update(Request $r, string $key)
    {
        $d = $r->validate(['qty' => 'required|integer|min:1|max:99']);
        $cart = $r->session()->get('cart', []);
        abort_unless(isset($cart[$key]), 404);
        $p = Product::findOrFail($cart[$key]['id']);
        $other = collect($cart)->except($key)->where('id', $p->id)->sum('qty');
        if ($other + $d['qty'] > $p->stock) {
            $this->fail('Stok tidak mencukupi.');
        }
        $cart[$key]['qty'] = $d['qty'];
        $r->session()->put('cart', $cart);
        return back()->with('success', 'Keranjang diperbarui.');
    }

    public function remove(Request $r, string $key)
    {
        $cart = $r->session()->get('cart', []);
        unset($cart[$key]);
        $r->session()->put('cart', $cart);
        return back();
    }

    public function checkout(Request $r)
    {
        $rows = $this->rows($r);

        if ($rows->isEmpty()) {
            return redirect()->route('cart');
        }

        $configured = RajaOngkirService::configured();
        $weight = $this->weightOf($r->session()->get('cart', []));

        return view('checkout', compact('rows', 'configured', 'weight'));
    }

    /** Saran tujuan (kecamatan/kota) dari RajaOngkir untuk checkout. */
    public function destinations(Request $r)
    {
        $q = trim((string) $r->query('q', ''));

        if (mb_strlen($q) < 3 || !RajaOngkirService::configured()) {
            return response()->json([]);
        }

        $items = RajaOngkirService::checkoutDestinations(mb_substr($q, 0, 100));

        return response()->json($items);
    }

    /** Pilihan kurir dan ongkir untuk tujuan tertentu (dihitung dari berat keranjang). */
    public function options(Request $r)
    {
        $d = $r->validate(['destination_id' => 'nullable|integer|min:1']);
        $cart = $r->session()->get('cart', []);

        if (!$cart) {
            return response()->json(['source' => 'flat', 'options' => [], 'weight' => 0, 'configured' => RajaOngkirService::configured()]);
        }

        $weight = $this->weightOf($cart);
        $result = ShippingService::options($d['destination_id'] ?? null, $weight);

        return response()->json($result + ['weight' => $weight, 'configured' => RajaOngkirService::configured()]);
    }

    public function order(Request $r)
    {
        $d = $r->validate([
            'customer_name' => 'required|string|max:120',
            'phone' => 'required|regex:/^[0-9+]{8,16}$/',
            'address' => 'required|string|max:1000',
            'city' => 'required|string|max:100',
            'postal_code' => 'required|digits:5',
            'destination_id' => [RajaOngkirService::configured() ? 'required' : 'nullable', 'integer', 'min:1'],
            'destination_label' => 'nullable|string|max:150',
            'courier' => ['required', 'string', Rule::in(array_keys(ShippingService::couriers()))],
        ]);

        $cart = $r->session()->get('cart', []);

        if (!$cart) {
            $this->fail('Keranjang kosong.');
        }

        // Ongkir dihitung ulang di server; angka dari browser tidak dipercaya.
        $weight = $this->weightOf($cart);
        $courierKey = $d['courier'];
        unset($d['courier']);

        $option = collect(ShippingService::options($d['destination_id'] ?? null, $weight)['options'])
            ->firstWhere('key', $courierKey);

        if (!$option) {
            $this->fail('Kurir tersebut tidak tersedia untuk tujuan ini. Pilih kurir lain.');
        }

        $order = DB::transaction(function () use ($r, $d, $cart, $option, $weight, $courierKey) {

            $ps = Product::whereIn('id', array_column($cart, 'id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $subtotal = 0;
            $items = [];
            $counts = [];

            foreach ($cart as $v) {
                $p = $ps->get($v['id']);

                if (!$p || !$p->is_active || !in_array($v['size'], $p->sizeOptions(), true)) {
                    $this->fail('Produk tidak tersedia.');
                }

                $counts[$p->id] = ($counts[$p->id] ?? 0) + $v['qty'];

                if ($counts[$p->id] > $p->stock) {
                    $this->fail('Stok produk tidak mencukupi.');
                }

                $subtotal += $p->price * $v['qty'];

                $items[] = [
                    'product_id' => $p->id,
                    'product_name' => $p->name,
                    'size' => $v['size'],
                    'qty' => $v['qty'],
                    'price' => $p->price,
                ];
            }

            $shipping = (int) $option['cost'];

            $order = Order::create(array_merge($d, [
                'user_id' => $r->user()->id,
                'courier' => $option['name'],
                'courier_code' => $courierKey,
                'courier_service' => $option['service'] ?: null,
                'eta' => $option['eta'] ?? null,
                'shipping_source' => $option['source'],
                'weight' => $weight,
                'payment_method' => 'Midtrans',
                'email' => $r->user()->email,
                'order_code' => 'CD-' . strtoupper(Str::random(12)),
                'subtotal' => $subtotal,
                'shipping_cost' => $shipping,
                'discount' => 0,
                'voucher_code' => null,
                'total' => $subtotal + $shipping,
            ]));

            $order->items()->createMany($items);

            foreach ($counts as $id => $qty) {
                $ps[$id]->decrement('stock', $qty);
            }

            ShippingService::event(
                $order,
                'created',
                'Pesanan dibuat',
                'Menunggu pembayaran.',
                ShippingService::originCity()
            );

            return $order;
        });

        $r->session()->forget('cart');

        return redirect()->route('orders.show', ['order' => $order, 'pay' => 1])
            ->with('success', 'Pesanan berhasil dibuat.');
    }
}
