<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ImageFile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ImageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'image_file_id' => ImageFile::factory(),
            'original_name' => fake()->word().'.jpg',
        ];
    }
}
