<?php

use App\Http\Controllers\AdminOrderController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\MealController;
use App\Http\Controllers\ProfileController;
use App\Models\Category;
use App\Models\Meal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    $filters = $request->validate([
        'q' => ['nullable', 'string', 'max:100'],
        'category' => ['nullable', 'integer', 'exists:categories,id'],
    ]);

    $search = $filters['q'] ?? '';
    $categoryId = $filters['category'] ?? null;
    $categories = Category::all();
    $query = Meal::with('category')->where('is_available', true);

    if ($search !== '') {
        $query->whereLike('name', '%' . $search . '%');
    }

    if ($categoryId !== null) {
        $query->where('category_id', $categoryId);
    }

    $meals = $query->get();

    return view('welcome', compact('categories', 'meals', 'search', 'categoryId'));
})->name('home');

Route::get('/meals/{meal}', function (Meal $meal) {
    return view('meal-details', compact('meal'));
})->name('meals.show');

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Student 4: Session cart and checkout.
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index')->block();
    Route::post('/cart/items/{meal}', [CartController::class, 'store'])->name('cart.store')->block();
    Route::patch('/cart/items/{mealId}', [CartController::class, 'update'])->whereNumber('mealId')->name('cart.update')->block();
    Route::delete('/cart/items/{mealId}', [CartController::class, 'destroy'])->whereNumber('mealId')->name('cart.destroy')->block();
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('orders.store')->block();

    // Student 5: Customer order history.
    Route::get('/orders', [CustomerOrderController::class, 'index'])->name('orders.index');
});

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {
        Route::get('/dashboard', [ProfileController::class, 'adminDashboard'])->name('dashboard');
        Route::resource('categories', CategoryController::class)->except(['create', 'show', 'edit']);
        Route::resource('meals', MealController::class)->except(['create', 'show', 'edit']);

        // Student 5: Admin order management.
        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.updateStatus');
    });
