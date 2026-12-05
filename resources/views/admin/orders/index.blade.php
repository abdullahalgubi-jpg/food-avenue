<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Orders | Food Avenue Admin</title>
    <link rel="stylesheet" href="{{ asset('css/ordering.css') }}">
</head>
<body>
<main class="ordering-page">
    <nav class="ordering-actions" aria-label="Admin navigation">
        <a href="{{ route('admin.dashboard') }}">Dashboard</a>
    </nav>

    <h1>Orders</h1>

    @if (session('success'))
        <p class="ordering-message" role="status">{{ session('success') }}</p>
    @endif
    @error('status')
        <p class="ordering-error" role="alert">{{ $message }}</p>
    @enderror

    @if ($orders->isEmpty())
        <p class="ordering-panel">No orders have been placed yet.</p>
    @else
        <div class="ordering-panel ordering-table-wrap" tabindex="0" role="region" aria-label="Orders table">
            <table class="ordering-table">
                <thead>
                    <tr>
                        <th scope="col">Order</th>
                        <th scope="col">Customer and delivery</th>
                        <th scope="col">Items</th>
                        <th scope="col">Total</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <th scope="row">
                                #{{ $order->id }}<br>
                                {{ $order->created_at->format('d M Y, H:i') }}
                            </th>
                            <td>
                                {{ $order->user->name }}<br>
                                {{ $order->delivery_phone }}<br>
                                {{ $order->delivery_address }}
                            </td>
                            <td>
                                <ul>
                                    @foreach ($order->items as $item)
                                        <li>{{ $item->quantity }} × {{ $item->meal_name }}</li>
                                    @endforeach
                                </ul>
                            </td>
                            <td>{{ number_format((float) $order->total_amount, 2) }} SAR</td>
                            <td>
                                <form class="ordering-actions" method="POST" action="{{ route('admin.orders.updateStatus', $order) }}">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" aria-label="Status for order {{ $order->id }}" required>
                                        @foreach ($statuses as $status)
                                            <option value="{{ $status }}" @selected($status === $order->status)>{{ $status }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="ordering-button">Save</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</main>
</body>
</html>
