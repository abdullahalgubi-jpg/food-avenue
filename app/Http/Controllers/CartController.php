<?php

namespace App\Http\Controllers;

use App\Models\Meal;
use App\Support\Cart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        $cart = Cart::forCustomer($request);
        $meals = Meal::whereIn('id', array_keys($cart))->get()->keyBy('id');
        $items = [];
        $subtotal = 0;
        $canCheckout = $cart !== [];

        foreach ($cart as $mealId => $quantity) {
            $meal = $meals->get($mealId);
            $unitPrice = $meal?->is_available ? Cart::priceInHalalas($meal->price) : null;
            $lineTotal = $unitPrice !== null && Cart::validQuantity($quantity)
                ? $unitPrice * $quantity
                : null;
            $subtotal += $lineTotal ?? 0;
            $canCheckout = $canCheckout && $lineTotal !== null;

            $items[] = [
                'mealId' => $mealId,
                'name' => $meal?->name ?? "Meal #{$mealId}",
                'quantity' => $quantity,
                'unitPrice' => $unitPrice === null ? null : Cart::formatHalalas($unitPrice),
                'lineTotal' => $lineTotal === null ? null : Cart::formatHalalas($lineTotal),
            ];
        }

        $customer = $request->user();
        $hasDeliveryDetails = filled($customer->phone) && filled($customer->address);

        return view('cart.index', [
            'items' => $items,
            'subtotal' => Cart::formatHalalas($subtotal),
            'canCheckout' => $canCheckout,
            'hasDeliveryDetails' => $hasDeliveryDetails,
            'customer' => $customer,
        ]);
    }

    public function store(Request $request, Meal $meal): RedirectResponse
    {
        $cart = Cart::forCustomer($request);
        $validated = $request->validate([
            'quantity' => ['sometimes', 'required', 'integer', 'min:1', 'max:'.Cart::MAX_QUANTITY],
        ]);

        if (! $meal->is_available) {
            throw ValidationException::withMessages(['cart' => 'This meal is unavailable.']);
        }

        $quantity = ($cart[$meal->id] ?? 0) + (int) ($validated['quantity'] ?? 1);

        if ($quantity > Cart::MAX_QUANTITY) {
            throw ValidationException::withMessages(['quantity' => 'You can add up to 99 of each meal.']);
        }

        $cart[$meal->id] = $quantity;
        $request->session()->put('cart', $cart);

        return to_route('cart.index')->with('success', 'Meal added to the cart.');
    }

    public function update(Request $request, int $mealId): RedirectResponse
    {
        $cart = Cart::forCustomer($request);
        abort_unless(array_key_exists($mealId, $cart), 404);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:'.Cart::MAX_QUANTITY],
        ]);

        $cart[$mealId] = (int) $validated['quantity'];
        $request->session()->put('cart', $cart);

        return to_route('cart.index')->with('success', 'Quantity updated.');
    }

    public function destroy(Request $request, int $mealId): RedirectResponse
    {
        $cart = Cart::forCustomer($request);
        unset($cart[$mealId]);
        $request->session()->put('cart', $cart);

        return to_route('cart.index')->with('success', 'Meal removed from the cart.');
    }
}
