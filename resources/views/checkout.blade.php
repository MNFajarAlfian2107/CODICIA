@extends('layouts.store')
@section('title', 'Checkout — CODICIA')
@section('robots', 'noindex,nofollow')
@section('content')
<main class="wrap section">

    <h1>Checkout</h1>

    <div class="checkout-grid">

        <form class="panel form-stack" id="checkout-main" action="{{ route('checkout.order') }}" method="POST">
            @csrf

            <div class="checkout-section-title"><span class="checkout-number">01</span><div><h2>Alamat pengiriman</h2><p class="muted tiny">Pastikan alamat penerima benar agar paket sampai dengan aman.</p></div></div>

            <label>
                Nama penerima
                <input name="customer_name" value="{{ old('customer_name', auth()->user()->name) }}" required>
            </label>

            <label>
                Nomor HP
                <input name="phone" type="tel" value="{{ old('phone', auth()->user()->phone) }}" required>
            </label>

            @if($configured)
                <div class="destination-box">
                    <label for="dest-search">Tujuan pengiriman</label>
                    <div class="dest-search-wrap">
                        <span class="dest-search-icon" aria-hidden="true">@include('partials.icon', ['icon' => 'search'])</span>
                        <input id="dest-search" type="search" autocomplete="off" aria-controls="dest-results" aria-describedby="dest-note"
                            placeholder="Cari kecamatan, kota, atau kode pos"
                            value="{{ old('destination_label') }}" required>
                    </div>
                    <div id="dest-results" class="dest-results" hidden></div>
                    <div id="dest-selected" class="dest-selected" hidden>
                        <span class="dest-selected-mark" aria-hidden="true">✓</span>
                        <span><b>Tujuan terpilih</b><small id="dest-selected-label"></small></span>
                        <button type="button" id="dest-change">Ubah</button>
                    </div>
                    <p id="dest-note" class="muted tiny" aria-live="polite">
                        Contoh: Prambon Nganjuk, Prambon Sidoarjo, atau kode pos.
                    </p>
                </div>
            @else
                <p class="muted tiny">Tarif ongkir sementara.</p>
            @endif

            <input type="hidden" name="destination_id" id="destination_id" value="{{ old('destination_id') }}">
            <input type="hidden" name="destination_label" id="destination_label" value="{{ old('destination_label') }}">

            <div class="form-two">
                <label>
                    Kota
                    <input id="city-input" name="city" value="{{ old('city') }}" required>
                </label>

                <label>
                    Kode pos
                    <input id="postal-input" name="postal_code" inputmode="numeric" value="{{ old('postal_code') }}" maxlength="5" pattern="[0-9]{5}" required>
                </label>
            </div>

            <label>
                Alamat lengkap
                <textarea name="address" required>{{ old('address') }}</textarea>
            </label>

            <div class="checkout-section-title courier-title"><span class="checkout-number">02</span><div><h2>Pilih kurir</h2><p class="muted tiny">Pilih layanan pengiriman yang sesuai kebutuhanmu.</p></div></div>

            <div id="courier-list" class="pg-grid courier-grid"></div>
            <p id="courier-note" class="muted tiny" aria-live="polite"></p>

        </form>

        <aside class="panel summary">

            <h2>Ringkasan pesanan</h2>

            @foreach($rows as $row)
                <div>
                    <span>{{ $row['product']->name }} × {{ $row['qty'] }}</span>
                    <b>Rp{{ number_format($row['total'], 0, ',', '.') }}</b>
                </div>
            @endforeach

            <div>
                <span>Ongkir (<span id="sum-courier">-</span>)</span>
                <b id="sum-shipping">Rp0</b>
            </div>

            <hr>

            <div>
                <b>Total pembayaran</b>
                <b id="sum-total">Rp{{ number_format($rows->sum('total'), 0, ',', '.') }}</b>
            </div>

            <button id="pay-btn" form="checkout-main" class="btn yellow full" type="submit" disabled>
                Lanjut ke pembayaran
            </button>

        </aside>

    </div>

</main>

