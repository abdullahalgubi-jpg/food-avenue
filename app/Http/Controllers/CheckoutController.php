<?php

namespace App\Http\Controllers;

use App\Models\Meal;
use App\Models\Order;
use App\Support\Cart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    private const MAX_TOTAL_IN_HALALAS = 99_999_999_999_999;

    public function store(Request $request): RedirectResponse
    {
        $cart = Cart::forCustomer($request);
        $customer = $request->user();

        if ($cart === []) {
            throw ValidationException::withMessages(['cart' => 'Add a meal before checking out.']);
        }

        if (blank($customer->phone) || blank($customer->address)) {
            throw ValidationException::withMessages(['profile' => 'Save your delivery phone and address in your profile first.']);
        }

        $order = DB::transaction(function () use ($cart, $customer): Order {
            foreach ($cart as $mealId => $quantity) {
                if (! is_int($mealId) || $mealId < 1 || ! Cart::validQuantity($quantity)) {
                    throw ValidationException::withMessages(['cart' => 'Each meal quantity must be between 1 and 99.']);
                }
            }

            $meals = Meal::whereIn('id', array_keys($cart))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $total = 0;
            $items = [];

            foreach ($cart as $mealId => $quantity) {
                $meal = $meals->get($mealId);

                if (! $meal?->is_available) {
                    throw ValidationException::withMessages(['cart' => 'A meal in your cart is no longer available. Remove it and try again.']);
                }

                $unitPrice = Cart::priceInHalalas($meal->price);

                if ($unitPrice === null) {
                    throw ValidationException::withMessages(['cart' => 'A meal in your cart does not have a valid price.']);
                }

                $total += $unitPrice * $quantity;
                $items[] = [
                    'meal_id' => $mealId,
                    'meal_name' => $meal->name,
                    'unit_price' => Cart::formatHalalas($unitPrice),
                    'quantity' => $quantity,
                ];
            }

            if ($total > self::MAX_TOTAL_IN_HALALAS) {
                throw ValidationException::withMessages(['cart' => 'The cart total is too large. Reduce the quantities and try again.']);
            }

            $order = Order::create([
                'user_id' => $customer->id,
                'status' => Order::STATUS_PENDING,
                'payment_method' => Order::PAYMENT_CASH_ON_DELIVERY,
                'total_amount' => Cart::formatHalalas($total),
                'delivery_phone' => trim($customer->phone),
                'delivery_address' => trim($customer->address),
            ]);
            $order->items()->createMany($items);

            return $order;
        });

        $request->session()->forget('cart');

        return to_route('orders.index')->with('success', "Order #{$order->id} placed.");
    }
}
