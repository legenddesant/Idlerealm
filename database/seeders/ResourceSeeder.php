<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\Resource;
use Illuminate\Database\Seeder;

class ResourceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Resource::create([
            'name' => 'Руда',
            'slug' => 'ore',
            'base_price' => 10,
            'current_price' => 10,
            'sensitivity_k' => 0.1,
        ]);

        Resource::create([
            'name' => 'Дерево',
            'slug' => 'wood',
            'base_price' => 5,
            'current_price' => 5,
            'sensitivity_k' => 0.15,
        ]);
    }
}
