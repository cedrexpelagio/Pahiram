<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            'Tools and Equipment', 'Farm and Garden', 'Appliances', 'Electronics and Gadgets',
            'Events and Party', 'Furniture', 'Kitchen and Catering', 'Sports and Outdoor',
            'Clothing and Costumes', 'Vehicles', 'Others',
        ] as $name) {
            \App\Models\Category::firstOrCreate(['name' => $name]);
        }
    }
}
