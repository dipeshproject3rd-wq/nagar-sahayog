<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->words(2, true));

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'description' => fake()->sentence(),
            'checks_duplicates' => false,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function pothole(): static
    {
        return $this->state(fn () => [
            'name' => 'Pothole / Road damage',
            'slug' => 'pothole-'.Str::lower(Str::random(4)),
            'checks_duplicates' => true,
        ]);
    }
}
