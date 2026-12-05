<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Food Avenue | Restaurant</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f7f7f7;
            color: #222;
        }

        header {
            background: #171717;
            padding: 22px 8%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            color: #ff9800;
            font-size: 27px;
            font-weight: bold;
        }

        nav {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        nav a,
        nav button {
            color: white;
            text-decoration: none;
            margin-left: 20px;
            font-size: 15px;
            background: none;
            border: none;
            cursor: pointer;
            font-family: Arial, sans-serif;
        }

        nav a:hover,
        nav button:hover {
            color: #ff9800;
        }

        .hero {
            background: linear-gradient(90deg, #171717, #383838);
            color: white;
            text-align: center;
            padding: 90px 20px;
        }

        .hero h1 {
            font-size: 45px;
            margin-bottom: 18px;
        }

        .hero span {
            color: #ff9800;
        }

        .hero p {
            font-size: 18px;
            color: #ddd;
        }

        .menu {
            padding: 60px 8%;
            text-align: center;
        }

        .menu h2 {
            font-size: 32px;
            margin-bottom: 12px;
        }

        .subtitle {
            color: #777;
            margin-bottom: 35px;
        }

        .meals {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 25px;
        }

        .meal {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            text-align: left;
            transition: 0.3s;
        }

        .meal:hover {
            transform: translateY(-5px);
        }

        .meal img {
            width: 100%;
            height: 190px;
            object-fit: cover;
        }

        .meal-info {
            padding: 20px;
        }

        .meal-info h3 {
            margin-bottom: 10px;
            font-size: 20px;
        }

        .meal-info p {
            color: #777;
            font-size: 14px;
            line-height: 1.6;
            min-height: 45px;
        }

        .price {
            color: #e87900;
            font-weight: bold;
            font-size: 19px;
            margin-top: 15px;
        }

        .details {
            display: inline-block;
            background: #ff9800;
            color: #171717;
            padding: 11px 18px;
            border-radius: 6px;
            text-decoration: none;
            margin-top: 15px;
            font-weight: bold;
        }

        .details:hover {
            background: #e88700;
        }

        footer {
            background: #171717;
            color: white;
            text-align: center;
            padding: 25px;
            margin-top: 30px;
        }

        footer span {
            color: #ff9800;
        }

        .menu-filters {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: end;
            gap: 12px;
            margin: 0 0 24px;
        }

        .menu-filters label {
            display: grid;
            gap: 5px;
            text-align: left;
        }

        .menu-filters input, .menu-filters select {
            border: 1px solid #aaa;
            border-radius: 6px;
            padding: 10px;
            font: inherit;
        }

        .menu-filters button {
            border: 0;
            cursor: pointer;
            font: inherit;
        }

        @media (max-width: 600px) {
            header {
                flex-direction: column;
                gap: 18px;
            }

            nav a,
            nav button {
                margin: 0 8px;
            }

            .hero h1 {
                font-size: 32px;
            }
        }
    </style>
</head>

<body>

<header>
    <div class="logo">FOOD AVENUE</div>

    <nav>
        <a href="{{ route('home') }}">Home</a>
        <a href="#menu">Our Menu</a>
        <a href="#contact">Contact</a>
        @auth
            <a href="{{ route('profile.edit') }}">Profile</a>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}">Dashboard</a>
            @elseif (auth()->user()->role === 'customer')
                <a href="{{ route('cart.index') }}">Cart</a>
                <a href="{{ route('orders.index') }}">My Orders</a>
            @endif
            <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                @csrf
                <button type="submit">Logout</button>
            </form>
        @else
            <a href="{{ route('login') }}">Login</a>
            <a href="{{ route('register') }}">Register</a>
        @endauth
    </nav>
</header>

<section class="hero">
    <h1>Welcome to <span>Food Avenue</span></h1>
    <p>Food for every mood. Fresh ingredients, delicious taste!</p>
</section>

<section class="menu" id="menu">

    <h2>Our Popular Meals</h2>
    <p class="subtitle">Discover our delicious food selection</p>

    <form method="GET" action="{{ route('home') }}#menu" class="menu-filters">
        <label>
            Search meals
            <input type="search" name="q" value="{{ $search }}" maxlength="100">
        </label>
        <label>
            Category
            <select name="category">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) $categoryId === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </label>
        <button class="details" type="submit">Apply</button>
        @if ($search !== '' || $categoryId !== null)
            <a href="{{ route('home') }}#menu">Clear filters</a>
        @endif
    </form>

    @if ($errors->has('q') || $errors->has('category'))
        <p role="alert">{{ $errors->first('q') ?: $errors->first('category') }}</p>
    @endif

    <div class="meals">
        @forelse ($meals as $meal)
            @php
                $imagePath = $meal->image ?? 'images/demo-meals/garden-salad.webp';
                $publicPath = str_starts_with($imagePath, 'images/demo-meals/') ? $imagePath : 'storage/' . $imagePath;
            @endphp
            <div class="meal">
                <img
                    src="{{ \Illuminate\Support\Str::startsWith($imagePath, ['http://', 'https://']) ? $imagePath : asset($publicPath) }}"
                    alt="{{ $meal->name }}"
                >

                <div class="meal-info">
                    <h3>{{ $meal->name }}</h3>
                    <p>{{ $meal->description }}</p>
                    <div class="price">{{ number_format($meal->price, 2) }} SAR</div>
                    <a href="{{ route('meals.show', $meal) }}" class="details">View Details</a>
                </div>
            </div>
        @empty
            <p>{{ $search !== '' || $categoryId !== null ? 'No meals matched your filters.' : 'No meals available right now.' }}</p>
        @endforelse
    </div>

</section>

<footer id="contact">
    <p>© 2026 <span>Food Avenue</span> | All Rights Reserved</p>
</footer>

</body>
</html>
