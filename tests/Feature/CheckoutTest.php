<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Meal;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use RuntimeException;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_add_update_and_remove_meals(): void
    {
        $meal = $this->meal();
        $this->actingAs($this->customer());

        $this->post(route('cart.store', $meal))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('cart', [$meal->id => 1]);
        $this->post(route('cart.store', $meal), ['quantity' => 2])
            ->assertSessionHas('cart', [$meal->id => 3]);
        $this->patch(route('cart.update', $meal->id), ['quantity' => 99])
            ->assertSessionHas('cart', [$meal->id => 99]);
        $this->from(route('cart.index'))->post(route('cart.store', $meal))
            ->assertSessionHasErrors('quantity')
            ->assertSessionHas('cart', [$meal->id => 99]);
        $this->patch(route('cart.update', $meal->id), ['quantity' => 0])
            ->assertSessionHasErrors('quantity')
            ->assertSessionHas('cart', [$meal->id => 99]);
        $this->delete(route('cart.destroy', $meal->id))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('cart', []);
    }

    public function test_checkout_uses_server_prices_and_preserves_history_after_category_deletion(): void
    {
        $customer = $this->customer();
        $meal = $this->meal();
        $side = $this->meal([
            'category_id' => $meal->category_id,
            'name' => 'Side',
            'price' => '0.10',
        ]);
        $cart = [$meal->id => 2, $side->id => 3];
        $this->actingAs($customer)->withSession(['cart' => $cart]);

        $meal->update(['name' => 'Rice bowl', 'price' => '12.31']);
        $this->get(route('cart.index'))->assertOk()->assertSee('SAR 24.92');
        $this->post(route('orders.store'), ['total_amount' => '0.01', 'payment_method' => 'card'])
            ->assertRedirect(route('orders.index'))
            ->assertSessionMissing('cart');

        $order = Order::sole();
        $this->assertSame($customer->id, $order->user_id);
        $this->assertSame(Order::STATUS_PENDING, $order->status);
        $this->assertSame(Order::PAYMENT_CASH_ON_DELIVERY, $order->payment_method);
        $this->assertSame('24.92', $order->total_amount);
        $this->assertSame($customer->phone, $order->delivery_phone);
        $this->assertSame($customer->address, $order->delivery_address);
        $this->assertDatabaseCount('order_items', 2);

        // A repeated checkout after success has an empty cart.
        $this->from(route('cart.index'))->post(route('orders.store'))->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders', 1);

        $meal->update(['name' => 'Renamed bowl', 'price' => '20.00']);
        $meal->category()->firstOrFail()->delete();
        $this->assertDatabaseCount('meals', 0);
        $item = $order->items()->where('meal_name', 'Rice bowl')->firstOrFail();
        $this->assertNull($item->meal_id);
        $this->assertSame('12.31', $item->unit_price);
        $this->assertSame(2, $item->quantity);
        $this->assertSame('24.92', $order->refresh()->total_amount);
    }

    public function test_checkout_rejects_a_stale_cart_without_losing_it_or_creating_records(): void
    {
        $meal = $this->meal();
        $unavailable = $this->meal(['category_id' => $meal->category_id, 'is_available' => false]);
        $cart = [$meal->id => 1, $unavailable->id => 2];
        $this->actingAs($this->customer())->withSession(['cart' => $cart]);

        $this->get(route('cart.index'))->assertOk()->assertSee('Unavailable')->assertDontSee('Place order');
        $this->from(route('cart.index'))->post(route('orders.store'))
            ->assertSessionHasErrors('cart')
            ->assertSessionHas('cart', $cart);

        $unavailable->delete();
        $this->from(route('cart.index'))->post(route('orders.store'))
            ->assertSessionHasErrors('cart')
            ->assertSessionHas('cart', $cart);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_checkout_revalidates_cart_quantities(): void
    {
        $meal = $this->meal();
        $cart = [$meal->id => 100];
        $this->actingAs($this->customer())->withSession(['cart' => $cart]);

        $this->from(route('cart.index'))->post(route('orders.store'))
            ->assertSessionHasErrors('cart')
            ->assertSessionHas('cart', $cart);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_failed_item_insert_rolls_back_the_order_and_retains_the_cart(): void
    {
        Exceptions::fake();
        $meal = $this->meal();
        $side = $this->meal(['category_id' => $meal->category_id, 'name' => 'Side']);
        $cart = [$meal->id => 1, $side->id => 2];
        $this->actingAs($this->customer())->withSession(['cart' => $cart]);

        // The first item succeeds. The second throws before it can be saved.
        OrderItem::creating(function (OrderItem $item): void {
            if ($item->quantity === 2) {
                throw new RuntimeException('Simulated item insertion failure.');
            }
        });

        $this->post(route('orders.store'))
            ->assertServerError()
            ->assertSessionHas('cart', $cart);
        Exceptions::assertReported(RuntimeException::class);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_checkout_requires_delivery_details_from_the_customer_profile(): void
    {
        $cart = [$this->meal()->id => 1];
        $this->actingAs($this->customer(['phone' => null]))->withSession(['cart' => $cart]);

        $this->from(route('cart.index'))->post(route('orders.store'), ['delivery_phone' => '0500000000'])
            ->assertSessionHasErrors('profile')
            ->assertSessionHas('cart', $cart);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_cart_and_checkout_require_a_customer_account(): void
    {
        $this->get(route('cart.index'))->assertRedirect(route('login'));
        $this->post(route('orders.store'))->assertRedirect(route('login'));

        $this->actingAs($this->customer(['role' => 'admin']));
        $this->get(route('cart.index'))->assertForbidden();
        $this->post(route('orders.store'))->assertForbidden();
    }

    private function customer(array $attributes = []): User
    {
        return User::factory()->create(array_replace([
            'role' => 'customer',
            'phone' => '0501234567',
            'address' => '123 Test Street',
        ], $attributes));
    }

    private function meal(array $attributes = []): Meal
    {
        return Meal::create($attributes + [
            'category_id' => isset($attributes['category_id'])
                ? $attributes['category_id']
                : Category::create(['name' => 'Test category'])->id,
            'name' => 'Test meal',
            'price' => '11.00',
            'is_available' => true,
        ]);
    }
}
