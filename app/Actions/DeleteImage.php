<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Image;
use App\Models\ImageFile;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class DeleteImage
{
    public function __construct(
        #[Config('images.disk')] private readonly string $disk,
    ) {}

    public function handle(Image $image): void
    {
        DB::transaction(function () use ($image): void {
            $image = Image::query()->whereKey($image->id)->lockForUpdate()->first();

            if ($image === null) {
                return;
            }

            $file = $image->image_file_id === null
                ? null
                : ImageFile::query()->whereKey($image->image_file_id)->lockForUpdate()->firstOrFail();

            $image->delete();

            if ($file !== null && $file->images()->doesntExist()) {
                $file->delete();

                DB::afterCommit(fn () => Storage::disk($this->disk)->delete($file->path));
            }
        });
    }
}
