<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ImageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'original_name' => $this->original_name,
            'mime_type' => $this->file?->mime_type,
            'size' => $this->file?->size,
            'width' => $this->file?->width,
            'height' => $this->file?->height,
            'url' => route('images.show', $this->resource),
            'created_at' => $this->created_at,
        ];
    }
}
