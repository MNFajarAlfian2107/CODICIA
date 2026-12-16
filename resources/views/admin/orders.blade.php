@extends('layouts.admin')

@section('content')
<h1>Pesanan</h1>

@php
$labels = ['Pending' => 'Menunggu pembayaran', 'Paid' => 'Dibayar', 'Packed' => 'Dikemas', 'Shipped' => 'Dikirim', 'Completed' => 'Selesai', 'Cancelled' => 'Dibatalkan'];
$next = [
    'Pending' => ['Pending', 'Cancelled'],
    'Paid' => ['Paid', 'Packed', 'Shipped', 'Cancelled'],
    'Packed' => ['Packed', 'Shipped', 'Cancelled'],
    'Shipped' => ['Shipped', 'Completed'],
    'Completed' => ['Completed'],
    'Cancelled' => ['Cancelled'],
];
@endphp

@forelse($orders as $order)
    <article class="panel admin-order">
        <div class="section-head">
            <div>
                <h3>{{ $order->order_code }}</h3>
                <p>{{ $order->customer_name }} · {{ $order->phone }}</p>
                <p>{{ $order->address }}, {{ $order->city }} {{ $order->postal_code }}</p>
                <p>Kurir: <b>{{ $order->courier }}</b> · Bayar: {{ $order->payment_method }}
                    <span class="status">{{ $order->paymentLabel() }}</span></p>
            </div>
            <strong>Rp{{ number_format($order->total, 0, ',', '.') }}</strong>
        </div>

        @foreach($order->items as $item)
            <p>{{ $item->product_name }} · {{ $item->size }} × {{ $item->qty }}</p>
        @endforeach

        <form action="{{ route('admin.order.update', $order) }}" method="POST" class="admin-order-form">
            @csrf
            @method('PATCH')

            <label>Status pesanan
                <select name="status" required>
                    @foreach($next[$order->status] ?? [$order->status] as $value)
                        <option value="{{ $value }}" @selected($order->status === $value)>{{ $labels[$value] }}</option>
                    @endforeach
                </select>
            </label>

            <label>Nomor resi
                <input name="tracking_number" value="{{ $order->tracking_number }}" placeholder="Kosongkan = dibuat otomatis" maxlength="40">
            </label>

            <button type="submit" class="btn yellow">Simpan perubahan</button>
        </form>

        @if($order->status === 'Shipped')
            <form action="{{ route('admin.order.tracking', $order) }}" method="POST" class="admin-order-form">
                @csrf
                <label>Update pelacakan
                    <select name="step" required>
                        @foreach(config('shipping.steps') as $key => $step)
                            <option value="{{ $key }}">{{ $step[0] }}</option>
                        @endforeach
                    </select>
                </label>

                <label>Lokasi (opsional)
                    <input name="location" list="zona-{{ $order->id }}" maxlength="120" autocomplete="off"
                           placeholder="Ketik minimal 3 huruf, mis. Malang">
                    <datalist id="zona-{{ $order->id }}"></datalist>
                    <small class="muted tiny">Saran lokasi dari RajaOngkir.</small>
                </label>

                <button type="submit" class="btn outline">Tambah update</button>
            </form>
        @endif
    </article>
@empty
    <div class="panel empty">Belum ada pesanan.</div>
@endforelse

{{ $orders->links('partials.pagination') }}

<script>
(function () {
    const url = @json(route('admin.zones'));
    let timer = null;

    document.querySelectorAll('input[name="location"][list]').forEach(function (input) {
        input.addEventListener('input', function () {
            clearTimeout(timer);
            const q = input.value.trim();

            if (q.length < 3) return;

            timer = setTimeout(async function () {
                try {
                    const res = await fetch(url + '?q=' + encodeURIComponent(q), {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!res.ok) return;

                    const list = document.getElementById(input.getAttribute('list'));
                    const labels = await res.json();
                    list.innerHTML = '';
                    labels.forEach(function (label) {
                        const option = document.createElement('option');
                        option.value = label;
                        list.appendChild(option);
                    });
                } catch (e) {
                    // Saran lokasi bersifat opsional; admin tetap bisa mengetik manual.
                }
            }, 350);
        });
    });
})();
</script>
@endsection
