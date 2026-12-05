<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Meal;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\DemoMenuSeeder;
use Database\Seeders\DemoUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_order_pages(): void
    {
        $this->get(route('orders.index'))->assertRedirect(route('login'));
        $this->get(route('admin.orders.index'))->assertRedirect(route('login'));
    }

    public function test_customers_see_their_own_orders_and_cannot_manage_orders(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $otherCustomer = User::factory()->create(['role' => 'customer']);
        $this->createOrder($customer, 'Saved Chicken Meal');
        $otherOrder = $this->createOrder($otherCustomer, 'Private Salad Meal');

        $this->actingAs($customer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Saved Chicken Meal')
            ->assertSee('Cash on delivery')
            ->assertDontSee('Private Salad Meal');

        $this->get(route('admin.orders.index'))->assertForbidden();
        $this->patch(route('admin.orders.updateStatus', $otherOrder), ['status' => Order::STATUS_COMPLETED])
            ->assertForbidden();

        $this->assertSame(Order::STATUS_PENDING, $otherOrder->fresh()->status);
    }

    public function test_admins_can_change_only_the_status_to_an_allowed_value(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = $this->createOrder(User::factory()->create(), 'Saved Burger Meal');
        $otherOrder = $this->createOrder(User::factory()->create(), 'Another Customer Meal');

        $this->actingAs($admin)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('Saved Burger Meal')
            ->assertSee('Another Customer Meal');
        $this->get(route('orders.index'))->assertForbidden();

        $this->assertSame(['Pending', 'Preparing', 'Completed', 'Cancelled'], Order::STATUSES);

        $this->from(route('admin.orders.index'))
            ->patch(route('admin.orders.updateStatus', $order), ['status' => 'Shipped'])
            ->assertRedirect(route('admin.orders.index'))
            ->assertSessionHasErrors('status');

        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);

        $this->patch(route('admin.orders.updateStatus', $order), [
            'status' => Order::STATUS_PREPARING,
            'total_amount' => '0.01',
        ])->assertRedirect(route('admin.orders.index'));

        $order->refresh();
        $this->assertSame(Order::STATUS_PREPARING, $order->status);
        $this->assertSame('24.00', $order->total_amount);
        $this->assertSame(Order::STATUS_PENDING, $otherOrder->fresh()->status);
    }

    public function test_demo_menu_can_be_seeded_twice_without_resetting_meal_edits(): void
    {
        config(['demo.menu_enabled' => true]);
        $this->seed(DemoMenuSeeder::class);

        $meal = Meal::query()->where('name', 'Beef Burger')->firstOrFail();
        $meal->update(['name' => 'House Beef Burger', 'price' => '25.00']);

        $this->seed(DemoMenuSeeder::class);
        $this->assertSame(3, Category::count());
        $this->assertSame(6, Meal::count());
        $this->assertSame('House Beef Burger', $meal->fresh()->name);
        $this->assertSame('25.00', $meal->fresh()->price);
    }

    public function test_demo_user_seeding_preserves_accounts_and_never_promotes_an_existing_customer(): void
    {
        $adminPassword = bin2hex(random_bytes(16));
        $customerPassword = bin2hex(random_bytes(16));
        config([
            'demo.users_enabled' => true,
            'demo.admin.email' => 'demo-admin@example.test',
            'demo.admin.password' => $adminPassword,
            'demo.customer.email' => 'demo-customer@example.test',
            'demo.customer.password' => $customerPassword,
        ]);

        $this->seed(DemoUsersSeeder::class);
        config(['demo.admin.password' => bin2hex(random_bytes(16))]);
        $this->seed(DemoUsersSeeder::class);

        $admin = User::query()->where('email', 'demo-admin@example.test')->firstOrFail();
        $customer = User::query()->where('email', 'demo-customer@example.test')->firstOrFail();
        $this->assertSame(2, User::count());
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue(Hash::check($adminPassword, $admin->password));
        $this->assertSame('customer', $customer->role);
        $this->assertTrue(Hash::check($customerPassword, $customer->password));
        $this->assertNotEmpty($customer->phone);
        $this->assertNotEmpty($customer->address);

        config([
            'demo.admin.email' => 'DEMO-CUSTOMER@example.test',
            'demo.customer.email' => 'different-demo-customer@example.test',
        ]);

        try {
            $this->seed(DemoUsersSeeder::class);
            $this->fail('The seeder accepted a customer email for the demo admin.');
        } catch (\RuntimeException $error) {
            $this->assertStringContainsString('conflicts with an existing account', $error->getMessage());
        }

        $this->assertSame('customer', $customer->fresh()->role);
        $this->assertSame(2, User::count());
    }

    private function createOrder(User $customer, string $mealName): Order
    {
        $order = Order::create([
            'user_id' => $customer->id,
            'status' => Order::STATUS_PENDING,
            'payment_method' => Order::PAYMENT_CASH_ON_DELIVERY,
            'total_amount' => '24.00',
            'delivery_phone' => '0000000000',
            'delivery_address' => 'Demo delivery address',
        ]);

        $order->items()->create([
            'meal_name' => $mealName,
            'unit_price' => '12.00',
            'quantity' => 2,
        ]);

        return $order;
    }
}
