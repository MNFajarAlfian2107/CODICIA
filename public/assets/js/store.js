'use strict';
document.querySelectorAll('[data-password]').forEach(button=>button.addEventListener('click',()=>{const input=button.parentElement.querySelector('input');const visible=input.type==='password';input.type=visible?'text':'password';button.setAttribute('aria-label',visible?'Sembunyikan kata sandi':'Tampilkan kata sandi');}));
document.querySelectorAll('.quantity').forEach(box=>{const input=box.querySelector('input');const change=step=>{const v=Number(input.value)||1;input.value=Math.max(Number(input.min)||1,Math.min(Number(input.max)||99,v+step));};box.querySelector('[data-minus]')?.addEventListener('click',()=>change(-1));box.querySelector('[data-plus]')?.addEventListener('click',()=>change(1));});
document.querySelectorAll('[data-autosubmit]').forEach(s=>s.addEventListener('change',()=>s.form.requestSubmit()));
document.addEventListener('click',event=>document.querySelectorAll('details[open]').forEach(d=>{if(!d.contains(event.target))d.removeAttribute('open');}));
document.querySelectorAll('[data-help]').forEach(form=>form.addEventListener('submit',async e=>{e.preventDefault();const input=form.elements.message;const message=input.value.trim();if(!message)return;const messages=form.parentElement.querySelector('.help-messages');const add=(text,cls='')=>{const p=document.createElement('p');p.className=cls;p.textContent=text;messages.append(p);messages.scrollTop=messages.scrollHeight;};add(message,'user');const data=new FormData(form);input.value='';const button=form.querySelector('button');button.disabled=true;try{const res=await fetch(form.action,{method:'POST',headers:{'Accept':'application/json'},body:data});if(!res.ok)throw Error();const result=await res.json();add(result.reply);}catch{add('Asisten sedang tidak tersedia. Silakan coba kembali.');}finally{button.disabled=false;}}));

document.addEventListener('click', function (event) {

    const button = event.target.closest('.qty-btn');

    if (!button) return;

    const control = button.closest('.qty-control');
    const form = button.closest('.cart-qty-form');
    const input = control.querySelector('input[name="qty"]');

    const min = Number(input.min) || 1;
    const max = Number(input.max) || 99;

    let qty = Number(input.value) || min;

    if (button.classList.contains('qty-minus')) {
        qty = Math.max(min, qty - 1);
    }

    if (button.classList.contains('qty-plus')) {
        qty = Math.min(max, qty + 1);
    }

    // Tidak mengirim jika jumlah tidak berubah
    if (qty === Number(input.value)) return;
    input.value = qty;
    form.requestSubmit();

});

/* ===== Popup masuk / daftar / lupa sandi ===== */
(function () {
  const modal = document.getElementById('authModal');
  if (!modal) return;

  const panels = {
    login: document.getElementById('authLogin'),
    register: document.getElementById('authRegister'),
    forgot: document.getElementById('authForgot'),
    otp: document.getElementById('authOtp'),
    reset: document.getElementById('authReset')
  };
  const authTabs = modal.querySelector('.auth-tabs');
  const tabs = modal.querySelectorAll('[data-auth-tab]');
  let opener = null;

  function showAuth(type) {
    if (!panels[type]) type = 'login';
    modal.classList.add('show');
    Object.entries(panels).forEach(([name, panel]) => { panel.hidden = name !== type; });
    authTabs.hidden = !['login', 'register'].includes(type);
    tabs.forEach(tab => tab.classList.toggle('active', tab.dataset.authTab === type));
    const field = panels[type].querySelector('input:not([type=hidden])');
    if (field) field.focus({ preventScroll: true });
  }
  function closeAuth() {
    modal.classList.remove('show');
    if (opener) opener.focus();
  }

  document.querySelectorAll('[data-auth-open]').forEach(btn => btn.addEventListener('click', function () {
    opener = this;
    showAuth(this.dataset.authOpen);
  }));
  tabs.forEach(tab => tab.addEventListener('click', function (e) { e.preventDefault(); showAuth(this.dataset.authTab); }));
  modal.querySelectorAll('[data-auth-close]').forEach(btn => btn.addEventListener('click', closeAuth));
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && modal.classList.contains('show')) closeAuth(); });

  // Buka otomatis: ?auth=login|register|forgot|otp|reset atau penanda dari server (galat/status).
  const params = new URLSearchParams(location.search);
  const wanted = params.get('auth') || modal.dataset.autoOpen;
  if (wanted && panels[wanted]) {
    showAuth(wanted);
    if (params.has('auth')) history.replaceState({}, document.title, location.pathname);
  }
})();