<script>
(function () {
    const configured = @json($configured);
    const optionsUrl = @json(route('checkout.options'));
    const destinationsUrl = @json(route('checkout.destinations'));
    const oldCourier = @json(old('courier'));
    const subtotal = {{ (int) $rows->sum('total') }};
    const $ = id => document.getElementById(id);
    const fmt = n => 'Rp' + new Intl.NumberFormat('id-ID').format(n);
    const search = $('dest-search'), results = $('dest-results'), destId = $('destination_id'), destLabel = $('destination_label');
    const city = $('city-input'), postal = $('postal-input'), list = $('courier-list'), note = $('courier-note'), payBtn = $('pay-btn');
    let timer, searchRequest, quoteRequest, searchVersion = 0, quoteVersion = 0, preferred = oldCourier;

    function refreshTotals() {
        const picked = list.querySelector('input[name="courier"]:checked');
        const cost = picked ? Number(picked.dataset.cost) : 0;
        $('sum-courier').textContent = picked ? picked.dataset.name : '-';
        $('sum-shipping').textContent = picked ? fmt(cost) : '—';
        $('sum-total').textContent = fmt(subtotal + cost);
        payBtn.disabled = !picked || (configured && !destId.value);
    }

    async function loadOptions() {
        quoteRequest?.abort();
        const version = ++quoteVersion;
        list.replaceChildren();
        refreshTotals();
        if (configured && !destId.value) {
            note.textContent = 'Pilih tujuan pengiriman untuk melihat pilihan kurir.';
            return;
        }
        note.textContent = 'Menghitung ongkir…';
        quoteRequest = new AbortController();
        const params = new URLSearchParams();
        if (destId.value) params.set('destination_id', destId.value);
        try {
            const res = await fetch(optionsUrl + '?' + params, {headers: {Accept: 'application/json'}, signal: quoteRequest.signal});
            if (!res.ok) throw Error('Ongkir tidak tersedia');
            const data = await res.json();
            if (version !== quoteVersion) return;
            const options = data.options || [];
            if (!options.length) {
                note.textContent = 'Tidak ada kurir untuk tujuan ini. Coba tujuan lain.';
                return;
            }
            const selectedKey = options.some(o => o.key === preferred) ? preferred : options[0].key;
            options.forEach(o => {
                const label = document.createElement('label'); label.className = 'pg-option';
                const input = document.createElement('input');
                Object.assign(input, {type: 'radio', name: 'courier', value: o.key, required: true, checked: o.key === selectedKey});
                input.dataset.cost = o.cost; input.dataset.name = o.name;
                input.addEventListener('change', () => { preferred = o.key; refreshTotals(); });
                const card = document.createElement('span'); card.className = 'pg-card';
                const title = document.createElement('span'); title.className = 'pg-code'; title.textContent = o.name + (o.service ? ' · ' + o.service : '');
                const price = document.createElement('span'); price.className = 'pg-name'; price.textContent = fmt(o.cost);
                const eta = document.createElement('span'); eta.className = 'muted tiny'; eta.textContent = o.eta ? 'Estimasi ' + o.eta : 'Estimasi belum tersedia';
                card.append(title, price, eta); label.append(input, card); list.append(label);
            });
            note.textContent = data.source === 'rajaongkir' ? 'Ongkir sesuai tujuan dan berat ' + (data.weight || 0) + ' gram.' : 'Tarif ongkir sementara (bukan tarif langsung dari kurir).';
        } catch (e) {
            if (e.name !== 'AbortError' && version === quoteVersion) note.textContent = 'Ongkir belum dapat dimuat. Pilih ulang tujuan atau muat ulang halaman.';
        } finally {
            if (version === quoteVersion) refreshTotals();
        }
    }

    function showSelected() {
        $('dest-selected').hidden = !destId.value;
        $('dest-selected-label').textContent = destLabel.value;
        search.setCustomValidity(destId.value ? '' : 'Pilih tujuan dari hasil pencarian.');
    }
    function clearSelection() {
        if (destId.value) { city.value = ''; postal.value = ''; }
        city.readOnly = false; postal.readOnly = false;
        destId.value = ''; destLabel.value = '';
        showSelected(); loadOptions();
    }
    function pick(item) {
        clearTimeout(timer); searchRequest?.abort(); ++searchVersion;
        destId.value = item.id; destLabel.value = item.label; search.value = item.label;
        city.value = item.city || ''; postal.value = item.postal_code || '';
        city.readOnly = Boolean(item.city); postal.readOnly = Boolean(item.postal_code);
        results.replaceChildren(); results.hidden = true;
        $('dest-note').textContent = 'Tujuan dipilih. Lengkapi detail jalan, nomor rumah, RT/RW, dan patokan.';
        showSelected(); loadOptions();
    }
    function showMessage(message) {
        results.replaceChildren();
        const p = document.createElement('p'); p.className = 'dest-message'; p.textContent = message; results.append(p); results.hidden = false;
    }
    if (configured && search) {
        showSelected();
        if (destId.value) { city.readOnly = Boolean(city.value); postal.readOnly = Boolean(postal.value); }
        $('dest-change').addEventListener('click', () => { search.value = ''; search.dispatchEvent(new Event('input')); search.focus(); });
        search.addEventListener('input', () => {
            clearTimeout(timer); searchRequest?.abort(); const version = ++searchVersion;
            clearSelection(); results.replaceChildren(); results.hidden = true;
            const q = search.value.trim();
            $('dest-note').textContent = q.length < 3 ? 'Ketik minimal 3 karakter. Contoh: Prambon Nganjuk.' : 'Pilih kelurahan dan kode pos yang sesuai alamatmu.';
            if (q.length < 3) return;
            showMessage('Mencari lokasi…');
            timer = setTimeout(async () => {
                searchRequest = new AbortController();
                try {
                    const res = await fetch(destinationsUrl + '?q=' + encodeURIComponent(q), {headers: {Accept: 'application/json'}, signal: searchRequest.signal});
                    if (!res.ok) throw Error('Pencarian gagal');
                    const items = await res.json();
                    if (version !== searchVersion) return;
                    if (!items.length) { showMessage('Lokasi belum ditemukan. Coba nama kecamatan + kota atau kode pos.'); return; }
                    results.replaceChildren(); results.hidden = false;
                    items.forEach(item => {
                        const b = document.createElement('button'); b.type = 'button'; b.className = 'dest-item';
                        const pin = document.createElement('span'); pin.className = 'dest-pin'; pin.setAttribute('aria-hidden', 'true'); pin.textContent = '⌖';
                        const text = document.createElement('span'); text.className = 'dest-item-text';
                        const title = document.createElement('b'); title.textContent = item.village ? item.village + (item.district ? ' · Kec. ' + item.district : '') : item.district || item.city || item.label;
                        const desc = document.createElement('small'); desc.textContent = item.village ? [item.city, item.province].filter(Boolean).join(', ') : item.label;
                        const zip = document.createElement('span'); zip.className = 'dest-zip'; zip.textContent = item.postal_code || 'Pilih';
                        text.append(title, desc); b.append(pin, text, zip); b.addEventListener('click', () => pick(item)); results.append(b);
                    });
                } catch (e) { if (e.name !== 'AbortError' && version === searchVersion) showMessage('Pencarian gagal. Periksa koneksi, lalu coba lagi.'); }
            }, 350);
        });
        search.addEventListener('keydown', e => {
            if (e.key === 'ArrowDown' && !results.hidden) { const first = results.querySelector('button'); if (first) { e.preventDefault(); first.focus(); } }
            if (e.key === 'Escape') { results.hidden = true; }
        });
        results.addEventListener('keydown', e => {
            const buttons = [...results.querySelectorAll('button')], i = buttons.indexOf(document.activeElement);
            if (e.key === 'ArrowDown' && i >= 0) { e.preventDefault(); buttons[Math.min(i + 1, buttons.length - 1)].focus(); }
            if (e.key === 'ArrowUp' && i >= 0) { e.preventDefault(); (buttons[i - 1] || search).focus(); }
            if (e.key === 'Escape') { results.hidden = true; search.focus(); }
        });
        search.addEventListener('focus', () => { if (!destId.value && results.childElementCount) results.hidden = false; });
    }
    loadOptions();
})();
</script>
@endsection
