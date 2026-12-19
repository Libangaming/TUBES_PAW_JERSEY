<?php

namespace Tests\Feature;

use App\Models\CustomDesignTemplate;
use App\Models\Order;
use App\Models\OrderCustomDesign;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminRolesManagementAndSortingTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_and_staff_have_different_admin_access(): void
    {
        $owner = $this->createUser('owner');
        $staff = $this->createUser('admin');
        $customer = $this->createUser('customer');

        $this->actingAs($owner)->get(route('admin.dashboard'))->assertOk()->assertSee('chartTotalBuyers');
        $this->actingAs($owner)->get(route('admin.templates'))->assertOk();
        $this->actingAs($owner)->get(route('admin.users'))->assertOk();
        $this->actingAs($owner)->get(route('admin.reports'))->assertOk();

        $this->actingAs($staff)->get(route('admin.orders'))->assertOk();
        $this->actingAs($staff)->get(route('admin.products'))->assertOk();
        $this->actingAs($staff)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('PESANAN SELESAI')
            ->assertDontSee('chartTotalBuyers')
            ->assertDontSee('TOTAL DANA MASUK');
        $this->actingAs($staff)->get(route('admin.reports'))->assertOk();
        $this->actingAs($staff)->get(route('admin.templates'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.users'))->assertForbidden();

        $this->actingAs($customer)->get(route('admin.orders'))->assertForbidden();
    }

    public function test_staff_login_redirects_to_orders_workspace(): void
    {
        $staff = $this->createUser('admin');

        $this->post(route('login.post'), [
            'email' => $staff->email,
            'password' => 'password123',
        ])->assertRedirect(route('admin.orders'));
    }

    public function test_owner_login_redirects_to_dashboard(): void
    {
        $owner = $this->createUser('owner');

        $this->post(route('login.post'), [
            'email' => $owner->email,
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_owner_can_create_update_and_delete_custom_templates(): void
    {
        $owner = $this->createUser('owner');
        $this->actingAs($owner)
            ->post(route('admin.templates.store'), $this->templateData())
            ->assertRedirect()
            ->assertSessionHas('success');

        $template = CustomDesignTemplate::where('code', 'TPL-TEST')->firstOrFail();
        $this->actingAs($owner)
            ->put(route('admin.templates.update', $template->id), $this->templateData([
                'name' => 'Updated Court',
                'base_price' => 475000,
            ]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('custom_design_templates', [
            'id' => $template->id,
            'name' => 'Updated Court',
            'base_price' => 475000,
        ]);

        $this->actingAs($owner)
            ->delete(route('admin.templates.destroy', $template->id))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('custom_design_templates', ['id' => $template->id]);
    }

    public function test_staff_can_update_stock_but_cannot_manage_product_catalog(): void
    {
        $staff = $this->createUser('admin');
        $product = $this->createProduct('SKU-STOCK', 'Stock Jersey', 150000);

        $this->actingAs($staff)
            ->post(route('admin.products.store'), [])
            ->assertForbidden();
        $this->actingAs($staff)
            ->put(route('admin.products.update', $product->id), [])
            ->assertForbidden();
        $this->actingAs($staff)
            ->delete(route('admin.products.destroy', $product->id))
            ->assertForbidden();

        $this->actingAs($staff)
            ->put(route('admin.products.stock', $product->id), ['stock' => 6])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 6,
            'price' => 150000,
            'name' => 'Stock Jersey',
        ]);
    }

    public function test_template_used_by_an_order_cannot_be_deleted(): void
    {
        $owner = $this->createUser('owner');
        $template = CustomDesignTemplate::create($this->templateData());
        $order = $this->createOrder($owner, 'TPL-ORDER', 100000);
        OrderCustomDesign::create([
            'order_id' => $order->id,
            'custom_design_template_id' => $template->id,
            'sport' => 'Basketball',
            'jersey_type' => 'Game Jersey',
            'team_name' => 'Test Team',
            'custom_qty' => 10,
        ]);

        $this->actingAs($owner)
            ->from(route('admin.templates'))
            ->delete(route('admin.templates.destroy', $template->id))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('custom_design_templates', ['id' => $template->id]);
    }

    public function test_owner_can_manage_users_without_deleting_owner_or_order_history(): void
    {
        $owner = $this->createUser('owner');

        $this->actingAs($owner)
            ->post(route('admin.users.store'), [
                'name' => 'New Staff',
                'email' => 'new-staff@example.com',
                'role' => 'admin',
                'whatsapp_number' => '08123456789',
                'address' => 'Bandung',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $staff = User::where('email', 'new-staff@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('password123', $staff->password));

        $this->actingAs($owner)
            ->put(route('admin.users.update', $staff->id), [
                'name' => 'Updated Staff',
                'email' => $staff->email,
                'role' => 'customer',
                'whatsapp_number' => '08123456789',
                'address' => 'Jakarta',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseHas('users', ['id' => $staff->id, 'name' => 'Updated Staff', 'role' => 'customer']);

        $customerWithHistory = $this->createUser('customer');
        $this->createOrder($customerWithHistory, 'USER-ORDER', 125000);

        $this->actingAs($owner)
            ->delete(route('admin.users.destroy', $customerWithHistory->id))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $customerWithHistory->id]);

        $this->actingAs($owner)
            ->delete(route('admin.users.destroy', $staff->id))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $staff->id]);

        $this->actingAs($owner)
            ->delete(route('admin.users.destroy', $owner->id))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $owner->id, 'role' => 'owner']);
    }

    public function test_catalog_and_admin_lists_apply_whitelisted_sorting(): void
    {
        $owner = $this->createUser('owner');
        $staff = $this->createUser('admin');
        $this->createProduct('SKU-HIGH', 'Zebra Jersey', 300000);
        $this->createProduct('SKU-LOW', 'Alpha Jersey', 100000);

        $this->get(route('shop.catalog', ['sort' => 'price_asc']))
            ->assertOk()
            ->assertSeeInOrder(['Alpha Jersey', 'Zebra Jersey']);

        $this->actingAs($staff)->get(route('admin.products', ['sort' => 'price_asc']))
            ->assertOk()
            ->assertSeeInOrder(['Alpha Jersey', 'Zebra Jersey']);

        $this->createOrder($owner, 'ORDER-HIGH', 300000);
        $this->createOrder($owner, 'ORDER-LOW', 100000);
        $this->actingAs($staff)->get(route('admin.orders', ['sort' => 'total_asc']))
            ->assertOk()
            ->assertSeeInOrder(['ORDER-LOW', 'ORDER-HIGH']);

        $this->actingAs($staff)->get(route('admin.products', ['sort' => 'name;drop table users']))
            ->assertOk();
    }

    private function createUser(string $role): User
    {
        static $counter = 0;
        $counter++;

        return User::create([
            'name' => ucfirst($role) . ' User',
            'email' => $role . $counter . '@example.com',
            'password' => 'password123',
            'role' => $role,
        ]);
    }

    private function templateData(array $overrides = []): array
    {
        return array_merge([
            'code' => 'TPL-TEST',
            'name' => 'Classic Court',
            'sleeve_type' => 'Short Sleeve',
            'fit_type' => 'Regular Fit',
            'default_color' => '#800020',
            'accent_color' => '#E45742',
            'base_price' => 425000,
            'description' => 'Test template',
        ], $overrides);
    }

    private function createProduct(string $sku, string $name, int $price): Product
    {
        return Product::create([
            'sku' => $sku,
            'name' => $name,
            'category' => 'Jerseys',
            'price' => $price,
            'stock' => 10,
            'color_hex' => '#800020',
        ]);
    }

    private function createOrder(User $user, string $code, int $total): Order
    {
        return Order::create([
            'order_code' => $code,
            'user_id' => $user->id,
            'order_type' => 'regular',
            'subtotal' => $total,
            'shipping_cost' => 0,
            'grand_total' => $total,
            'status' => 'waiting_payment',
        ]);
    }
}
