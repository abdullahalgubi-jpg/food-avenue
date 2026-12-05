<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إدارة التصنيفات</title>
</head>
<body>
    <h1>إدارة التصنيفات</h1>

    @if (session('success'))
        <p>{{ session('success') }}</p>
    @endif

    @if ($errors->any())
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form action="{{ route('admin.categories.store') }}" method="POST">
        @csrf
        <input type="text" name="name" placeholder="اسم التصنيف" value="{{ old('name') }}" required>
        <input type="text" name="description" placeholder="وصف مختصر" value="{{ old('description') }}">
        <label>
            <input type="checkbox" name="is_active" value="1" checked>
            نشط
        </label>
        <button type="submit">إضافة تصنيف</button>
    </form>

    <hr>

    <table border="1" cellpadding="8">
        <thead>
            <tr>
                <th>#</th>
                <th>الاسم</th>
                <th>عدد الوجبات</th>
                <th>الحالة</th>
                <th>إجراءات</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($categories as $category)
                <tr>
                    <td>{{ $category->id }}</td>
                    <td>{{ $category->name }}</td>
                    <td>{{ $category->meals_count }}</td>
                    <td>{{ $category->is_active ? 'نشط' : 'غير نشط' }}</td>
                    <td>
                        <form action="{{ route('admin.categories.update', $category) }}" method="POST" style="display:inline;">
                            @csrf
                            @method('PUT')
                            <input type="text" name="name" value="{{ $category->name }}" required>
                            <input type="text" name="description" value="{{ $category->description }}">
                            <label>
                                <input type="checkbox" name="is_active" value="1" @checked($category->is_active)>
                                نشط
                            </label>
                            <button type="submit">تحديث</button>
                        </form>

                        <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" style="display:inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" onclick="return confirm('تأكيد الحذف؟')">حذف</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>