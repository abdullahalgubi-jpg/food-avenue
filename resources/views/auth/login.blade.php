<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تسجيل الدخول</title>
</head>
<body>
    <h2>تسجيل الدخول</h2>

    @if ($errors->any())
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf
        <div>
            <label>البريد الإلكتروني:</label>
            <input type="email" name="email" value="{{ old('email') }}" required>
        </div>
        <div>
            <label>كلمة المرور:</label>
            <input type="password" name="password" required>
        </div>
        <button type="submit">دخول</button>
    </form>

    <a href="{{ route('register') }}">حساب جديد للعميل</a>
</body>
</html>
