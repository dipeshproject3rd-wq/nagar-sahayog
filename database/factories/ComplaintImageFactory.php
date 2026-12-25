<?php

namespace Database\Factories;

use App\Models\Complaint;
use App\Models\ComplaintImage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ComplaintImage>
 */
class ComplaintImageFactory extends Factory
{
    public function definition(): array
    {
        $name = (string) Str::uuid();

        return [
            'complaint_id' => Complaint::factory(),
            'original_path' => "complaints/originals/test/{$name}.jpg",
            'display_path' => "complaints/test/{$name}.jpg",
            'phash' => '0000000000000000',
            'hash_algorithm' => 'difference',
            'width' => 1600,
            'height' => 1200,
            'size_bytes' => 250000,
        ];
    }
}
