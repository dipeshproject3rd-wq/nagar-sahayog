<?php

namespace Database\Factories;

use App\Enums\ComplaintStatus;
use App\Enums\LocationSource;
use App\Models\Category;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Complaint>
 */
class ComplaintFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'description' => fake()->sentence(12),
            'ward_no' => fake()->numberBetween(1, 10),
            'landmark' => null,
            'latitude' => fake()->randomFloat(7, 26.630, 26.660),
            'longitude' => fake()->randomFloat(7, 87.980, 88.005),
            'location_source' => LocationSource::Manual,
            'status' => ComplaintStatus::Pending,
        ];
    }

    public function at(float $latitude, float $longitude): static
    {
        return $this->state(fn () => ['latitude' => $latitude, 'longitude' => $longitude]);
    }

    public function withStatus(ComplaintStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }

    public function assignedTo(User $user): static
    {
        return $this->state(fn () => ['assigned_to' => $user->id]);
    }
}
