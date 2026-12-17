<?php

declare(strict_types=1);

return [

    'default' => env('IMAGE_DRIVER', 'gd'),

    'disk' => env('IMAGES_DISK', 'local'),

    'max_size_kb' => (int) env('IMAGES_MAX_SIZE_KB', 5120),

    'max_dimension' => (int) env('IMAGES_MAX_DIMENSION', 4096),

    'webp_quality' => (int) env('IMAGES_WEBP_QUALITY', 82),

];
