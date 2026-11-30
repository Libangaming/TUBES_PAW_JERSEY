<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCompleteShippedOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_complete_an_order_after_it_has_been_shipped(): void
    {
        $admin = $this->createAdmin();
        $order = $this->createOrder($admin, 'shipped');

        $response = $this->actingAs($admin)->from(route('admin.orders'))
            ->post(route('admin.orders.complete', $order->id));

        $response->assertRedirect(route('admin.orders'));
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'completed']);
    }

    public function test_admin_cannot_complete_an_order_before_it_has_been_shipped(): void
    {
        $admin = $this->createAdmin();
        $order = $this->createOrder($admin, 'ready_to_ship');

        $response = $this->actingAs($admin)->from(route('admin.orders'))
            ->post(route('admin.orders.complete', $order->id));

        $response->assertRedirect(route('admin.orders'));
        $response->assertSessionHas('error', 'Pesanan hanya dapat diselesaikan setelah dikirim.');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'ready_to_ship']);
    }

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);
    }

    private function createOrder(User $admin, string $status): Order
    {
        return Order::create([
            'order_code' => 'TEST-' . strtoupper($status),
            'user_id' => $admin->id,
            'recipient_name' => 'Customer',
            'whatsapp_number' => '08123456789',
            'shipping_address' => 'Jl. Contoh',
            'city' => 'Bandung',
            'subtotal' => 100000,
            'grand_total' => 100000,
            'status' => $status,
        ]);
    }
}
