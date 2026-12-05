<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إدارة الوجبات والأسعار</title>
</head>
<body>
    <h1>إدارة الوجبات والأسعار</h1>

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

    <form action="{{ route('admin.meals.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <select name="category_id" required>
            <option value="">اختر التصنيف</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>

        <input type="text" name="name" placeholder="اسم الوجبة" value="{{ old('name') }}" required>
        <input type="number" step="0.01" min="0.01" name="price" placeholder="السعر" value="{{ old('price') }}" required>
        <input type="text" name="description" placeholder="وصف الوجبة" value="{{ old('description') }}">
        @if (config('filesystems.meal_uploads_enabled'))
            <input type="file" name="image" accept="image/*">
        @endif

        <label>
            <input type="checkbox" name="is_available" value="1" checked>
            متاحة
        </label>

        <button type="submit">إضافة وجبة</button>
    </form>

    <hr>

    <table border="1" cellpadding="8">
        <thead>
            <tr>
                <th>#</th>
                <th>الصورة</th>
                <th>الوجبة</th>
                <th>التصنيف</th>
                <th>السعر</th>
                <th>التوفر</th>
                <th>تعديل / حذف</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($meals as $meal)
                <tr>
                    <td>{{ $meal->id }}</td>
                    <td>
                        @if ($meal->image)
                            @php
                                $imagePath = str_starts_with($meal->image, 'images/demo-meals/') ? $meal->image : 'storage/' . $meal->image;
                            @endphp
                            <img src="{{ \Illuminate\Support\Str::startsWith($meal->image, ['http://', 'https://']) ? $meal->image : asset($imagePath) }}" alt="{{ $meal->name }}" width="60">
                        @else
                            —
                        @endif
                    </td>
                    <td>{{ $meal->name }}</td>
                    <td>{{ $meal->category?->name }}</td>
                    <td>{{ number_format($meal->price, 2) }}</td>
                    <td>{{ $meal->is_available ? 'متاحة' : 'غير متاحة' }}</td>
                    <td>
                        <form action="{{ route('admin.meals.update', $meal) }}" method="POST" enctype="multipart/form-data" style="display:inline;">
                            @csrf
                            @method('PUT')
                            <select name="category_id" required>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected($meal->category_id == $category->id)>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                            <input type="text" name="name" value="{{ $meal->name }}" required>
                            <input type="number" step="0.01" min="0.01" name="price" value="{{ $meal->price }}" required>
                            <input type="text" name="description" value="{{ $meal->description }}">
                            @if (config('filesystems.meal_uploads_enabled'))
                                <input type="file" name="image" accept="image/*">
                            @endif
                            <label>
                                <input type="checkbox" name="is_available" value="1" @checked($meal->is_available)>
                                متاحة
                            </label>
                            <button type="submit">حفظ التعديل</button>
                        </form>

                        <form action="{{ route('admin.meals.destroy', $meal) }}" method="POST" style="display:inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" onclick="return confirm('تأكيد حذف الوجبة؟')">حذف</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
{{--
```[cite: 23, 27, 28, 29]

---

### `php artisan storage:link`
```bash
php artisan storage:link
--}}
