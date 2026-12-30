<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderCheckout;
use App\Models\OrderPayment;
use App\Models\OrderProgress;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EcommercePolishTest extends TestCase
{
    use RefreshDatabase;

    public function test_app_timezone_is_asia_jakarta(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
    }

    public function test_cart_update_enforces_stock_and_disabled_product_and_syncs_live_price(): void
    {
        $customer = $this->createUser('customer');
        $product = Product::create([
            'sku' => 'SKU-POL-1',
            'name' => 'Polish Jersey',
            'category' => 'Jerseys',
            'price' => 200000,
            'stock' => 5,
            'is_active' => true,
            'color_hex' => '#800020',
        ]);

        // Add L x2 and M x1 (= 3 total)
        $this->actingAs($customer)
            ->post(route('shop.cart.add', $product->id), ['size' => 'L', 'quantity' => 2])
            ->assertRedirect(route('shop.cart'));
        $this->post(route('shop.cart.add', $product->id), ['size' => 'M', 'quantity' => 1])
            ->assertRedirect(route('shop.cart'));

        // Update L to 5 (total across sizes would be 6 > 5) -> rejected
        $this->from(route('shop.cart'))
            ->patch(route('shop.cart.update', $product->id . '_L'), ['quantity' => 5])
            ->assertRedirect(route('shop.cart'))
            ->assertSessionHas('error');

        // Update L to 4 (total across sizes = 5) -> succeeds
        $this->from(route('shop.cart'))
            ->patch(route('shop.cart.update', $product->id . '_L'), ['quantity' => 4])
            ->assertRedirect(route('shop.cart'))
            ->assertSessionHas('success');

        // Product price changes -> cart shows live price (250.000)
        $product->update(['price' => 250000]);
        $this->get(route('shop.cart'))
            ->assertOk()
            ->assertSee('250.000')
            ->assertSee('1.250.000');

        // Product disabled -> checkout redirects back to cart with error, and update blocked
        $product->update(['is_active' => false]);
        $this->get(route('shop.checkout', ['type' => 'regular']))
            ->assertRedirect(route('shop.cart'))
            ->assertSessionHas('error');

        $this->from(route('shop.cart'))
            ->patch(route('shop.cart.update', $product->id . '_L'), ['quantity' => 1])
            ->assertRedirect(route('shop.cart'))
            ->assertSessionHas('error');
    }

    public function test_out_of_stock_product_shows_warning_and_blocks_add_to_cart(): void
    {
        $customer = $this->createUser('customer');
        $product = Product::create([
            'sku' => 'SKU-EMPTY',
            'name' => 'Empty Jersey',
            'category' => 'Jerseys',
            'price' => 200000,
            'stock' => 0,
            'is_active' => true,
            'color_hex' => '#800020',
        ]);

        $this->get(route('shop.product', $product->id))
            ->assertOk()
            ->assertSee('Stok Habis');

        $this->actingAs($customer)
            ->from(route('shop.product', $product->id))
            ->post(route('shop.cart.add', $product->id), ['size' => 'L', 'quantity' => 1])
            ->assertRedirect(route('shop.product', $product->id))
            ->assertSessionHas('error');
    }

    public function test_my_orders_filters_by_stage_and_searches_by_code(): void
    {
        $customer = $this->createUser('customer');
        $waiting = $this->createOrder($customer, 'HTC-WAIT01', 'waiting_payment', Carbon::now());
        $done = $this->createOrder($customer, 'HTC-DONE02', 'completed', Carbon::now()->subDay());

        $this->actingAs($customer)
            ->get(route('shop.my-orders', ['stage' => 'completed']))
            ->assertOk()
            ->assertSee($done->order_code)
            ->assertDontSee($waiting->order_code);

        $this->actingAs($customer)
            ->get(route('shop.my-orders', ['search' => 'WAIT01']))
            ->assertOk()
            ->assertSee($waiting->order_code)
            ->assertDontSee($done->order_code);
    }

    public function test_sales_report_normalizes_reversed_date_range(): void
    {
        $owner = $this->createUser('owner');
        $order = $this->createOrder($owner, 'HTC-RPT01', 'completed', Carbon::now()->subDays(5));
        $order->payment()->update(['payment_status' => 'paid_in_full', 'paid_amount' => 100000, 'remaining_amount' => 0]);

        $this->actingAs($owner)
            ->get(route('admin.reports', [
                'start_date' => Carbon::now()->format('Y-m-d'),
                'end_date' => Carbon::now()->subDays(10)->format('Y-m-d'),
            ]))
            ->assertOk()
            ->assertSee($order->order_code);
    }

    public function test_unknown_route_renders_branded_404_page(): void
    {
        $this->get('/halaman-yang-tidak-ada-12345')
            ->assertNotFound()
            ->assertSee('HALAMAN TIDAK DITEMUKAN')
            ->assertSee('Kembali ke Beranda');
    }

    private function createUser(string $role): User
    {
        return User::create([
            'name' => ucfirst($role) . ' ' . uniqid(),
            'email' => $role . '-' . uniqid() . '@example.com',
            'password' => 'password123',
            'role' => $role,
            'whatsapp_number' => '081234567890',
        ]);
    }

    private function createOrder(User $user, string $code, string $status, Carbon $createdAt): Order
    {
        $order = Order::create([
            'order_code' => $code,
            'user_id' => $user->id,
            'order_type' => 'regular',
            'subtotal' => 100000,
            'shipping_cost' => 0,
            'grand_total' => 100000,
            'status' => $status,
        ]);
        $order->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();

        OrderCheckout::create([
            'order_id' => $order->id,
            'recipient_name' => $user->name,
            'whatsapp_number' => '081234567890',
            'shipping_address' => 'Bandung',
            'shipping_region' => 'jawa_barat',
            'shipping_is_outer_island' => false,
            'shipping_surcharge' => 0,
            'shipping_estimate' => '1-2 Hari Kerja',
        ]);

        OrderPayment::create([
            'order_id' => $order->id,
            'payment_method' => 'qris',
            'payment_scheme' => 'full_payment',
            'payment_status' => $status === 'completed' ? 'paid_in_full' : 'unpaid',
            'paid_amount' => $status === 'completed' ? 100000 : 0,
            'remaining_amount' => $status === 'completed' ? 0 : 100000,
        ]);

        OrderProgress::create([
            'order_id' => $order->id,
            'stage_code' => $status === 'completed' ? 'pengiriman' : 'menunggu_pembayaran',
            'stage_label' => $status === 'completed' ? '8. Pengiriman (Selesai)' : 'Menunggu Pembayaran',
            'stage_step' => $status === 'completed' ? 8 : 0,
        ]);

        return $order;
    }
}
