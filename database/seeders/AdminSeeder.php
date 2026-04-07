<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        Admin::create([
            'name'     => 'Owner Raihan',
            'email'    => 'owner@raihancafe.id',
            'password' => bcrypt('raihan123'),
            'role'     => 'owner',
        ]);

        Admin::create([
            'name'     => 'Kasir 1',
            'email'    => 'kasir@raihancafe.id',
            'password' => bcrypt('kasir123'),
            'role'     => 'cashier',
        ]);
    }
}