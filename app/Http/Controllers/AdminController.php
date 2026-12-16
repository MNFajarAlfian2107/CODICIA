<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\ImageOptimizer;
use App\Services\OrderService;
use App\Services\RajaOngkirService;
use App\Services\ShippingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController
{
    public function index()
    {
        return view('admin.index', [
            'productCount' => Product::count(),
            'orderCount' => Order::count(),
            'customerCount' => User::where('role', 'customer')->count(),
            'revenue' => Order::where('payment_status', 'Paid')->sum('total'),
            'orders' => Order::latest()->take(5)->get(),
        ]);
    }

    public function products()
    {
        return view('admin.products', ['products' => Product::latest()->paginate(15)]);
    }

    public function create()
    {
        return view('admin.form', ['product' => new Product]);
    }

    public function edit(Product $product)
    {
        return view('admin.form', compact('product'));
    }

    public function store(Request $r)
    {
        return $this->save($r, new Product);
    }

    public function update(Request $r, Product $product)
    {
        return $this->save($r, $product);
    }

    private function save(Request $r, Product $p)
    {
        $d = $r->validate([
            'name' => 'required|string|max:150',
            'category' => ['required', Rule::in(array_keys(Product::CATEGORIES))],
            'price' => 'required|integer|min:1|max:100000000',
            'old_price' => 'nullable|integer|gte:price|max:100000000',
            'sizes' => 'required|string|max:100',
            'stock' => 'required|integer|min:0|max:100000',
            'weight' => 'required|integer|min:1|max:50000',
            'badge' => 'nullable|string|max:40',
            'description' => 'nullable|string|max:3000',
            'image' => [$p->exists ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'image.required' => 'Foto produk wajib diunggah.',
            'image.image' => 'File yang diunggah harus berupa gambar.',
            'image.mimes' => 'Format foto harus JPG, PNG, atau WebP.',
            'image.max' => 'Ukuran foto maksimal 3 MB.',
        ]);

        unset($d['image']);

        if (!$p->exists) {
            $d['slug'] = Str::slug($d['name']) . '-' . Str::lower(Str::random(6));
        }

        $oldImage = $p->image;

        if ($r->hasFile('image')) {
            $path = $r->file('image')->store('products', 'public');

            if (!$path) {
                throw ValidationException::withMessages(['image' => 'Gagal menyimpan foto.']);
            }

            $d['image'] = 'storage/' . $path;
            ImageOptimizer::variants(Storage::disk('public')->path($path));
        }

        $d['is_active'] = $r->boolean('is_active');
        $p->fill($d)->save();

        // Foto lama dihapus setelah foto baru tersimpan, agar file tidak menumpuk di server.
        if ($r->hasFile('image') && $oldImage && $oldImage !== $p->image) {
            $this->deleteStoredImage($oldImage);
        }

        return redirect()->route('admin.products')->with('success', 'Produk disimpan.');
    }

    /** Hapus foto produk. Produk kembali memakai gambar bawaan. */
    public function destroyImage(Product $product)
    {
        $old = $product->image;

        $product->update(['image' => '']);
        $this->deleteStoredImage($old);

        return back()->with('success', 'Foto produk dihapus.');
    }

    /** Hapus file foto upload beserta varian WebP-nya. Gambar bawaan dan URL luar tidak disentuh. */
    private function deleteStoredImage(?string $image): void
    {
        $rel = (string) $image;

        if (str_starts_with($rel, 'storage/')) {
            $rel = substr($rel, strlen('storage/'));
        }

        if (!str_starts_with($rel, 'products/') || str_contains($rel, '..')) {
            return;
        }

        $disk = Storage::disk('public');
        $disk->delete($rel);

        $base = preg_replace('/\.[A-Za-z0-9]+$/', '', $disk->path($rel));

        foreach (glob($base . '-*.webp') ?: [] as $variant) {
            @unlink($variant);
        }
    }

    public function orders()
    {
        return view('admin.orders', ['orders' => Order::with('items')->latest()->paginate(10)]);
    }

    public function orderUpdate(Request $r, Order $order)
    {
        $d = $r->validate([
            'status' => 'required|in:Pending,Paid,Packed,Shipped,Completed,Cancelled',
            'tracking_number' => 'nullable|string|max:40|regex:/^[A-Za-z0-9]+$/',
        ]);

        DB::transaction(function () use ($d, $order) {
            $o = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            $next = [
                'Pending' => ['Pending', 'Cancelled'],
                'Paid' => ['Paid', 'Packed', 'Shipped', 'Cancelled'],
                'Packed' => ['Packed', 'Shipped', 'Cancelled'],
                'Shipped' => ['Shipped', 'Completed'],
                'Completed' => ['Completed'],
                'Cancelled' => ['Cancelled'],
            ];

            $to = $d['status'];
            $from = $o->status;

            if (!in_array($to, $next[$from] ?? [], true)) {
                throw ValidationException::withMessages(['status' => 'Perubahan status tidak diizinkan.']);
            }

            if (in_array($to, ['Packed', 'Shipped', 'Completed'], true) && !$o->isPaid()) {
                throw ValidationException::withMessages(['status' => 'Pesanan harus lunas sebelum diproses.']);
            }

            if ($to === 'Cancelled' && $from !== 'Cancelled') {
                OrderService::cancel($o->id, 'Pesanan dibatalkan oleh admin.', false);

                return;
            }

            // Nomor resi diisi manual oleh admin.
            if (!empty($d['tracking_number'])) {
                $resi = strtoupper($d['tracking_number']);

                $exists = Order::where('tracking_number', $resi)->where('id', '!=', $o->id)->exists();

                if ($exists) {
                    throw ValidationException::withMessages(['tracking_number' => 'Nomor resi sudah digunakan.']);
                }

                $o->tracking_number = $resi;
            }

            $svc = ShippingService::class;

            // Resi dibuat otomatis saat status menjadi Dikirim.
            if ($to === 'Shipped') {
                $o->tracking_number = $svc::ensureResi($o);
            }

            if ($to !== $from) {
                if ($to === 'Packed') {
                    $svc::event($o, 'packed', 'Pesanan dikemas', 'Pesanan sedang disiapkan.');
                }

                if ($to === 'Shipped') {
                    $o->shipped_at = now();
                    $svc::event($o, 'shipped', 'Pesanan dikirim', 'Nomor resi: ' . $o->tracking_number);
                }

                if ($to === 'Completed') {
                    $o->delivered_at = now();
                    $svc::event($o, 'delivered', 'Pesanan selesai', 'Pesanan telah diterima.');
                }
            }

            $o->status = $to;
            $o->save();
        });

        return back()->with('success', 'Pesanan berhasil diperbarui.');
    }

    public function trackingUpdate(Request $r, Order $order)
    {
        $steps = config('shipping.steps');

        $d = $r->validate([
            'step' => 'required|in:' . implode(',', array_keys($steps)),
            'location' => 'nullable|string|max:120',
        ]);

        DB::transaction(function () use ($d, $order, $steps) {
            $o = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($o->status !== 'Shipped') {
                throw ValidationException::withMessages(['step' => 'Update pelacakan hanya untuk pesanan berstatus Dikirim.']);
            }

            [$title, $desc] = $steps[$d['step']];
            ShippingService::event($o, $d['step'], $title, $desc, $d['location'] ?? null);

            if ($d['step'] === 'delivered') {
                $o->status = 'Completed';
                $o->delivered_at = now();
                $o->save();
            }
        });

        return back()->with('success', 'Update pelacakan ditambahkan.');
    }

    /** Saran lokasi dari RajaOngkir untuk kolom "Lokasi" pada update pelacakan. */
    public function zones(Request $r): JsonResponse
    {
        $q = trim((string) $r->query('q', ''));

        if (mb_strlen($q) < 3) {
            return response()->json([]);
        }

        $labels = collect(RajaOngkirService::searchDestinations($q, 10))
            ->map(fn (array $item) => RajaOngkirService::zoneFrom($item)['label'])
            ->filter()
            ->unique()
            ->values()
            ->all();

        return response()->json($labels);
    }
}
