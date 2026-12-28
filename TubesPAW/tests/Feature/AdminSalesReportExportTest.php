<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderCheckout;
use App\Models\OrderPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSalesReportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_report_downloads_as_excel_compatible_csv(): void
    {
        $owner = User::create([
            'name' => 'Pemilik',
            'email' => 'owner@example.com',
            'password' => 'password',
            'role' => 'owner',
        ]);

        $order = Order::create([
            'order_code' => 'TEST-ORDER-001',
            'user_id' => $owner->id,
            'order_type' => 'regular',
            'subtotal' => 100000,
            'grand_total' => 100000,
            'status' => 'completed',
        ]);

        OrderCheckout::create([
            'order_id' => $order->id,
            'recipient_name' => 'Customer',
            'whatsapp_number' => '08123456789',
            'shipping_address' => 'Jl. Contoh',
        ]);

        OrderPayment::create([
            'order_id' => $order->id,
            'payment_method' => 'transfer',
            'payment_scheme' => 'full_payment',
            'payment_status' => 'paid_in_full',
            'paid_amount' => 100000,
            'remaining_amount' => 0,
        ]);

        $response = $this->actingAs($owner)->get(route('admin.reports', ['export' => 'excel']));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $response->assertHeader('content-disposition', 'attachment; filename=Laporan_Penjualan_HoopsThreads_' . date('Ymd') . '.csv');

        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('TEST-ORDER-001', $csv);
        $this->assertStringContainsString('Customer', $csv);
    }

    public function test_staff_can_access_sales_report_and_exports_while_customer_is_forbidden(): void
    {
        $staff = User::create([
            'name' => 'Staf',
            'email' => 'staff@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $customer = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => 'password',
            'role' => 'customer',
        ]);

        $this->actingAs($staff)->get(route('admin.reports'))->assertOk();
        $this->actingAs($staff)->get(route('admin.reports', ['export' => 'excel']))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->actingAs($staff)->get(route('admin.reports', ['export' => 'pdf']))->assertOk();

        $this->actingAs($customer)->get(route('admin.reports'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.reports', ['export' => 'excel']))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.reports', ['export' => 'pdf']))->assertForbidden();
    }
}
