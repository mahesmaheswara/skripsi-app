<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\MenuCategory;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $minuman = MenuCategory::create([
            'name'       => 'Minuman',
            'slug'       => 'minuman',
            'sort_order' => 1,
        ]);

        $makanan = MenuCategory::create([
            'name'       => 'Makanan',
            'slug'       => 'makanan',
            'sort_order' => 2,
        ]);

        // Minuman
        $minumanItems = [
            ['name' => 'Kopi Susu', 'price' => 18000],
            ['name' => 'Matcha Latte', 'price' => 22000],
            ['name' => 'Es Teh Manis', 'price' => 8000],
            ['name' => 'Americano', 'price' => 15000],
            ['name' => 'Coklat Panas', 'price' => 16000],
        ];

        foreach ($minumanItems as $item) {
            Menu::create([
                'category_id'  => $minuman->id,
                'name'         => $item['name'],
                'price'        => $item['price'],
                'is_available' => true,
            ]);
        }

        // Makanan
        $makananItems = [
            ['name' => 'Croissant', 'price' => 15000],
            ['name' => 'Roti Bakar', 'price' => 12000],
            ['name' => 'Donat', 'price' => 8000],
            ['name' => 'Pisang Goreng', 'price' => 10000],
        ];

        foreach ($makananItems as $item) {
            Menu::create([
                'category_id'  => $makanan->id,
                'name'         => $item['name'],
                'price'        => $item['price'],
                'is_available' => true,
            ]);
        }
    }
}