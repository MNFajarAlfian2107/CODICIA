<?php
namespace Tests\Feature;

use App\Models\{Order, Product, User};
use Illuminate\Support\Facades\{Http, Mail, Hash, DB};
use Laravel\Socialite\Contracts\Factory as SocialiteFactory;
use Tests\TestCase;

class StoreTest extends TestCase
{
    private function customer(): User
    {
        return User::create(['name' => 'Budi', 'email' => 'budi@example.test', 'password' => 'StrongTest123', 'phone' => '081234567890']);
    }

    private function makeOrder(User $u, string $courier = 'jnt-ez'): Order
    {
        $this->seedStore();
        $p = Product::where('slug', 'void-signal-tee')->first();
        $this->actingAs($u)->post(route('cart.add', $p), ['size' => 'L', 'qty' => 2])->assertRedirect(route('products.show', $p));
        $this->post('/checkout', [
            'customer_name' => 'Budi', 'phone' => '081234567890', 'address' => 'Jl. Test 1',
            'city' => 'Surabaya', 'postal_code' => '60231', 'courier' => $courier, 'voucher_code' => 'CODICIA10',
        ])->assertRedirect();

        return Order::firstOrFail();
    }

    private function signed(array $p): array
    {
        $p['signature_key'] = hash('sha512', $p['order_id'] . $p['status_code'] . $p['gross_amount'] . config('services.midtrans.server_key'));

        return $p;
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.midtrans.server_key' => 'SB-Mid-server-test', 'services.midtrans.client_key' => 'SB-Mid-client-test']);
    }

    public function test_pages_render_and_images_are_webp()
    {
        $this->seedStore();
        $this->get('/')->assertOk()->assertSee('KOLEKSI TERBARU')->assertSee('hero-banner-1200.webp')->assertDontSee('gstatic.com');
        $this->get('/shop')->assertOk()->assertSee('.webp')->assertSee('srcset', false);
        $this->get('/products/void-signal-tee')->assertOk()->assertSee('application/ld+json', false);
        $this->get('/shop?sort=new')->assertOk();
        $this->get('/lacak')->assertOk();
        $this->assertSame(16, Product::count());
    }

    public function test_checkout_uses_courier_cost_and_creates_event()
    {
        $o = $this->makeOrder($this->customer(), 'jnt-ez');
        $this->assertSame(14000, $o->shipping_cost);
        $this->assertSame('J&T Express EZ', $o->courier);
        // 2 x 189000 = 378000, diskon 10% = 37800, ongkir 14000
        $this->assertSame(378000 - 37800 + 14000, $o->total);
        $this->assertSame('Unpaid', $o->payment_status);
        $this->assertSame(16, Product::where('slug', 'void-signal-tee')->value('stock'));
        $this->assertSame(1, $o->events()->count());
        $this->get(route('orders.show', $o))->assertOk()->assertSee('Bayar sekarang')->assertSee('Lacak paket');
    }

