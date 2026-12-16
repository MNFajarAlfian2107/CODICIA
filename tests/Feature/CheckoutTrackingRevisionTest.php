<?php

namespace Tests\Feature;

use App\Models\{Order, Product, ShipmentEvent, User};
use App\Services\{RajaOngkirService, ShipmentProgress};
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckoutTrackingRevisionTest extends TestCase
{
    public function test_ajax_cart_keeps_customer_on_page_and_returns_count(): void
    {
        $this->seedStore();
        $product = Product::where('slug', 'void-signal-tee')->firstOrFail();
        $this->postJson(route('cart.add', $product), ['size' => 'L', 'qty' => 1])
            ->assertOk()->assertJson(['count' => 1]);
        $this->postJson(route('cart.add', $product), ['size' => 'L', 'qty' => 2])
            ->assertOk()->assertJson(['count' => 3]);
        $this->post(route('cart.add', $product), ['size' => 'L', 'qty' => 1])
            ->assertRedirect(route('products.show', $product));
    }

    public function test_destination_results_distinguish_village_and_filter_city(): void
    {
        config(['rajaongkir.api_key' => 'fake-test-only', 'cache.default' => 'array']);
        $row = fn ($id, $village, $district, $city, $zip) => ['id' => $id, 'subdistrict_name' => $village,
            'district_name' => $district, 'city_name' => $city, 'province_name' => 'JAWA TIMUR', 'zip_code' => $zip];
        Http::fake(['*' => Http::response(['data' => [
            $row(1, 'PRAMBON', 'PRAMBON', 'NGANJUK', '64484'),
            $row(2, 'TANJUNGTANI', 'PRAMBON', 'NGANJUK', '64484'),
            $row(3, 'PRAMBON', 'PRAMBON', 'SIDOARJO', '61264'),
            $row(4, 'PRAMBON', 'PRAMBON', 'NGANJUK', '64484'),
            $row(5, 'LAIN', 'DAGANGAN', 'MADIUN', '63172'),
        ]])]);
        $this->assertCount(3, RajaOngkirService::checkoutDestinations('prambon'));
        $items = RajaOngkirService::checkoutDestinations('prambon nganjuk');
        $this->assertCount(2, $items);
        $this->assertSame('Nganjuk', $items[0]['city']);
        $this->assertSame('64484', $items[0]['postal_code']);
        $this->assertNotSame($items[0]['label'], $items[1]['label']);
    }

    public function test_payment_is_not_delivery_and_shipping_steps_follow_status(): void
    {
        $order = (new Order)->setRawAttributes(['status' => 'Paid', 'payment_status' => 'Paid', 'eta' => '2 day hari']);
        $event = fn ($code, $title) => (new ShipmentEvent)->setRawAttributes(['code' => $code, 'title' => $title, 'occurred_at' => now()->toDateTimeString()]);
        $paid = $event('paid', 'Pembayaran diterima');
        $order->setRelation('events', collect([$paid]));
        $this->assertSame(0, ShipmentProgress::summary($order)['stage']);
        $this->assertSame('2 hari setelah paket dikirim', ShipmentProgress::summary($order)['eta']);
        $order->status = 'Packed';
        $this->assertSame(1, ShipmentProgress::summary($order)['stage']);
        $order->status = 'Shipped';
        $order->shipped_at = now();
        $this->assertSame(2, ShipmentProgress::summary($order)['stage']);
        $order->setRelation('events', collect([$event('transit', 'Dalam perjalanan'), $paid]));
        $this->assertSame(3, ShipmentProgress::summary($order)['stage']);
        $order->setRelation('events', collect([$event('out_for_delivery', 'Sedang diantar'), $paid]));
        $this->assertSame(4, ShipmentProgress::summary($order)['stage']);
        $this->assertSame('Diperkirakan tiba hari ini', ShipmentProgress::summary($order)['eta']);
        $order->status = 'Completed';
        $order->delivered_at = now();
        $this->assertSame(5, ShipmentProgress::summary($order)['stage']);
        $this->assertStringContainsString('Diterima pada', ShipmentProgress::summary($order)['eta']);
    }
}
