<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Meal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoMenuSeeder extends Seeder
{
    private const MENU = [
        'Main Dishes' => [
            'description' => 'Grilled meals and burgers.',
            'meals' => [
                ['Grilled Chicken', 'Seasoned grilled chicken with herbs.', '29.00', 'grilled-chicken.webp'],
                ['Beef Burger', 'Beef patty with lettuce and tomato in a toasted bun.', '24.00', 'beef-burger.webp'],
            ],
        ],
        'Sides' => [
            'description' => 'Small dishes to go with your meal.',
            'meals' => [
                ['French Fries', 'Crisp fries with a pinch of salt.', '8.00', 'french-fries.webp'],
                ['Garden Salad', 'Mixed greens with cucumber and tomato.', '13.00', 'garden-salad.webp'],
            ],
        ],
        'Drinks' => [
            'description' => 'Cold drinks served with your order.',
            'meals' => [
                ['Orange Juice', 'Freshly squeezed orange juice.', '10.00', 'orange-juice.webp'],
                ['Iced Tea', 'Chilled tea served with lemon.', '9.00', 'iced-tea.webp'],
            ],
        ],
    ];

    public function run(): void
    {
        if (config('demo.menu_enabled') !== true) {
            return;
        }

        DB::transaction(function (): void {
            foreach (self::MENU as $categoryName => $menu) {
                $category = Category::firstOrCreate(['name' => $categoryName], [
                    'description' => $menu['description'],
                    'is_active' => true,
                ]);

                foreach ($menu['meals'] as [$name, $description, $price, $filename]) {
                    $imagePath = 'images/demo-meals/' . $filename;

                    // Keep the same demo meal if it was moved or renamed.
                    if (Meal::query()->where('image', $imagePath)->exists()) {
                        continue;
                    }

                    $category->meals()->firstOrCreate(['name' => $name], [
                        'description' => $description,
                        'price' => $price,
                        'image' => $imagePath,
                        'is_available' => true,
                    ]);
                }
            }
        });
    }
}
