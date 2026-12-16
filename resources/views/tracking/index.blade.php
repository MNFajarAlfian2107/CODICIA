@extends('layouts.store')
@section('title', 'Lacak Paket — CODICIA')
@section('description', 'Lacak status pengiriman pesanan CODICIA dengan nomor resi.')
@section('robots', 'noindex,follow')

@if($map)
    @push('head')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    @endpush
@endif

@section('content')
<main class="wrap section">
    <h1>Lacak paket</h1>

    <form class="panel track-form" action="{{ route('track') }}" method="get">
        <label for="resi">Nomor resi</label>
        <div class="track-row">
            <input id="resi" name="resi" value="{{ $resi }}" placeholder="Contoh: SIMJNT260101123456" autocomplete="off" autocapitalize="characters" required>
            <button class="btn yellow" type="submit">Lacak</button>
        </div>

        <p class="muted tiny track-search-note">Masukkan nomor resi pesanan CODICIA. Kurir dikenali dari data pesanan.</p>
    </form>

    @if($resi !== '')
        @if($invalid)
            <div class="alert error">Format nomor resi tidak valid (6–30 huruf/angka).</div>

        @elseif($order)
            <section class="panel" style="margin-top:18px">

                <div class="section-head">
                    <div>
                        <span class="muted tiny">{{ $order->courier }}{{ $order->courier_service ? ' · ' . $order->courier_service : '' }}</span>
                        <h2>{{ $order->tracking_number }}</h2>
                        <button type="button" class="btn outline" data-copy="{{ $order->tracking_number }}" style="padding:4px 10px;font-size:13px">
                            Salin resi
                        </button>
                    </div>
                    <span class="status">{{ $order->statusLabel() }}</span>
                </div>

                @include('tracking.progress', ['progress' => $progress])

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin:14px 0">
                    <div>
                        <span class="muted tiny">Dikirim dari</span>
                        <p><b>{{ $zones['origin']['label'] }}</b></p>
                    </div>
                    <div>
                        <span class="muted tiny">Tujuan</span>
                        <p>
                            <b>{{ $zones['destination']['label'] }}</b>
                            @if($zones['destination']['verified'])
                                <span class="muted tiny">✓ Zona terverifikasi</span>
                            @endif
                        </p>
                    </div>
                </div>

                @if($map)
                    <div id="track-map" role="img" aria-label="Peta rute pengiriman"
                         style="height:300px;border-radius:14px;margin-bottom:6px"></div>
                    <p class="muted tiny">
                        Peta &copy; OpenStreetMap ·
                        <a href="https://www.google.com/maps/search/?api=1&amp;query={{ urlencode($zones['destination']['geo']) }}"
                           target="_blank" rel="noopener">Buka tujuan di Google Maps</a>
                    </p>
                @endif

                <h3 style="margin-top:20px">Riwayat pengiriman</h3>
                @include('partials.tracking-timeline', ['events' => $order->events])

                @if($simulated)
                    <p class="muted tiny" style="margin-top:14px">
                        Resi ini adalah resi simulasi. Status diperbarui otomatis sesuai waktu sejak paket dikirim.
                    </p>
                @endif
            </section>

        @elseif($courier)
            <section class="panel" style="margin-top:18px">
                <div class="section-head">
                    <div>
                        <span class="muted tiny">{{ $courier['courier'] ?? 'Kurir' }}</span>
                        <h2>{{ $resi }}</h2>
                    </div>
                    <span class="status">{{ $courier['status'] ?? 'Dalam proses' }}</span>
                </div>
                @include('partials.courier-tracking', ['courier' => $courier])
            </section>

        @elseif($kurir !== '')
            <div class="panel" style="margin-top:18px">
                <h2>Resi tidak ditemukan</h2>
                <p class="muted">{{ $courierError ?? 'Periksa kembali nomor resi dan kurir yang dipilih.' }}</p>
            </div>

        @else
            <div class="panel" style="margin-top:18px">
                <h2>Resi tidak ditemukan</h2>
                <p class="muted">
                    Periksa kembali nomor resi. Resi baru aktif setelah pesanan dikirim.
                    Pastikan nomor resi berasal dari pesanan CODICIA.
                </p>
            </div>
        @endif
    @endif
</main>

<script>
document.querySelectorAll('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const text = btn.dataset.copy;
        const done = function () { btn.textContent = 'Tersalin ✓'; setTimeout(function () { btn.textContent = 'Salin resi'; }, 1600); };
        if (navigator.clipboard) navigator.clipboard.writeText(text).then(done).catch(done);
        else done();
    });
});
@if($order && !$progress['final'])
    // Halaman memperbarui diri sendiri selama paket belum sampai.
    setTimeout(function () { if (!document.hidden) location.reload(); else window.addEventListener('focus', () => location.reload(), {once:true}); }, 30000);
@endif
</script>

@if($map)
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" defer></script>
    <script>
    window.addEventListener('load', function () {
        const el = document.getElementById('track-map');
        if (!el || !window.L) return;

        const d = @json($map);
        const map = L.map(el, { scrollWheelZoom: false });

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        const points = [];
        [d.from, d.to].forEach(function (p) {
            if (!p) return;
            const ll = [p.lat, p.lng];
            points.push(ll);
            const label = document.createElement('span');
            label.textContent = p.name;
            L.marker(ll).addTo(map).bindPopup(label);
        });

        if (d.from && d.to) {
            L.polyline([[d.from.lat, d.from.lng], [d.to.lat, d.to.lng]],
                { color: '#171719', weight: 3, dashArray: '6 8' }).addTo(map);
        }

        if (points.length > 1) {
            map.fitBounds(points, { padding: [40, 40] });
        } else {
            map.setView(points[0], 11);
        }
    });
    </script>
@endif
@endsection
