<?php

namespace Database\Seeders;

use App\Models\RoomCategory;
use Illuminate\Database\Seeder;

class RoomCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        RoomCategory::insert([
            ['name' => 'Premium Deluxe', 'base_price' => 12000, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Super Deluxe', 'base_price' => 10000, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Standard Deluxe', 'base_price' => 8000, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
