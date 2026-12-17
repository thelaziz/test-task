<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\UnreadableImageException;
use Illuminate\Container\Attributes\Config;
use Illuminate\Image\Image;
use Illuminate\Image\ImageException;

final class ImageCompressor
{
    private const int LOSSLESS_QUALITY = 100;

    public function __construct(
        #[Config('images.webp_quality')] private readonly int $lossyQuality,
    ) {}

    public function compress(string $contents, string $mimeType): array
    {
        $quality = $mimeType === 'image/png' ? self::LOSSLESS_QUALITY : $this->lossyQuality;

        $image = (new Image($contents))->orient()->toWebp()->quality($quality);

        try {
            [$width, $height] = $image->dimensions();
            $bytes = $image->toBytes();

            return [
                'contents' => $bytes,
                'extension' => $image->extension(),
                'mime_type' => $image->mimeType(),
                'size' => strlen($bytes),
                'width' => $width,
                'height' => $height,
            ];
        } catch (ImageException) {
            throw new UnreadableImageException;
        }
    }
}
