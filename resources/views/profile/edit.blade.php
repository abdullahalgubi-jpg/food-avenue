<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>بيانات العميل</title>
</head>
<body>
    <h2>بيانات العميل</h2>

    @if ($user->role === 'customer')
        <nav aria-label="الطلبات">
            <a href="{{ route('cart.index') }}">السلة</a>
            <a href="{{ route('orders.index') }}">طلباتي</a>
        </nav>
    @endif

    @if (session('status'))
        <p>{{ session('status') }}</p>
    @endif

    @if ($errors->any())
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route('profile.update') }}">
        @csrf
        @method('PUT')
        <div>
            <label>الاسم:</label>
            <input type="text" name="name" value="{{ old('name', $user->name) }}" required>
        </div>
        <div>
            <label>البريد الإلكتروني:</label>
            <input type="email" name="email" value="{{ old('email', $user->email) }}" required>
        </div>
        <div>
            <label>رقم الجوال:</label>
            <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" required>
        </div>
        <div>
            <label>العنوان:</label>
            <input type="text" name="address" value="{{ old('address', $user->address) }}" required>
        </div>
        <button type="submit">حفظ البيانات</button>
    </form>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">تسجيل الخروج</button>
    </form>
</body>
</html>