/* ===== Checkout: total mengikuti kurir ===== */
(function () {
  const form = document.getElementById('checkout-form');
  if (!form) return;
  const fmt = n => 'Rp' + Number(n).toLocaleString('id-ID');
  const subtotal = Number(form.dataset.subtotal) || 0;
  const shipEl = document.getElementById('sum-shipping');
  const nameEl = document.getElementById('sum-courier');
  const totalEl = document.getElementById('sum-total');
  function update() {
    const c = form.querySelector('input[name=courier]:checked');
    if (!c) return;
    const cost = Number(c.dataset.cost) || 0;
    shipEl.textContent = fmt(cost);
    nameEl.textContent = c.dataset.name;
    totalEl.textContent = fmt(subtotal + cost);
  }
  form.addEventListener('change', e => { if (e.target.name === 'courier') update(); });
  update();
})();

/* ===== Pembayaran Midtrans Snap (halaman pesanan) ===== */
(function () {
  const box = document.querySelector('[data-pay]');
  if (!box) return;
  const csrf = document.querySelector('meta[name=csrf-token]')?.content;
  const btn = box.querySelector('[data-pay-btn]');
  const msg = box.querySelector('[data-pay-msg]');
  const say = t => { if (msg) msg.textContent = t; };
  const post = url => fetch(url, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf } });

  async function refresh() {
    say('Memeriksa status pembayaran…');
    try {
      const r = await post(box.dataset.statusUrl);
      const d = await r.json();
      if (!r.ok) {
        say(d.message || 'Status pembayaran gagal diperiksa. Coba lagi.');
        return;
      }
      if (d.paid) { location.href = box.dataset.orderUrl; return; }
      say(d.message || 'Pembayaran belum diterima. Jika sudah membayar, tunggu beberapa saat lalu periksa lagi.');
    } catch (e) { say('Gagal memeriksa status. Coba lagi.'); }
  }

  async function pay() {
    if (typeof window.snap === 'undefined') { say('Skrip pembayaran belum siap, coba lagi sebentar.'); return; }
    btn.disabled = true; say('Menyiapkan pembayaran…');
    try {
      const r = await post(box.dataset.payUrl);
      const d = await r.json();
      if (!r.ok || !d.token) { say(d.message || 'Pembayaran tidak dapat dimulai.'); btn.disabled = false; return; }
      say('');
      window.snap.pay(d.token, {
        onSuccess: refresh,
        onPending: refresh,
        onError: () => { say('Pembayaran gagal. Silakan coba lagi.'); btn.disabled = false; },
        onClose: () => { btn.disabled = false; say('Kamu menutup jendela pembayaran. Tekan "Bayar sekarang" untuk melanjutkan.'); }
      });
    } catch (e) { say('Terjadi kesalahan jaringan.'); btn.disabled = false; }
  }

  btn.addEventListener('click', pay);
  box.querySelector('[data-check-btn]')?.addEventListener('click', refresh);
  if (box.dataset.autopay === '1') window.addEventListener('load', () => setTimeout(pay, 400));
})();

