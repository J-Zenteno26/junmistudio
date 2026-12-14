<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            'Papelería' => ['Stickers', 'Cuadernos', 'Libretas'],
            'Accesorios' => ['Chapitas', 'Pines', 'Llaveros'],
            'Ilustraciones' => ['Láminas', 'Prints'],
            'Colecciones' => ['Sets', 'Packs'],
        ];

        $categoryOrder = 0;

        foreach ($categories as $categoryName => $subcategories) {
            $categoryOrder += 10;

            $category = Category::query()->firstOrCreate(
                ['slug' => Str::slug($categoryName)],
                [
                    'name' => $categoryName,
                    'sort_order' => $categoryOrder,
                    'is_active' => true,
                ],
            );

            foreach ($subcategories as $subcategoryIndex => $name) {
                $category->subcategories()->firstOrCreate(
                    ['slug' => Str::slug($name)],
                    [
                        'name' => $name,
                        'sort_order' => ($subcategoryIndex + 1) * 10,
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