    public function test_midtrans_snap_token_and_webhook_flow()
    {
        $o = $this->makeOrder($this->customer());

        Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['token' => 'tok-123', 'redirect_url' => 'https://pay.test/x'], 201)]);
        $this->postJson(route('orders.pay', $o))->assertOk()->assertJson(['token' => 'tok-123']);

        Http::assertSent(function ($req) use ($o) {
            $b = $req->data();
            return $b['transaction_details']['order_id'] === $o->order_code . '-1'
                && $b['transaction_details']['gross_amount'] === $o->total
                && collect($b['item_details'])->sum(fn ($i) => $i['price'] * $i['quantity']) === $o->total
                && str_starts_with($req->header('Authorization')[0], 'Basic ');
        });

        $o->refresh();
        $mid = $o->midtrans_order_id;
        $gross = number_format($o->total, 2, '.', '');

        // signature salah ditolak
        $this->postJson('/midtrans/notification', ['order_id' => $mid, 'status_code' => '200', 'gross_amount' => $gross, 'signature_key' => 'x', 'transaction_status' => 'settlement'])->assertForbidden();
        $this->assertSame('Unpaid', $o->fresh()->payment_status);

        // nominal salah diabaikan walau signature valid
        $this->postJson('/midtrans/notification', $this->signed(['order_id' => $mid, 'status_code' => '200', 'gross_amount' => '1.00', 'transaction_status' => 'settlement']))->assertOk();
        $this->assertSame('Unpaid', $o->fresh()->payment_status);

        // settlement valid
        $pay = $this->signed(['order_id' => $mid, 'status_code' => '200', 'gross_amount' => $gross, 'transaction_status' => 'settlement', 'payment_type' => 'bank_transfer', 'va_numbers' => [['bank' => 'bca', 'va_number' => '123']]]);
        $this->postJson('/midtrans/notification', $pay)->assertOk();
        $this->postJson('/midtrans/notification', $pay)->assertOk(); // idempoten

        $o->refresh();
        $this->assertSame('Paid', $o->payment_status);
        $this->assertSame('Paid', $o->status);
        $this->assertSame('BCA Virtual Account', $o->payment_method);
        $this->assertSame(1, $o->events()->where('code', 'paid')->count());

        // pesanan lunas tidak bisa dibayar lagi
        $this->postJson(route('orders.pay', $o))->assertOk()->assertJson(['paid' => true]);
    }

    public function test_status_sync_and_expire_restocks()
    {
        $o = $this->makeOrder($this->customer());
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['token' => 't', 'redirect_url' => 'https://p.test'], 201)]);
        $this->postJson(route('orders.pay', $o))->assertOk();
        $o->refresh();

        $gross = number_format($o->total, 2, '.', '');
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response($this->signed(['order_id' => $o->midtrans_order_id, 'status_code' => '407', 'gross_amount' => $gross, 'transaction_status' => 'expire']))]);
        $this->postJson(route('orders.payment-status', $o))->assertOk();

        $o->refresh();
        $this->assertSame('Cancelled', $o->status);
        $this->assertSame('Failed', $o->payment_status);
        $this->assertSame(18, Product::where('slug', 'void-signal-tee')->value('stock'));
        $this->assertSame(0, DB::table('vouchers')->where('code', 'CODICIA10')->value('used_count'));
    }

    public function test_other_user_cannot_pay_order()
    {
        $o = $this->makeOrder($this->customer());
        $other = User::create(['name' => 'X', 'email' => 'x@example.test', 'password' => 'StrongTest123']);
        $this->actingAs($other)->postJson(route('orders.pay', $o))->assertForbidden();
        $this->get(route('orders.show', $o))->assertForbidden();
    }

    public function test_admin_ship_generates_random_resi_and_tracking_is_public()
    {
        $o = $this->makeOrder($this->customer(), 'jnt-ez');
        $admin = User::create(['name' => 'Adm', 'email' => 'a@example.test', 'password' => 'StrongTest123']);
        $admin->role = 'admin'; $admin->save();
        $this->actingAs($admin);

        // belum dibayar -> tidak boleh dikemas
        $this->patch(route('admin.order.update', $o), ['status' => 'Packed'])->assertSessionHasErrors('status');

        $o->update(['payment_status' => 'Paid', 'status' => 'Paid']);
        $this->patch(route('admin.order.update', $o), ['status' => 'Packed'])->assertSessionHasNoErrors();
        $this->patch(route('admin.order.update', $o), ['status' => 'Shipped'])->assertSessionHasNoErrors();

        $o->refresh();
        $this->assertSame('Shipped', $o->status);
        $this->assertMatchesRegularExpression('/^JP\d{10}$/', $o->tracking_number);   // format J&T

        $this->post(route('admin.order.tracking', $o), ['step' => 'transit', 'location' => 'Hub Surabaya'])->assertSessionHasNoErrors();
        $this->get(route('admin.orders'))->assertOk()->assertSee('Tambah update')->assertSee($o->tracking_number);
        $this->get(route('admin.index'))->assertOk();

        // publik (tanpa login) bisa melacak, tanpa data pribadi
        auth()->logout();
        $this->app['auth']->forgetGuards();
        $this->get(route('track', ['resi' => $o->tracking_number]))
            ->assertOk()->assertSee('Hub Surabaya')->assertSee('Paket diserahkan ke kurir')->assertSee('Surabaya')
            ->assertDontSee('Jl. Test 1')->assertDontSee('Budi');
        $this->get(route('track', ['resi' => 'JP0000000000']))->assertOk()->assertSee('Resi tidak ditemukan');

        // selesai via update "diterima"
        $this->actingAs($admin)->post(route('admin.order.tracking', $o), ['step' => 'delivered'])->assertSessionHasNoErrors();
        $this->assertSame('Completed', $o->fresh()->status);
    }

    public function test_resi_is_unique_per_courier_format()
    {
        foreach (['jne-reg' => '/^\d{16}$/', 'sicepat-reg' => '/^00\d{10}$/', 'anteraja-reg' => '/^10\d{12}$/'] as $code => $re) {
            $a = \App\Services\ShippingService::generateResi($code);
            $b = \App\Services\ShippingService::generateResi($code);
            $this->assertMatchesRegularExpression($re, $a);
            $this->assertNotSame($a, $b);
        }
    }

    public function test_otp_forgot_password_full_flow()
    {
        Mail::fake();
        $u = $this->customer();

        $this->post('/forgot-password/send-otp', ['email' => 'budi@example.test'])->assertRedirect('/');
        $otp = null;
        Mail::assertSent(\App\Mail\PasswordOtpMail::class, function ($m) use (&$otp) { $otp = $m->otp; return $m->hasTo('budi@example.test'); });
        $this->assertMatchesRegularExpression('/^\d{6}$/', $otp);

        $this->post('/forgot-password/verify-otp', ['email' => 'budi@example.test', 'otp' => $otp === '000000' ? '111111' : '000000'])->assertSessionHasErrors('otp');
        $this->post('/forgot-password/reset', ['password' => 'BaruBaru123', 'password_confirmation' => 'BaruBaru123'])->assertSessionHasErrors('otp'); // belum verifikasi

        $this->post('/forgot-password/verify-otp', ['email' => 'budi@example.test', 'otp' => $otp])->assertSessionHasNoErrors();
        $this->post('/forgot-password/reset', ['password' => 'BaruBaru123', 'password_confirmation' => 'BaruBaru123'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('BaruBaru123', $u->fresh()->password));

        // OTP sekali pakai
        $this->post('/forgot-password/verify-otp', ['email' => 'budi@example.test', 'otp' => $otp])->assertSessionHasErrors('otp');
        // email tak terdaftar: respons sama, tidak ada email
        Mail::fake();
        $this->post('/forgot-password/send-otp', ['email' => 'tidak@ada.test'])->assertRedirect('/');
        Mail::assertNothingSent();
    }

    public function test_otp_expires_and_locks_after_5_wrong_attempts()
    {
        Mail::fake();
        $this->customer();
        $this->post('/forgot-password/send-otp', ['email' => 'budi@example.test']);
        $otp = null; Mail::assertSent(\App\Mail\PasswordOtpMail::class, function ($m) use (&$otp) { $otp = $m->otp; return true; });
        $wrong = $otp === '000000' ? '111111' : '000000';
        for ($i = 0; $i < 5; $i++) { $this->post('/forgot-password/verify-otp', ['email' => 'budi@example.test', 'otp' => $wrong]); }
        $this->post('/forgot-password/verify-otp', ['email' => 'budi@example.test', 'otp' => $otp])->assertSessionHasErrors('otp'); // terkunci
    }

    private function fakeGoogle(array $data): void
    {
        $user = (new \Laravel\Socialite\Two\User)->setRaw($data['raw'])->map($data['map']);
        $provider = new class($user) {
            public function __construct(public $u) {}
            public function with($x) { return $this; }
            public function redirect() { return redirect('https://accounts.google.com/o/oauth2/auth'); }
            public function user() { return $this->u; }
        };
        \Laravel\Socialite\Facades\Socialite::clearResolvedInstance(SocialiteFactory::class);
        $this->app->instance(SocialiteFactory::class, new class($provider) implements SocialiteFactory {
            public function __construct(public $p) {}
            public function driver($driver = null) { return $this->p; }
        });
    }

    public function test_google_login_creates_and_links_accounts()
    {
        config(['services.google.client_id' => 'id', 'services.google.client_secret' => 's', 'services.google.redirect' => 'http://localhost/auth/google/callback']);

        // akun baru
        $this->fakeGoogle(['raw' => ['email_verified' => true], 'map' => ['id' => 'g-1', 'name' => 'Sari', 'email' => 'Sari@Example.test']]);
        $this->get('/auth/google')->assertRedirect();
        $this->get('/auth/google/callback')->assertRedirect(route('home'));
        $this->assertAuthenticated();
        $this->assertSame('g-1', User::where('email', 'sari@example.test')->value('google_id'));
        $this->post('/logout');

        // email lokal belum terverifikasi: ditautkan + sandi lama dicabut
        $u = User::create(['name' => 'Dodi', 'email' => 'dodi@example.test', 'password' => 'PasswordLama1']);
        $this->fakeGoogle(['raw' => ['email_verified' => true], 'map' => ['id' => 'g-2', 'name' => 'Dodi', 'email' => 'dodi@example.test']]);
        $this->get('/auth/google/callback')->assertRedirect(route('home'));
        $this->assertSame(1, User::where('email', 'dodi@example.test')->count());
        $this->assertSame('g-2', $u->fresh()->google_id);
        $this->assertFalse(Hash::check('PasswordLama1', $u->fresh()->password));
        $this->post('/logout');

        // email Google belum terverifikasi ditolak
        $this->fakeGoogle(['raw' => ['email_verified' => false], 'map' => ['id' => 'g-3', 'name' => 'Z', 'email' => 'z@example.test']]);
        $this->get('/auth/google/callback')->assertRedirect('/')->assertSessionHasErrors('identity');
        $this->assertGuest();
    }

    public function test_google_not_configured_shows_message()
    {
        config(['services.google.client_id' => null]);
        $this->get('/auth/google')->assertRedirect('/')->assertSessionHasErrors('identity');
    }

    public function test_failed_login_reopens_popup_and_login_works()
    {
        $this->customer();
        $this->from('/shop')->post('/login', ['identity' => 'budi@example.test', 'password' => 'salah'])
            ->assertRedirect('/shop')->assertSessionHas('auth_panel', 'login')->assertSessionHasErrors('identity');
        $this->post('/login', ['identity' => 'budi@example.test', 'password' => 'StrongTest123'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_admin_forbidden_for_customer()
    {
        $this->actingAs($this->customer())->get('/admin')->assertForbidden();
    }
}
