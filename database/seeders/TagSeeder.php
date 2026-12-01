<?php

namespace Database\Seeders;

use App\Models\Tag;
use Illuminate\Database\Seeder;

class TagSeeder extends Seeder
{
    public function run(): void
    {
        $tags = [
            // Audio and events
            'Speaker', 'Bluetooth', 'Sound System', 'Microphone', 'Party', 'Events',
            'Wedding', 'Birthday', 'Videoke', 'Projector', 'Lights',

            // Tools and construction
            'Tools', 'Power Tool', 'Drill', 'Ladder', 'Generator', 'Welding',
            'Pressure Washer', 'Construction', 'Heavy-duty',

            // Outdoor and travel
            'Camping', 'Tent', 'Hiking', 'Fishing', 'Beach', 'Travel',

            // Home and kitchen
            'Kitchen', 'Cooking', 'Cleaning', 'Furniture', 'Tables and Chairs', 'Appliance',

            // Electronics and media
            'Camera', 'Laptop', 'Gaming', 'Drone', 'Electronics',

            // Vehicles and transport
            'Bicycle', 'Motorcycle', 'Vehicle', 'Trailer',

            // Farm, garden and sports
            'Farming', 'Garden', 'Lawn Mower', 'Sports', 'Basketball', 'Fitness',

            // Family
            'Baby', 'Kids', 'Costume',

            // General descriptors
            'Portable', 'Wireless', 'Rechargeable', 'Outdoor', 'Indoor', 'Brand New',
        ];

        foreach ($tags as $name) {
            Tag::firstOrCreate(
                ['name' => $name],
                ['is_active' => true],
            );
        }
    }
}