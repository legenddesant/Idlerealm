<?php

namespace Database\Seeders;

use App\Models\ProducerType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Resource;

class ProducerTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $ore = Resource::where('slug', 'ore')->firstOrFail();
        $wood = Resource::where('slug', 'wood')->firstOrFail();

        ProducerType::updateOrCreate(['slug' => 'mine'], [
            'resource_id' => $ore->id, 'name' => 'Шахта', 'price' => 100, 'production_rate' => 0.5,
        ]);
        ProducerType::updateOrCreate(['slug' => 'sawmill'], [
           'resource_id' => $wood->id, 'name' => 'Лесопилка', 'price' => 60, 'production_rate' => 0.4, 
        ]);
    }
}