/* CODICIA: toast bersama untuk keranjang dan wishlist. */
(function () {
    const toast = document.getElementById('store-toast');
    if (!toast || !window.fetch) return;

    let timer;
    const titleEl = toast.querySelector('[data-toast-title]');
    const messageEl = toast.querySelector('[data-toast-message]');
    const symbolEl = toast.querySelector('.toast-symbol');
    const linkEl = toast.querySelector('[data-toast-link]');
    const closeEl = toast.querySelector('.toast-close');

    const hide = () => {
        toast.hidden = true;
        clearTimeout(timer);
    };

    closeEl?.addEventListener('click', hide);

    function show(message, {
        error = false,
        title = error ? 'Belum berhasil' : 'Berhasil!',
        linkText = 'Lihat keranjang',
        linkUrl = null,
        showLink = true
    } = {}) {
        clearTimeout(timer);
        toast.classList.toggle('is-error', error);

        if (symbolEl) symbolEl.textContent = error ? '!' : '✓';
        if (titleEl) titleEl.textContent = title;
        if (messageEl) messageEl.textContent = message;

        if (linkEl) {
            linkEl.textContent = linkText;
            if (linkUrl) linkEl.href = linkUrl;
            linkEl.hidden = error || !showLink;
        }

        toast.hidden = false;
        timer = setTimeout(hide, 6500);
    }

    // Tambahkan produk ke keranjang tanpa meninggalkan halaman.
    document.querySelectorAll('[data-add-to-cart]').forEach(form => {
        let busy = false;

        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (busy) return;
            busy = true;

            const button = form.querySelector('[data-cart-submit]');
            const original = button?.innerHTML;
            if (button) {
                button.disabled = true;
                button.textContent = 'Menambahkan…';
            }
            form.setAttribute('aria-busy', 'true');

            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new FormData(form)
                });
                const data = await res.json().catch(() => ({}));

                if (!res.ok) {
                    const validation = Object.values(data.errors || {}).flat()[0];
                    throw Error(validation || (res.status === 419
                        ? 'Sesi berakhir. Muat ulang halaman.'
                        : data.message || 'Produk belum dapat ditambahkan. Coba lagi.'));
                }

                if (typeof data.count !== 'number') {
                    throw Error('Status keranjang tidak dapat dipastikan. Periksa keranjang sebelum mencoba lagi.');
                }

                document.querySelectorAll('[data-cart-count]').forEach(count => {
                    count.textContent = data.count;
                    count.classList.remove('cart-bump');
                    void count.offsetWidth;
                    count.classList.add('cart-bump');
                });

                show(data.message || 'Produk berhasil ditambahkan. Kamu bisa lanjut belanja.', {
                    title: 'Masuk keranjang!',
                    linkText: 'Lihat keranjang',
                    linkUrl: linkEl?.dataset.cartUrl || linkEl?.href
                });
            } catch (error) {
                show(error.message || 'Periksa keranjang sebelum mencoba lagi.', {
                    error: true,
                    showLink: false
                });
            } finally {
                if (button) {
                    button.innerHTML = original;
                    button.disabled = false;
                }
                busy = false;
                form.removeAttribute('aria-busy');
            }
        });
    });

    // Tambahkan/hapus produk dari wishlist menggunakan AJAX.
    document.querySelectorAll('[data-wishlist-form]').forEach(form => {
        let busy = false;

        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (busy) return;
            busy = true;

            const button = form.querySelector('button[type="submit"], button');
            if (button) button.disabled = true;
            form.setAttribute('aria-busy', 'true');

            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new FormData(form)
                });
                const data = await res.json().catch(() => ({}));

                if (!res.ok || data.success !== true) {
                    const validation = Object.values(data.errors || {}).flat()[0];
                    throw Error(validation || (res.status === 419
                        ? 'Sesi berakhir. Muat ulang halaman.'
                        : data.message || 'Wishlist gagal diperbarui. Coba lagi.'));
                }

                // Perbarui angka wishlist jika server mengirimkan jumlahnya.
                if (typeof data.count === 'number') {
                    document.querySelectorAll('[data-wishlist-count]').forEach(count => {
                        count.textContent = data.count;
                        count.classList.remove('cart-bump');
                        void count.offsetWidth;
                        count.classList.add('cart-bump');
                    });
                }

                // Perbarui tampilan tombol hati.
                if (button && typeof data.added === 'boolean') {
                    button.classList.toggle('is-active', data.added);
                    button.setAttribute('aria-pressed', String(data.added));
                    button.setAttribute('aria-label', data.added
                        ? 'Hapus dari wishlist'
                        : 'Tambahkan ke wishlist');
                }

                const wishlistUrl = form.dataset.wishlistUrl
                    || linkEl?.dataset.wishlistUrl
                    || null;
                const added = data.added !== false;

                show(data.message || (added
                    ? 'Produk berhasil ditambahkan ke wishlist.'
                    : 'Produk berhasil dihapus dari wishlist.'), {
                    title: added
                        ? 'Berhasil ditambahkan ke wishlist!'
                        : 'Wishlist diperbarui!',
                    linkText: 'Lihat wishlist',
                    linkUrl: wishlistUrl,
                    showLink: Boolean(wishlistUrl)
                });
            } catch (error) {
                show(error.message || 'Wishlist gagal diperbarui. Coba lagi.', {
                    error: true,
                    showLink: false
                });
            } finally {
                if (button) button.disabled = false;
                busy = false;
                form.removeAttribute('aria-busy');
            }
        });
    });
})();

/* Lightweight entrance animations; no hidden content when JS is unavailable. */
(function () {
    if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const observer = new IntersectionObserver(entries => entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.classList.add('store-reveal'); observer.unobserve(entry.target);
        }
    }), {threshold: 0.12});
    document.querySelectorAll('.product-card, .promo, .category-card, .review, .track-hero').forEach((el, i) => {
        el.style.setProperty('--reveal-delay', `${Math.min(i % 4, 3) * 65}ms`); observer.observe(el);
    });
})();
