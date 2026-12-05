<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Meal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MealController extends Controller
{
    public function index()
    {
        $meals = Meal::with('category')->latest()->get();
        $categories = Category::where('is_active', true)->orderBy('name')->get();

        return view('admin.meals.index', compact('meals', 'categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0.01'],
            'image' => config('filesystems.meal_uploads_enabled') ? ['nullable', 'image', 'max:2048'] : ['prohibited'],
            'is_available' => ['nullable', 'boolean'],
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('meals', 'public');
        }

        Meal::create([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'image' => $imagePath,
            'is_available' => $request->boolean('is_available', true),
        ]);

        return back()->with('success', 'تم إضافة الوجبة وتسعيرها بنجاح.');
    }

    public function update(Request $request, Meal $meal)
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0.01'],
            'image' => config('filesystems.meal_uploads_enabled') ? ['nullable', 'image', 'max:2048'] : ['prohibited'],
            'is_available' => ['nullable', 'boolean'],
        ]);

        $imagePath = $meal->image;
        if ($request->hasFile('image')) {
            if (str_starts_with($imagePath ?? '', 'meals/')) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('image')->store('meals', 'public');
        }

        $meal->update([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'image' => $imagePath,
            'is_available' => $request->boolean('is_available'),
        ]);

        return back()->with('success', 'تم تحديث بيانات الوجبة والسعر بنجاح.');
    }

    public function destroy(Meal $meal)
    {
        if (str_starts_with($meal->image ?? '', 'meals/')) {
            Storage::disk('public')->delete($meal->image);
        }

        $meal->delete();
        return back()->with('success', 'تم حذف الوجبة.');
    }
}
