<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['hash', 'path', 'mime_type', 'size', 'width', 'height'])]
class ImageFile extends Model
{
    use HasFactory;

    public static function lockForUpdateByHash(string $hash): ?self
    {
        $fileId = static::query()->where('hash', $hash)->value('id');

        if ($fileId === null) {
            return null;
        }

        return static::query()->whereKey($fileId)->lockForUpdate()->first();
    }

    public function images(): HasMany
    {
        return $this->hasMany(Image::class);
    }

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }
}
