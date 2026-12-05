<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your Cart | Food Avenue</title>
    <link rel="stylesheet" href="{{ asset('css/ordering.css') }}">
</head>
<body>
    <main class="ordering-page">
        <nav class="ordering-actions" aria-label="Ordering">
            <a href="{{ route('home') }}">Menu</a>
            <a href="{{ route('orders.index') }}">My orders</a>
        </nav>
        <h1>Your cart</h1>

        @if (session('success'))
            <p class="ordering-message" role="status">{{ session('success') }}</p>
        @endif

        @if ($errors->any())
            <ul class="ordering-error" role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        @if ($items === [])
            <section class="ordering-panel">
                <p>Your cart is empty.</p>
                <a class="ordering-button" href="{{ route('home') }}">Browse meals</a>
            </section>
        @else
            <section class="ordering-panel" aria-labelledby="cart-items-heading">
                <h2 id="cart-items-heading">Meals</h2>
                <div class="ordering-table-wrap">
                    <table class="ordering-table">
                        <thead>
                            <tr>
                                <th scope="col">Meal</th>
                                <th scope="col">Unit price</th>
                                <th scope="col">Quantity</th>
                                <th scope="col">Total</th>
                                <th scope="col">Remove</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($items as $item)
                                <tr>
                                    <th scope="row">{{ $item['name'] }}</th>
                                    <td>{{ $item['unitPrice'] === null ? 'Unavailable' : 'SAR '.$item['unitPrice'] }}</td>
                                    <td>
                                        <form class="ordering-actions" method="POST" action="{{ route('cart.update', $item['mealId']) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="number" name="quantity" value="{{ $item['quantity'] }}"
                                                min="1" max="99" step="1" required aria-label="Quantity for {{ $item['name'] }}">
                                            <button class="ordering-button-secondary" type="submit">Update</button>
                                        </form>
                                    </td>
                                    <td>{{ $item['lineTotal'] === null ? '—' : 'SAR '.$item['lineTotal'] }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('cart.destroy', $item['mealId']) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="ordering-button-secondary" type="submit"
                                                aria-label="Remove {{ $item['name'] }}">Remove</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($canCheckout)
                    <p><strong>Order total:</strong> SAR {{ $subtotal }}</p>
                @else
                    <p class="ordering-error">Remove unavailable meals or update invalid quantities to continue.</p>
                @endif
            </section>

            <section class="ordering-panel" aria-labelledby="delivery-heading">
                <h2 id="delivery-heading">Delivery</h2>
                <p><strong>Payment:</strong> Cash on delivery</p>
                @if ($hasDeliveryDetails)
                    <p><strong>Phone:</strong> {{ $customer->phone }}</p>
                    <p><strong>Address:</strong> {{ $customer->address }}</p>
                    <p><a href="{{ route('profile.edit') }}">Edit delivery details</a></p>
                @else
                    <p><a href="{{ route('profile.edit') }}">Add your delivery phone and address</a> to place an order.</p>
                @endif

                @if ($canCheckout && $hasDeliveryDetails)
                    <form method="POST" action="{{ route('orders.store') }}">
                        @csrf
                        <button class="ordering-button" type="submit">Place order</button>
                    </form>
                @endif
            </section>
        @endif
    </main>
</body>
</html>
