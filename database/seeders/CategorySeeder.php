<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['slug' => 'pothole', 'name' => 'Pothole / Road damage', 'checks_duplicates' => true,
                'description' => 'Holes, cracks or broken road surface.'],
            ['slug' => 'garbage', 'name' => 'Garbage', 'checks_duplicates' => false,
                'description' => 'Uncollected waste or illegal dumping.'],
            ['slug' => 'streetlight', 'name' => 'Streetlight', 'checks_duplicates' => false,
                'description' => 'Street lights that are off, flickering or damaged.'],
            ['slug' => 'drainage', 'name' => 'Drainage', 'checks_duplicates' => false,
                'description' => 'Blocked or overflowing drains.'],
            ['slug' => 'other', 'name' => 'Other', 'checks_duplicates' => false,
                'description' => 'Any other civic problem.'],
        ];

        foreach ($categories as $index => $category) {
            Category::query()->updateOrCreate(
                ['slug' => $category['slug']],
                $category + ['is_active' => true, 'sort_order' => $index + 1],
            );
        }
    }
}
