<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تسجيل حساب عميل</title>
</head>
<body>
    <h2>تسجيل حساب عميل</h2>

    @if ($errors->any())
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route('register') }}">
        @csrf
        <div>
            <label>الاسم:</label>
            <input type="text" name="name" value="{{ old('name') }}" required>
        </div>
        <div>
            <label>البريد الإلكتروني:</label>
            <input type="email" name="email" value="{{ old('email') }}" required>
        </div>
        <div>
            <label>رقم الجوال:</label>
            <input type="text" name="phone" value="{{ old('phone') }}" required>
        </div>
        <div>
            <label>العنوان:</label>
            <input type="text" name="address" value="{{ old('address') }}" required>
        </div>
        <div>
            <label>كلمة المرور:</label>
            <input type="password" name="password" required>
        </div>
        <div>
            <label>تأكيد كلمة المرور:</label>
            <input type="password" name="password_confirmation" required>
        </div>
        <button type="submit">إنشاء حساب</button>
    </form>

    <a href="{{ route('login') }}">لديك حساب؟ تسجيل الدخول</a>
</body>
</html>
