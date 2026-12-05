<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class Cart
{
    public const MAX_QUANTITY = 99;

    public static function forCustomer(Request $request): array
    {
        abort_unless($request->user()?->role === 'customer', 403);

        $cart = $request->session()->get('cart', []);

        if (! is_array($cart)) {
            throw ValidationException::withMessages(['cart' => 'The cart could not be read.']);
        }

        return $cart;
    }

    public static function validQuantity(mixed $quantity): bool
    {
        return is_int($quantity) && $quantity >= 1 && $quantity <= self::MAX_QUANTITY;
    }

    public static function priceInHalalas(string $price): ?int
    {
        if (! preg_match('/\A([0-9]{1,6})\.([0-9]{2})\z/', $price, $parts)) {
            return null;
        }

        $halalas = (int) $parts[1] * 100 + (int) $parts[2];

        return $halalas > 0 ? $halalas : null;
    }

    public static function formatHalalas(int $halalas): string
    {
        return sprintf('%d.%02d', intdiv($halalas, 100), $halalas % 100);
    }
}
