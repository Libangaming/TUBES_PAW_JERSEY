<?php

namespace Tests\Feature;

use App\Models\CustomDesignTemplate;
use App\Models\Order;
use App\Models\OrderCheckout;
use App\Models\OrderCustomDesign;
use App\Models\OrderPayment;
use App\Models\OrderProgress;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderCheckoutWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_order_can_be_paid_shipped_and_confirmed_received(): void
    {
        Storage::fake('public');
        $customer = $this->createUser();
        $admin = $this->createUser('admin');
        $product = $this->createProduct();

        $this->actingAs($customer)
            ->post(route('shop.cart.add', $product->id), ['size' => 'L', 'quantity' => 2])
            ->assertRedirect(route('shop.cart'));

        $this->get(route('shop.checkout', ['type' => 'regular']))->assertOk();
        $this->from(route('shop.checkout', ['type' => 'regular']))
            ->post(route('shop.checkout.process'), $this->checkoutData('regular'))
            ->assertRedirect();

        $order = Order::with(['checkout', 'payment', 'progress', 'items'])->firstOrFail();
        $this->assertSame('waiting_payment', $order->status);
        $this->assertSame('Customer Name', $order->checkout->recipient_name);
        $this->assertSame('full_payment', $order->payment->payment_scheme);
        $this->assertSame('menunggu_pembayaran', $order->progress->stage_code);
        $this->assertSame(2, $order->items->first()->quantity);
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertFalse(session()->has('cart'));
        $this->actingAs($customer)->get(route('shop.invoice', $order->order_code))->assertOk();
        $this->actingAs($customer)->get(route('shop.my-orders'))->assertOk();
        $this->actingAs($admin)->get(route('admin.orders'))->assertOk();

        $this->actingAs($customer)
            ->from(route('shop.invoice', $order->order_code))
            ->post(route('shop.invoice.pay', $order->order_code), [
                'payment_proof' => UploadedFile::fake()->create('payment.jpg', 10, 'image/jpeg'),
            ])
            ->assertRedirect();

        $order->refresh()->load(['payment', 'progress']);
        $this->assertSame('in_production', $order->status);
        $this->assertSame('paid_in_full', $order->payment->payment_status);
        Storage::disk('public')->assertExists($order->payment->payment_proof_path);
        $paymentProofPath = $order->payment->payment_proof_path;
        $this->actingAs($customer)
            ->from(route('shop.invoice', $order->order_code))
            ->post(route('shop.invoice.pay', $order->order_code), [
                'payment_proof' => UploadedFile::fake()->create('duplicate-payment.jpg', 10, 'image/jpeg'),
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame($paymentProofPath, $order->fresh()->payment->payment_proof_path);

        $this->actingAs($admin)
            ->from(route('admin.orders'))
            ->post(route('admin.orders.progress', $order->id), ['stage_code' => 'finishing_packing'])
            ->assertRedirect();
        $this->assertSame('ready_to_ship', $order->fresh()->status);
        $this->actingAs($admin)->get(route('admin.orders.receipt', $order->order_code))->assertOk();

        $this->actingAs($admin)
            ->from(route('admin.orders'))
            ->post(route('admin.orders.ship', $order->id), [
                'courier_name' => 'JNE',
                'tracking_number' => 'jne123456',
            ])
            ->assertRedirect();
        $order->refresh()->load(['checkout', 'progress']);
        $this->assertSame('shipped', $order->status);
        $this->assertSame('JNE', $order->checkout->courier_name);
        $this->assertSame('JNE123456', $order->checkout->tracking_number);
        $this->assertSame('pengiriman', $order->progress->stage_code);
        $this->actingAs($customer)->get(route('shop.invoice', $order->order_code))->assertOk();

        $this->actingAs($customer)
            ->from(route('shop.invoice', $order->order_code))
            ->post(route('shop.invoice.received', $order->order_code))
            ->assertRedirect();
        $this->assertSame('completed', $order->fresh()->status);
    }

    public function test_custom_order_requires_approval_before_payment_and_completes_the_full_workflow(): void
    {
        Storage::fake('public');
        $customer = $this->createUser();
        $admin = $this->createUser('admin');
        $template = CustomDesignTemplate::create([
            'code' => 'TEMPLATE-1',
            'name' => 'Classic',
            'sleeve_type' => 'Short Sleeve',
            'fit_type' => 'Regular Fit',
            'default_color' => '#800020',
            'accent_color' => '#E45742',
            'base_price' => 100000,
        ]);

        $this->actingAs($customer)
            ->post(route('shop.custom.checkout'), [
                'sport' => 'Basketball',
                'jersey_type' => 'Jersey',
                'team_name' => 'Test Team',
                'custom_design_template_id' => $template->id,
                'player_list' => UploadedFile::fake()->create('players.csv', 10, 'text/csv'),
                'custom_qty' => 10,
                'custom_description' => 'Custom order test',
            ])
            ->assertRedirect(route('shop.checkout', ['type' => 'custom']));

        $this->get(route('shop.checkout', ['type' => 'custom']))->assertOk();
        $this->from(route('shop.checkout', ['type' => 'custom']))
            ->post(route('shop.checkout.process'), array_merge($this->checkoutData('custom'), ['payment_scheme' => 'dp_50']))
            ->assertRedirect();

        $order = Order::with(['checkout', 'payment', 'progress', 'customDesign'])->firstOrFail();
        $this->assertSame('waiting_admin_approval', $order->status);
        $this->assertSame('TEST TEAM', $order->customDesign->team_name);
        $this->assertSame(10, $order->customDesign->custom_qty);
        $this->assertSame('unpaid', $order->payment->payment_status);
        Storage::disk('public')->assertExists($order->customDesign->player_list_path);
        $this->actingAs($customer)->get(route('shop.invoice', $order->order_code))->assertOk();
        $this->actingAs($admin)->get(route('admin.orders'))->assertOk();

        $this->actingAs($customer)
            ->from(route('shop.invoice', $order->order_code))
            ->post(route('shop.invoice.pay', $order->order_code), [
                'payment_proof' => UploadedFile::fake()->create('early-payment.jpg', 10, 'image/jpeg'),
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame('unpaid', $order->fresh()->payment->payment_status);

        $this->actingAs($customer)
            ->from(route('shop.invoice', $order->order_code))
            ->post(route('shop.invoice.revision', $order->order_code), ['revision_notes' => 'Tolong ubah warna'])
            ->assertRedirect();
        $order->refresh()->load('customDesign');
        $this->assertSame('revision_requested', $order->status);
        $this->assertSame('Tolong ubah warna', $order->customDesign->revision_notes);

        $this->actingAs($admin)
            ->from(route('admin.orders'))
            ->post(route('admin.orders.approve', $order->id))
            ->assertRedirect();
        $this->assertSame('waiting_payment', $order->fresh()->status);

        $this->actingAs($customer)
            ->from(route('shop.invoice', $order->order_code))
            ->post(route('shop.invoice.pay', $order->order_code), [
                'payment_proof' => UploadedFile::fake()->create('dp-payment.jpg', 10, 'image/jpeg'),
            ])
            ->assertRedirect();
        $order->refresh()->load('payment');
        $this->assertSame('dp_verified', $order->payment->payment_status);
        $this->assertSame('500000.00', $order->payment->paid_amount);

        $this->actingAs($admin)
            ->from(route('admin.orders'))
            ->post(route('admin.orders.progress', $order->id), ['stage_code' => 'sampel_disetujui'])
            ->assertRedirect();
        $this->actingAs($admin)
            ->from(route('admin.orders'))
            ->post(route('admin.orders.progress', $order->id), ['stage_code' => 'finalisasi_desain_ukuran'])
            ->assertRedirect();
        $this->assertSame('waiting_final_payment', $order->fresh()->status);

        $this->actingAs($customer)
            ->from(route('shop.invoice', $order->order_code))
            ->post(route('shop.invoice.pay', $order->order_code), [
                'payment_proof' => UploadedFile::fake()->create('final-payment.jpg', 10, 'image/jpeg'),
            ])
            ->assertRedirect();
        $order->refresh()->load('payment');
        $this->assertSame('paid_in_full', $order->payment->payment_status);

        $this->actingAs($admin)
            ->from(route('admin.orders'))
            ->post(route('admin.orders.progress', $order->id), ['stage_code' => 'printing_sublimasi'])
            ->assertRedirect();
        $this->actingAs($admin)
            ->from(route('admin.orders'))
            ->post(route('admin.orders.progress', $order->id), ['stage_code' => 'cutting'])
            ->assertRedirect();
        $this->actingAs($admin)
            ->from(route('admin.orders'))
            ->post(route('admin.orders.progress', $order->id), ['stage_code' => 'sewing'])
            ->assertRedirect();
        $this->actingAs($admin)
            ->from(route('admin.orders'))
            ->post(route('admin.orders.progress', $order->id), ['stage_code' => 'qc'])
            ->assertRedirect();
        $this->actingAs($admin)
            ->from(route('admin.orders'))
            ->post(route('admin.orders.progress', $order->id), ['stage_code' => 'finishing_packing'])
            ->assertRedirect();
        $this->assertSame('ready_to_ship', $order->fresh()->status);

        $this->actingAs($admin)
            ->from(route('admin.orders'))
            ->post(route('admin.orders.ship', $order->id), [
                'courier_name' => 'JNE',
                'tracking_number' => 'custom123',
            ])
            ->assertRedirect();
        $this->actingAs($customer)
            ->from(route('shop.invoice', $order->order_code))
            ->post(route('shop.invoice.received', $order->order_code))
            ->assertRedirect();

        $this->assertSame('completed', $order->fresh()->status);
        $this->assertSame(8, $order->fresh()->progress->stage_step);
    }

    public function test_customer_cannot_confirm_receipt_before_shipping(): void
    {
        $customer = $this->createUser();
        $order = $this->createOrder($customer, 'ready_to_ship', 'paid_in_full');

        $this->actingAs($customer)
            ->from(route('shop.invoice', $order->order_code))
            ->post(route('shop.invoice.received', $order->order_code))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('ready_to_ship', $order->fresh()->status);
    }

    public function test_admin_cannot_ship_before_order_is_ready_to_ship(): void
    {
        $admin = $this->createUser('admin');
        $order = $this->createOrder($admin, 'in_production', 'paid_in_full');

        $this->actingAs($admin)
            ->from(route('admin.orders'))
            ->post(route('admin.orders.ship', $order->id), [
                'courier_name' => 'JNE',
                'tracking_number' => 'jne123456',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('in_production', $order->fresh()->status);
    }

    public function test_cart_rejects_quantities_above_stock_and_checkout_rechecks_stock(): void
    {
        $customer = $this->createUser();
        $product = $this->createProduct(5);

        $this->actingAs($customer)
            ->from(route('shop.product', $product->id))
            ->post(route('shop.cart.add', $product->id), ['size' => 'L', 'quantity' => 6])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertFalse(session()->has('cart'));

        $this->post(route('shop.cart.add', $product->id), ['size' => 'L', 'quantity' => 3])
            ->assertRedirect(route('shop.cart'));
        $this->post(route('shop.cart.add', $product->id), ['size' => 'XL', 'quantity' => 2])
            ->assertRedirect(route('shop.cart'));
        $product->update(['stock' => 4]);

        $this->from(route('shop.checkout', ['type' => 'regular']))
            ->post(route('shop.checkout.process'), $this->checkoutData('regular'))
            ->assertRedirect()
            ->assertSessionHasErrors('cart');

        $this->assertSame(0, Order::count());
        $this->assertSame(4, $product->fresh()->stock);
        $this->assertTrue(session()->has('cart'));
    }

    public function test_cart_counts_stock_across_different_sizes_of_the_same_product(): void
    {
        $customer = $this->createUser();
        $product = $this->createProduct(5);

        $this->actingAs($customer)
            ->post(route('shop.cart.add', $product->id), ['size' => 'L', 'quantity' => 3])
            ->assertRedirect(route('shop.cart'));
        $this->post(route('shop.cart.add', $product->id), ['size' => 'XL', 'quantity' => 3])
            ->assertRedirect()
            ->assertSessionHas('error');

        $cart = session('cart');
        $this->assertCount(1, $cart);
        $this->assertSame(3, $cart[$product->id . '_L']['quantity']);
    }

    public function test_customer_can_remove_a_cart_item(): void
    {
        $customer = $this->createUser();
        $product = $this->createProduct();

        $this->actingAs($customer)
            ->post(route('shop.cart.add', $product->id), ['size' => 'L', 'quantity' => 1])
            ->assertRedirect(route('shop.cart'));
        $this->from(route('shop.cart'))
            ->delete(route('shop.cart.remove', $product->id . '_L'))
            ->assertRedirect(route('shop.cart'));

        $this->assertSame([], session('cart'));
    }

    public function test_checkout_uses_current_product_price_instead_of_stale_cart_price(): void
    {
        $customer = $this->createUser();
        $product = $this->createProduct();

        $this->actingAs($customer)
            ->post(route('shop.cart.add', $product->id), ['size' => 'L', 'quantity' => 2])
            ->assertRedirect(route('shop.cart'));
        $product->update(['price' => 120000]);

        $this->from(route('shop.checkout', ['type' => 'regular']))
            ->post(route('shop.checkout.process'), $this->checkoutData('regular'))
            ->assertRedirect();

        $order = Order::with('items')->firstOrFail();
        $this->assertEquals(240000, $order->subtotal);
        $this->assertEquals(120000, $order->items->first()->price);
    }

    public function test_deleting_an_unpaid_regular_order_restores_reserved_stock(): void
    {
        $customer = $this->createUser();
        $admin = $this->createUser('admin');
        $product = $this->createProduct();

        $this->actingAs($customer)
            ->post(route('shop.cart.add', $product->id), ['size' => 'L', 'quantity' => 2])
            ->assertRedirect(route('shop.cart'));
        $this->post(route('shop.checkout.process'), $this->checkoutData('regular'))
            ->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertSame(3, $product->fresh()->stock);

        $this->actingAs($admin)
            ->from(route('admin.orders'))
            ->delete(route('admin.orders.destroy', $order->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_regular_order_cannot_receive_a_custom_design_revision_request(): void
    {
        $customer = $this->createUser();
        $order = $this->createOrder($customer, 'waiting_payment', 'unpaid');

        $this->actingAs($customer)
            ->from(route('shop.invoice', $order->order_code))
            ->post(route('shop.invoice.revision', $order->order_code), ['revision_notes' => 'Change the design'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('waiting_payment', $order->fresh()->status);
    }

    public function test_player_template_download_returns_an_excel_archive(): void
    {
        $response = $this->get(route('shop.custom.player-template'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringStartsWith("PK\x03\x04", $response->getContent());
    }

    public function test_split_migration_rollback_restores_order_detail_data(): void
    {
        $customer = $this->createUser();
        $template = CustomDesignTemplate::create([
            'code' => 'ROLLBACK-TEMPLATE',
            'name' => 'Rollback template',
            'sleeve_type' => 'Short Sleeve',
            'fit_type' => 'Regular Fit',
            'default_color' => '#800020',
            'accent_color' => '#E45742',
            'base_price' => 100000,
        ]);
        $order = Order::create([
            'order_code' => 'ROLLBACK-ORDER',
            'user_id' => $customer->id,
            'order_type' => 'custom',
            'subtotal' => 100000,
            'shipping_cost' => 25000,
            'grand_total' => 125000,
            'status' => 'waiting_payment',
        ]);
        OrderCheckout::create([
            'order_id' => $order->id,
            'recipient_name' => 'Rollback Customer',
            'whatsapp_number' => '08123456789',
            'shipping_address' => 'Test Street',
            'courier_name' => 'JNE',
            'tracking_number' => 'JNE123',
        ]);
        OrderPayment::create([
            'order_id' => $order->id,
            'payment_method' => 'transfer',
            'payment_scheme' => 'dp_50',
            'payment_status' => 'dp_verified',
            'paid_amount' => 62500,
            'remaining_amount' => 62500,
            'payment_proof_path' => 'payment_proofs/test.jpg',
        ]);
        OrderProgress::create([
            'order_id' => $order->id,
            'stage_code' => 'buat_sampel',
            'stage_label' => 'Pembuatan Sampel',
            'stage_step' => 0,
        ]);
        OrderCustomDesign::create([
            'order_id' => $order->id,
            'custom_design_template_id' => $template->id,
            'sport' => 'Basketball',
            'jersey_type' => 'Jersey',
            'team_name' => 'Rollback Team',
            'base_color' => '#123456',
            'player_name' => 'Player',
            'player_number' => '23',
            'custom_size' => 'L',
            'custom_qty' => 1,
        ]);

        $this->assertDatabaseHas('order_payments', ['order_id' => $order->id, 'payment_status' => 'dp_verified']);
        $this->assertDatabaseHas('order_custom_designs', ['order_id' => $order->id, 'player_number' => '23']);
        $migration = require database_path('migrations/2026_12_06_000001_split_orders_into_normalized_tables.php');
        $migration->down();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'recipient_name' => 'Rollback Customer',
            'payment_method' => 'transfer',
            'payment_status' => 'dp_verified',
            'payment_proof_path' => 'payment_proofs/test.jpg',
            'custom_design_template_id' => $template->id,
            'base_color' => '#123456',
            'player_name' => 'Player',
            'player_number' => '23',
            'custom_size' => 'L',
        ]);
    }

    public function test_follow_up_migration_adds_fields_to_an_already_split_database(): void
    {
        Schema::table('order_custom_designs', function ($table) {
            $table->dropColumn(['base_color', 'player_name', 'player_number', 'custom_size']);
        });

        $migration = require database_path('migrations/2026_12_06_000002_add_legacy_design_fields.php');
        $migration->up();

        $this->assertFalse(Schema::hasColumn('order_checkouts', 'city'));
        $this->assertTrue(Schema::hasColumn('order_custom_designs', 'base_color'));
        $this->assertTrue(Schema::hasColumn('order_custom_designs', 'player_name'));
        $this->assertTrue(Schema::hasColumn('order_custom_designs', 'player_number'));
        $this->assertTrue(Schema::hasColumn('order_custom_designs', 'custom_size'));
    }

    private function createUser(string $role = 'customer'): User
    {
        return User::create([
            'name' => 'Customer Name',
            'email' => uniqid($role . '-', true) . '@example.com',
            'password' => 'password',
            'role' => $role,
        ]);
    }

    private function createProduct(int $stock = 5): Product
    {
        return Product::create([
            'sku' => uniqid('SKU-', true),
            'name' => 'Test Jersey',
            'category' => 'Jerseys',
            'price' => 100000,
            'stock' => $stock,
            'color_hex' => '#800020',
        ]);
    }

    private function checkoutData(string $type): array
    {
        return [
            'order_type' => $type,
            'recipient_name' => 'Customer Name',
            'whatsapp_number' => '08123456789',
            'shipping_address' => 'Test Street, Bandung',
            'shipping_region' => 'jawa_lainnya',
            'payment_method' => 'qris',
            'payment_scheme' => 'full_payment',
        ];
    }

    private function createOrder(User $user, string $status, string $paymentStatus): Order
    {
        $order = Order::create([
            'order_code' => uniqid('TEST-'),
            'user_id' => $user->id,
            'order_type' => 'regular',
            'subtotal' => 100000,
            'shipping_cost' => 25000,
            'grand_total' => 125000,
            'status' => $status,
        ]);

        OrderCheckout::create([
            'order_id' => $order->id,
            'recipient_name' => 'Customer Name',
            'whatsapp_number' => '08123456789',
            'shipping_address' => 'Test Street',
        ]);
        OrderPayment::create([
            'order_id' => $order->id,
            'payment_method' => 'qris',
            'payment_scheme' => 'full_payment',
            'payment_status' => $paymentStatus,
            'paid_amount' => 125000,
            'remaining_amount' => 0,
        ]);
        OrderProgress::create([
            'order_id' => $order->id,
            'stage_code' => 'finishing_packing',
            'stage_label' => 'Finishing & packing',
            'stage_step' => 7,
        ]);

        return $order;
    }
}
