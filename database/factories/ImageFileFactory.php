<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ImageFileFactory extends Factory
{
    public function definition(): array
    {
        $hash = hash('sha256', Str::random(40));

        return [
            'hash' => $hash,
            'path' => 'images/'.substr($hash, 0, 2).'/'.Str::lower((string) Str::ulid()).'.webp',
            'mime_type' => 'image/webp',
            'size' => fake()->numberBetween(1_000, 500_000),
            'width' => fake()->numberBetween(10, 2_000),
            'height' => fake()->numberBetween(10, 2_000),
        ];
    }
}
