<?php

namespace Tests\Feature;

use App\Models\CustomDesignTemplate;
use App\Models\Order;
use App\Models\OrderCustomDesign;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\OrderProgress;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\HoopsThreadsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAndSeederComplianceTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_blocks_owner_and_staff_accounts(): void
    {
        Mail::fake();

        $owner = User::create([
            'name' => 'Pemilik',
            'email' => 'owner@example.com',
            'password' => 'password123',
            'role' => 'owner',
        ]);

        $staff = User::create([
            'name' => 'Staf',
            'email' => 'staff@example.com',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        foreach ([$owner, $staff] as $user) {
            $this->from(route('password.request'))
                ->post(route('password.email'), ['email' => $user->email])
                ->assertRedirect(route('password.request'))
                ->assertSessionHasErrors('email');

            $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        }

        Mail::assertNothingSent();
    }

    public function test_forgot_password_for_customer_does_not_expose_token_in_redirect(): void
    {
        Mail::fake();

        $customer = User::create([
            'name' => 'Customer Demo',
            'email' => 'customer@example.com',
            'password' => 'password123',
            'role' => 'customer',
        ]);

        $response = $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $customer->email]);

        $response->assertRedirect(route('password.request'));
        $response->assertSessionHas('success');
        $this->assertStringNotContainsString('reset-password', (string) $response->headers->get('Location'));
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $customer->email]);
    }

    public function test_seeder_populates_demo_orders_and_is_idempotent(): void
    {
        Storage::fake('public');

        $this->seed(HoopsThreadsSeeder::class);

        $this->assertSame(5, User::count());
        $this->assertSame(14, Product::count());
        $this->assertSame(6, CustomDesignTemplate::count());
        $this->assertSame(8, Order::count());
        $this->assertGreaterThan(0, OrderItem::count());
        $this->assertSame(4, OrderCustomDesign::count());
        $this->assertSame(8, OrderPayment::count());
        $this->assertSame(8, OrderProgress::count());

        $firstItemCount = OrderItem::count();

        // Running seeder a second time must not duplicate records
        $this->seed(HoopsThreadsSeeder::class);

        $this->assertSame(5, User::count());
        $this->assertSame(14, Product::count());
        $this->assertSame(6, CustomDesignTemplate::count());
        $this->assertSame(8, Order::count());
        $this->assertSame($firstItemCount, OrderItem::count());
        $this->assertSame(4, OrderCustomDesign::count());
    }
}
