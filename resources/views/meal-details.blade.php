<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $meal->name }} | Food Avenue</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #111;
            color: white;
        }

        header {
            background: #080808;
            padding: 22px 8%;
            border-bottom: 2px solid #ff7900;
        }

        header h2 {
            color: #ff7900;
            margin: 0;
        }

        .container {
            max-width: 850px;
            margin: 60px auto;
            padding: 25px;
            text-align: center;
        }

        .details {
            background: #202020;
            padding: 35px;
            border-radius: 15px;
        }

        .details img {
            width: 100%;
            max-height: 360px;
            object-fit: cover;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .details h1 {
            color: #ff7900;
            font-size: 32px;
        }

        .description {
            color: #ccc;
            font-size: 18px;
            line-height: 1.7;
        }

        .price {
            color: #ff7900;
            font-size: 25px;
            font-weight: bold;
        }

        .back {
            display: inline-block;
            background: #ff7900;
            color: white;
            padding: 13px 25px;
            text-decoration: none;
            border-radius: 7px;
            margin-top: 20px;
            font-weight: bold;
        }

        .add-to-cart {
            display: inline-block;
            margin-inline-end: 8px;
        }

        .add-to-cart button {
            border: 0;
            cursor: pointer;
            font-size: inherit;
        }

        footer {
            text-align: center;
            padding: 20px;
            color: #aaa;
        }
    </style>
</head>

<body>

    <header>
        <h2>FOOD AVENUE</h2>
    </header>

    <div class="container">
        <div class="details">
            @if ($meal->image)
                @php
                    $imagePath = str_starts_with($meal->image, 'images/demo-meals/') ? $meal->image : 'storage/' . $meal->image;
                @endphp
                <img
                    src="{{ \Illuminate\Support\Str::startsWith($meal->image, ['http://', 'https://']) ? $meal->image : asset($imagePath) }}"
                    alt="{{ $meal->name }}"
                >
            @endif

            <h1>{{ $meal->name }}</h1>

            <p class="description">
                {{ $meal->description }}
            </p>

            <p class="price">
                {{ number_format($meal->price, 2) }} SAR
            </p>

            @if ($errors->any())
                <p role="alert">{{ $errors->first() }}</p>
            @endif

            @if ($meal->is_available)
                @auth
                    @if (auth()->user()->role === 'customer')
                        <form class="add-to-cart" method="POST" action="{{ route('cart.store', $meal) }}">
                            @csrf
                            <input type="hidden" name="quantity" value="1">
                            <button class="back" type="submit">Add to Cart</button>
                        </form>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="back">Log in to Order</a>
                @endauth
            @else
                <p>This meal is currently unavailable.</p>
            @endif

            <a href="{{ route('home') }}" class="back">Back to Menu</a>

        </div>
    </div>

    <footer>
        © 2026 Food Avenue. All Rights Reserved.
    </footer>

</body>
</html>
