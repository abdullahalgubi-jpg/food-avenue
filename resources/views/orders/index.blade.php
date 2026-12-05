<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Orders | Food Avenue</title>
    <link rel="stylesheet" href="{{ asset('css/ordering.css') }}">
</head>
<body>
<main class="ordering-page">
    <nav class="ordering-actions" aria-label="Order navigation">
        <a href="{{ route('home') }}">Menu</a>
        <a href="{{ route('cart.index') }}">Cart</a>
    </nav>

    <h1>My Orders</h1>

    @if (session('success'))
        <p class="ordering-message" role="status">{{ session('success') }}</p>
    @endif

    @forelse ($orders as $order)
        <article class="ordering-panel">
            <h2>Order #{{ $order->id }}</h2>
            <p>{{ $order->created_at->format('d M Y, H:i') }} · <strong>{{ $order->status }}</strong></p>
            <ul>
                @foreach ($order->items as $item)
                    <li>{{ $item->quantity }} × {{ $item->meal_name }} at {{ number_format((float) $item->unit_price, 2) }} SAR each</li>
                @endforeach
            </ul>
            <p><strong>Total</strong> {{ number_format((float) $order->total_amount, 2) }} SAR</p>
            <p><strong>Payment</strong> {{ ucfirst(str_replace('_', ' ', $order->payment_method)) }}</p>
        </article>
    @empty
        <p class="ordering-panel">You haven’t placed an order yet.</p>
    @endforelse
</main>
</body>
</html>
