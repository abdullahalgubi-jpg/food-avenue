<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>لوحة المشرف</title>
</head>
<body>
    <h2>لوحة المشرف</h2>
    <p>مرحباً {{ $user->name }} ({{ $user->role }})</p>
    <nav aria-label="إدارة المطعم">
        <a href="{{ route('admin.categories.index') }}">التصنيفات</a>
        <a href="{{ route('admin.meals.index') }}">الوجبات</a>
        <a href="{{ route('admin.orders.index') }}">الطلبات</a>
    </nav>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">تسجيل الخروج</button>
    </form>
</body>
</html>
