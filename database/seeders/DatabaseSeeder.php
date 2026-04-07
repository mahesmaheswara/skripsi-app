<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Menu;
use App\Models\MenuCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // -------------------------------------------------------
        // 1. Admin accounts
        // -------------------------------------------------------
        Admin::create([
            'name'     => 'Owner Raihan',
            'email'    => 'owner@raihancafe.com',
            'password' => Hash::make('password'),
            'role'     => 'owner',
        ]);

        Admin::create([
            'name'     => 'Kasir 1',
            'email'    => 'kasir@raihancafe.com',
            'password' => Hash::make('password'),
            'role'     => 'cashier',
        ]);

        // -------------------------------------------------------
        // 2. Menu Categories
        // -------------------------------------------------------
        $categories = [
            ['name' => 'Kopi', 'slug' => 'kopi', 'sort_order' => 1],
            ['name' => 'Non-Kopi', 'slug' => 'non-kopi', 'sort_order' => 2],
            ['name' => 'Makanan Ringan', 'slug' => 'makanan-ringan', 'sort_order' => 3],
            ['name' => 'Makanan Berat', 'slug' => 'makanan-berat', 'sort_order' => 4],
        ];

        foreach ($categories as $cat) {
            MenuCategory::create($cat);
        }

        // -------------------------------------------------------
        // 3. Menu Items (contoh menu Raihan Cafe)
        // -------------------------------------------------------
        $menus = [
            // Kopi (category_id: 1)
            ['category_id' => 1, 'name' => 'Kopi Susu',        'price' => 18000],
            ['category_id' => 1, 'name' => 'Americano',         'price' => 15000],
            ['category_id' => 1, 'name' => 'Cappuccino',        'price' => 20000],
            ['category_id' => 1, 'name' => 'Caramel Macchiato', 'price' => 25000],
            ['category_id' => 1, 'name' => 'Espresso',          'price' => 12000],

            // Non-Kopi (category_id: 2)
            ['category_id' => 2, 'name' => 'Matcha Latte',      'price' => 22000],
            ['category_id' => 2, 'name' => 'Teh Tarik',         'price' => 15000],
            ['category_id' => 2, 'name' => 'Cokelat Hangat',    'price' => 18000],
            ['category_id' => 2, 'name' => 'Lemon Tea',         'price' => 16000],
            ['category_id' => 2, 'name' => 'Jus Alpukat',       'price' => 20000],

            // Makanan Ringan (category_id: 3)
            ['category_id' => 3, 'name' => 'Croissant',         'price' => 20000],
            ['category_id' => 3, 'name' => 'Roti Bakar',        'price' => 15000],
            ['category_id' => 3, 'name' => 'Donat',             'price' => 12000],
            ['category_id' => 3, 'name' => 'French Fries',      'price' => 18000],
            ['category_id' => 3, 'name' => 'Kentang Wedges',    'price' => 22000],

            // Makanan Berat (category_id: 4)
            ['category_id' => 4, 'name' => 'Nasi Goreng',       'price' => 28000],
            ['category_id' => 4, 'name' => 'Mie Goreng',        'price' => 25000],
            ['category_id' => 4, 'name' => 'Sandwich Club',     'price' => 32000],
            ['category_id' => 4, 'name' => 'Pasta Aglio Olio',  'price' => 35000],
        ];

        foreach ($menus as $menu) {
            Menu::create(array_merge($menu, ['is_available' => true]));
        }

        $this->command->info('✅ Seeder selesai: 2 admin, 4 kategori, 19 menu.');
        $this->command->info('   Login owner  : owner@raihancafe.com / password');
        $this->command->info('   Login kasir  : kasir@raihancafe.com / password');
    }
}