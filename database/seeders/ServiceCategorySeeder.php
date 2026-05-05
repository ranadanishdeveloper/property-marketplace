<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ServiceCategory;
use Illuminate\Support\Str;

class ServiceCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Cleaning',
            'Plumbing',
            'Electrical',
            'HVAC & Air Conditioning',
            'Landscaping & Gardening',
            'Painting & Decoration',
            'Moving & Packing',
            'Pest Control',
            'IT Support & Repairs',
            'Handyman Services',
        ];

        foreach ($categories as $category) {
            ServiceCategory::firstOrCreate([
                'slug' => Str::slug($category),
            ], [
                'name' => $category,
            ]);
        }
    }
}
