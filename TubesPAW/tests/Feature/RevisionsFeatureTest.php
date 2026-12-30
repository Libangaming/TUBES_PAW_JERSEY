<?php

namespace Tests\Feature;

use App\Models\AdminActivityLog;
use App\Models\CustomDesignTemplate;
use App\Models\Order;
use App\Models\OrderCheckout;
use App\Models\OrderCustomDesign;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\OrderProgress;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RevisionsFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_rev1_rejecting_custom_order_requires_and_displays_rejection_notes(): void
    {
        $customer = $this->createUser('customer');
        $staff = $this->createUser('admin');
        $order = $this->createCustomOrder($customer, 'waiting_admin_approval');

        // Without rejection notes -> validation error
        $this->actingAs($staff)
            ->from(route('admin.orders'))
            ->post(route('admin.orders.reject', $order->id), ['rejection_notes' => ''])
            ->assertRedirect(route('admin.orders'))
            ->assertSessionHasErrors('rejection_notes');

        $this->assertSame('waiting_admin_approval', $order->fresh()->status);

        // With valid rejection notes -> saved and visible to customer & admin
        $note = 'Resolusi logo tim terlalu kecil, mohon unggah ulang format PNG/SVG minimal 1000px.';
        $this->actingAs($staff)
            ->from(route('admin.orders'))
            ->post(route('admin.orders.reject', $order->id), ['rejection_notes' => $note])
            ->assertRedirect(route('admin.orders'))
            ->assertSessionHas('success');

        $order->refresh()->load('progress');
        $this->assertSame('rejected', $order->status);
        $this->assertSame($note, $order->rejection_notes);
        $this->assertSame($note, $order->progress->notes);

        $this->actingAs($customer)
            ->get(route('shop.invoice', $order->order_code))
            ->assertOk()
            ->assertSee($note);

        $this->actingAs($staff)
            ->get(route('admin.orders'))
            ->assertOk()
            ->assertSee('Kirim Info Penolakan WA');

        $this->assertDatabaseHas('admin_activity_logs', [
            'user_id' => $staff->id,
            'action' => 'order_rejected',
            'module' => 'orders',
            'target_label' => $order->order_code,
        ]);
    }

    public function test_rev2_storefront_and_invoice_display_sample_and_production_estimates(): void
    {
        $customer = $this->createUser('customer');
        $product = $this->createProduct('Jerseys', 200000, 10);
        $order = $this->createCustomOrder($customer, 'in_production');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('ESTIMASI PENGERJAAN')
            ->assertSee('2-3 Hari Kerja');

        $this->get(route('shop.catalog', ['tab' => 'custom']))
            ->assertOk()
            ->assertSee('ESTIMASI WAKTU PENGERJAAN')
            ->assertSee('Pembuatan Sampel')
            ->assertSee('2-3 Hari Kerja');

        $this->get(route('shop.product', $product->id))
            ->assertOk()
            ->assertSee('Estimasi Proses');

        $this->actingAs($customer)
            ->get(route('shop.invoice', $order->order_code))
            ->assertOk()
            ->assertSee('2-3 Hari Kerja')
            ->assertSee('Estimasi Pengiriman');
    }

    public function test_rev3_shipping_restrictions_and_outer_island_surcharge_are_enforced(): void
    {
        Storage::fake('public');
        $customer = $this->createUser('customer');
        $staff = $this->createUser('admin');
        $product = $this->createProduct('Jerseys', 100000, 100);

        // 1. Luar negeri must be rejected
        $this->actingAs($customer)
            ->post(route('shop.cart.add', $product->id), ['size' => 'L', 'quantity' => 2])
            ->assertRedirect(route('shop.cart'));

        $this->from(route('shop.checkout', ['type' => 'regular']))
            ->post(route('shop.checkout.process'), [
                'order_type' => 'regular',
                'recipient_name' => 'Intl Buyer',
                'whatsapp_number' => '08123456789',
                'shipping_address' => 'Singapore',
                'shipping_region' => 'luar_negeri',
                'payment_method' => 'qris',
                'payment_scheme' => 'full_payment',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('shipping_region');

        // 2. Outer island (Sumatera/Bali/NTB) with > 15 pcs incurs outer + cargo surcharge
        session()->forget('cart');
        $this->actingAs($customer)
            ->post(route('shop.cart.add', $product->id), ['size' => 'L', 'quantity' => 20])
            ->assertRedirect(route('shop.cart'));

        $this->post(route('shop.checkout.process'), [
            'order_type' => 'regular',
            'recipient_name' => 'Makassar Buyer',
            'whatsapp_number' => '08123456789',
            'shipping_address' => 'Jl. Somba Opu, Makassar',
            'shipping_region' => 'kalimantan_sulawesi',
            'payment_method' => 'transfer',
            'payment_scheme' => 'full_payment',
        ])->assertRedirect();

        $order = Order::with('checkout')->latest()->firstOrFail();
        // subtotal = 2,000,000 (>=750k -> base 0), outer = 45,000, cargo (20 pcs -> 1 block) = 20,000 => 65,000
        $this->assertTrue($order->checkout->shipping_is_outer_island);
        $this->assertEquals(65000, (float) $order->checkout->shipping_surcharge);
        $this->assertEquals(65000, (float) $order->shipping_cost);
        $this->assertEquals(2065000, (float) $order->grand_total);

        // 3. NTT/Maluku/Papua rejects qty > 50
        $this->actingAs($customer)
            ->post(route('shop.cart.add', $product->id), ['size' => 'XL', 'quantity' => 55])
            ->assertRedirect(route('shop.cart'));

        $this->from(route('shop.checkout', ['type' => 'regular']))
            ->post(route('shop.checkout.process'), [
                'order_type' => 'regular',
                'recipient_name' => 'Jayapura Buyer',
                'whatsapp_number' => '08123456789',
                'shipping_address' => 'Jayapura',
                'shipping_region' => 'ntt_maluku_papua',
                'payment_method' => 'transfer',
                'payment_scheme' => 'full_payment',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('shipping_region');

        // 4. Admin cannot ship outer-island order using GoSend / GrabExpress
        $order->update(['status' => 'ready_to_ship']);
        $order->payment()->update(['payment_status' => 'paid_in_full', 'paid_amount' => $order->grand_total, 'remaining_amount' => 0]);

        $this->actingAs($staff)
            ->from(route('admin.orders'))
            ->post(route('admin.orders.ship', $order->id), [
                'courier_name' => 'GoSend / GrabExpress',
                'tracking_number' => 'GS123',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('ready_to_ship', $order->fresh()->status);
    }

    public function test_rev4_and_rev5_dashboard_date_filters_and_top_categories_work_for_owner_and_admin(): void
    {
        $owner = $this->createUser('owner');
        $staff = $this->createUser('admin');
        $customer = $this->createUser('customer');

        $jersey = $this->createProduct('Jerseys', 300000, 50);
        $hoodie = $this->createProduct('Streetwear', 450000, 50);

        // Old order (20 days ago): Streetwear x 10 pcs
        $oldOrder = $this->createRegularOrderWithItem($customer, $hoodie, 10, Carbon::now()->subDays(20), 'completed');
        // Recent order (2 days ago): Jerseys x 5 pcs
        $recentOrder = $this->createRegularOrderWithItem($customer, $jersey, 5, Carbon::now()->subDays(2), 'in_production');
        // Today order: Jerseys x 1 pc (should be the ONLY row in Transaksi Terbaru)
        $todayOrder = $this->createRegularOrderWithItem($customer, $jersey, 1, Carbon::now(), 'in_production');
        // Rejected recent order (must NOT count in top category)
        $this->createRegularOrderWithItem($customer, $hoodie, 100, Carbon::now()->subDay(), 'rejected');

        // All time -> Streetwear (10 pcs) beats Jerseys (6 pcs), rejected Hoodie ignored; Transaksi Terbaru only shows today
        $this->actingAs($owner)
            ->get(route('admin.dashboard', ['period' => 'all']))
            ->assertOk()
            ->assertSee('TRANSAKSI TERBARU (HARI INI')
            ->assertSee('Terbanyak: Streetwear (10 pcs)')
            ->assertSee('chartTopCategories')
            ->assertSee($todayOrder->order_code)
            ->assertDontSee($recentOrder->order_code)
            ->assertDontSee($oldOrder->order_code);

        // Last 7 days -> Jerseys (6 pcs) is #1; Transaksi Terbaru still only shows today
        $this->actingAs($staff)
            ->get(route('admin.dashboard', ['period' => '7d']))
            ->assertOk()
            ->assertSee('7 Hari Terakhir')
            ->assertSee('Terbanyak: Jerseys (6 pcs)')
            ->assertSee($todayOrder->order_code)
            ->assertDontSee($recentOrder->order_code)
            ->assertDontSee($oldOrder->order_code)
            ->assertDontSee('TOTAL DANA MASUK')
            ->assertDontSee('chartTotalBuyers');

        // Custom date range covering only oldOrder -> stats/categories reflect range, Transaksi Terbaru still only shows today
        $start = Carbon::now()->subDays(25)->format('Y-m-d');
        $end = Carbon::now()->subDays(15)->format('Y-m-d');
        $this->actingAs($owner)
            ->get(route('admin.dashboard', ['start_date' => $start, 'end_date' => $end]))
            ->assertOk()
            ->assertSee('Terbanyak: Streetwear (10 pcs)')
            ->assertSee($todayOrder->order_code)
            ->assertDontSee($recentOrder->order_code)
            ->assertDontSee($oldOrder->order_code);
    }

    public function test_rev7_admin_activity_logs_record_actions_and_are_owner_only(): void
    {
        $owner = $this->createUser('owner');
        $staff = $this->createUser('admin');
        $customer = $this->createUser('customer');
        $product = $this->createProduct('Accessories', 95000, 10);

        // Staff logs in -> logged
        $this->post(route('login.post'), [
            'email' => $staff->email,
            'password' => 'password123',
        ])->assertRedirect(route('admin.orders'));

        // Staff updates stock -> logged
        $this->actingAs($staff)
            ->put(route('admin.products.stock', $product->id), ['stock' => 25])
            ->assertRedirect();

        $this->assertDatabaseHas('admin_activity_logs', [
            'user_id' => $staff->id,
            'action' => 'login',
            'module' => 'auth',
        ]);
        $this->assertDatabaseHas('admin_activity_logs', [
            'user_id' => $staff->id,
            'action' => 'product_stock_updated',
            'module' => 'products',
            'target_label' => $product->sku,
        ]);

        // Owner can view & filter logs
        $this->actingAs($owner)
            ->get(route('admin.activity-logs', ['module' => 'products']))
            ->assertOk()
            ->assertSee($product->sku)
            ->assertSee($staff->name);

        // Owner dashboard also shows preview
        $this->actingAs($owner)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('LOG AKTIVITAS ADMIN TERBARU');

        // Staff & customer forbidden
        $this->actingAs($staff)->get(route('admin.activity-logs'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.activity-logs'))->assertForbidden();
    }

    public function test_rev8_product_with_order_history_uses_disable_toggle_and_preserves_history(): void
    {
        $owner = $this->createUser('owner');
        $customer = $this->createUser('customer');

        $orderedProduct = $this->createProduct('Jerseys', 300000, 15, 'Ordered Jersey');
        $unusedProduct = $this->createProduct('Accessories', 75000, 15, 'Unused Bottle');

        $order = $this->createRegularOrderWithItem($customer, $orderedProduct, 2, Carbon::now(), 'completed');

        // Admin products page shows Disable (not Delete) for ordered product, and Delete for unused product
        $this->actingAs($owner)
            ->get(route('admin.products'))
            ->assertOk()
            ->assertSee(route('admin.products.toggle-status', $orderedProduct->id))
            ->assertSee('Disable')
            ->assertSee(route('admin.products.destroy', $unusedProduct->id));

        // Disable ordered product
        $this->actingAs($owner)
            ->from(route('admin.products'))
            ->patch(route('admin.products.toggle-status', $orderedProduct->id))
            ->assertRedirect(route('admin.products'))
            ->assertSessionHas('success');

        $this->assertFalse($orderedProduct->fresh()->is_active);
        session()->forget('success');

        // Hidden from storefront catalog and home
        $this->get(route('shop.catalog'))
            ->assertOk()
            ->assertDontSee('Ordered Jersey')
            ->assertSee('Unused Bottle');

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Ordered Jersey');

        // Blocked from adding to cart
        $this->actingAs($customer)
            ->from(route('shop.product', $orderedProduct->id))
            ->post(route('shop.cart.add', $orderedProduct->id), ['size' => 'L', 'quantity' => 1])
            ->assertRedirect()
            ->assertSessionHas('error');

        // Historical order & invoice still preserve product details
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'product_id' => $orderedProduct->id]);
        $this->actingAs($customer)
            ->get(route('shop.invoice', $order->order_code))
            ->assertOk()
            ->assertSee('Ordered Jersey');

        // Re-enable product
        $this->actingAs($owner)
            ->patch(route('admin.products.toggle-status', $orderedProduct->id))
            ->assertRedirect();
        $this->assertTrue($orderedProduct->fresh()->is_active);

        $this->get(route('shop.catalog'))
            ->assertOk()
            ->assertSee('Ordered Jersey');

        // Unused product can still be deleted
        $this->actingAs($owner)
            ->delete(route('admin.products.destroy', $unusedProduct->id))
            ->assertRedirect();
        $this->assertDatabaseMissing('products', ['id' => $unusedProduct->id]);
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

    private function createProduct(string $category, int $price, int $stock, ?string $name = null): Product
    {
        return Product::create([
            'sku' => 'SKU-' . strtoupper(substr(uniqid(), -6)),
            'name' => $name ?? ('Product ' . uniqid()),
            'category' => $category,
            'price' => $price,
            'stock' => $stock,
            'is_active' => true,
            'color_hex' => '#800020',
        ]);
    }

    private function createCustomOrder(User $customer, string $status): Order
    {
        $template = CustomDesignTemplate::create([
            'code' => 'TPL-' . strtoupper(substr(uniqid(), -5)),
            'name' => 'Pro Classic',
            'sleeve_type' => 'Short Sleeve',
            'fit_type' => 'Regular Fit',
            'default_color' => '#800020',
            'accent_color' => '#E45742',
            'base_price' => 400000,
        ]);

        $order = Order::create([
            'order_code' => 'HTC-' . random_int(100000, 999999),
            'user_id' => $customer->id,
            'order_type' => 'custom',
            'subtotal' => 2000000,
            'shipping_cost' => 0,
            'grand_total' => 2000000,
            'status' => $status,
        ]);

        OrderCheckout::create([
            'order_id' => $order->id,
            'recipient_name' => $customer->name,
            'whatsapp_number' => '081234567890',
            'shipping_address' => 'Jl. Bandung',
            'shipping_region' => 'jawa_barat',
            'shipping_is_outer_island' => false,
            'shipping_surcharge' => 0,
            'shipping_estimate' => '1-2 Hari Kerja',
        ]);

        OrderPayment::create([
            'order_id' => $order->id,
            'payment_method' => 'transfer',
            'payment_scheme' => 'dp_50',
            'payment_status' => $status === 'waiting_admin_approval' ? 'unpaid' : 'dp_verified',
            'paid_amount' => $status === 'waiting_admin_approval' ? 0 : 1000000,
            'remaining_amount' => $status === 'waiting_admin_approval' ? 1000000 : 1000000,
        ]);

        OrderProgress::create([
            'order_id' => $order->id,
            'stage_code' => $status === 'waiting_admin_approval' ? 'menunggu_approval' : 'buat_sampel',
            'stage_label' => $status === 'waiting_admin_approval' ? 'Menunggu Approval Desain' : 'Pembuatan Sampel',
            'stage_step' => 0,
        ]);

        OrderCustomDesign::create([
            'order_id' => $order->id,
            'custom_design_template_id' => $template->id,
            'sport' => 'Basketball',
            'jersey_type' => 'Pro Game Jersey',
            'team_name' => 'BANDUNG BALLERS',
            'custom_qty' => 5,
        ]);

        return $order;
    }

    private function createRegularOrderWithItem(User $customer, Product $product, int $qty, Carbon $createdAt, string $status): Order
    {
        $subtotal = (float) $product->price * $qty;
        $order = Order::create([
            'order_code' => 'HTC-' . random_int(100000, 999999),
            'user_id' => $customer->id,
            'order_type' => 'regular',
            'subtotal' => $subtotal,
            'shipping_cost' => 0,
            'grand_total' => $subtotal,
            'status' => $status,
        ]);
        $order->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();

        OrderCheckout::create([
            'order_id' => $order->id,
            'recipient_name' => $customer->name,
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
            'payment_status' => $status === 'rejected' ? 'unpaid' : 'paid_in_full',
            'paid_amount' => $status === 'rejected' ? 0 : $subtotal,
            'remaining_amount' => $status === 'rejected' ? $subtotal : 0,
        ]);

        OrderProgress::create([
            'order_id' => $order->id,
            'stage_code' => $status === 'completed' ? 'pengiriman' : ($status === 'rejected' ? 'ditolak' : 'finishing_packing'),
            'stage_label' => $status === 'completed' ? '8. Pengiriman (Selesai)' : ($status === 'rejected' ? 'Pesanan Ditolak' : '7. Finishing & packing'),
            'stage_step' => $status === 'completed' ? 8 : 7,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'size' => 'L',
            'quantity' => $qty,
            'price' => $product->price,
        ]);

        return $order;
    }
}
