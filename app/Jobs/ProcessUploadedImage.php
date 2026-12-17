<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Exceptions\UnreadableImageException;
use App\Models\Image;
use App\Models\ImageFile;
use App\Services\ImageCompressor;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

final class ProcessUploadedImage implements ShouldQueue
{
    use Queueable;

    private const int TRANSACTION_ATTEMPTS = 3;

    public int $tries = 3;

    public array $backoff = [10, 60];

    public function __construct(
        public readonly int $imageId,
        public readonly string $temporaryPath,
        public readonly string $hash,
        public readonly string $mimeType,
    ) {}

    public function handle(ImageCompressor $compressor): void
    {
        try {
            DB::transaction(fn () => $this->attachFile($compressor), attempts: self::TRANSACTION_ATTEMPTS);
        } catch (UnreadableImageException $exception) {
            $this->fail($exception);

            return;
        }

        $this->disk()->delete($this->temporaryPath);
    }

    public function failed(?Throwable $exception): void
    {
        Image::query()->whereKey($this->imageId)->whereNull('image_file_id')->delete();

        $this->disk()->delete($this->temporaryPath);
    }

    private function attachFile(ImageCompressor $compressor): void
    {
        $image = Image::query()->whereKey($this->imageId)->lockForUpdate()->first();

        if ($image === null || $image->image_file_id !== null) {
            return;
        }

        $file = ImageFile::lockForUpdateByHash($this->hash) ?? $this->storeFile($compressor);

        $alreadyOwned = Image::query()
            ->where('user_id', $image->user_id)
            ->where('image_file_id', $file->id)
            ->exists();

        if ($alreadyOwned) {
            $image->delete();

            return;
        }

        $image->update(['image_file_id' => $file->id]);
    }

    private function storeFile(ImageCompressor $compressor): ImageFile
    {
        $compressed = $compressor->compress((string) $this->disk()->get($this->temporaryPath), $this->mimeType);

        $path = sprintf(
            'images/%s/%s/%s.%s',
            substr($this->hash, 0, 2),
            substr($this->hash, 2, 2),
            Str::lower((string) Str::ulid()),
            $compressed['extension'],
        );

        $this->disk()->put($path, $compressed['contents']);
        DB::afterRollBack(fn () => $this->disk()->delete($path));

        $file = ImageFile::query()->createOrFirst(['hash' => $this->hash], [
            'path' => $path,
            'mime_type' => $compressed['mime_type'],
            'size' => $compressed['size'],
            'width' => $compressed['width'],
            'height' => $compressed['height'],
        ]);

        if (! $file->wasRecentlyCreated) {
            $this->disk()->delete($path);

            return ImageFile::query()->whereKey($file->id)->lockForUpdate()->firstOrFail();
        }

        return $file;
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config('images.disk'));
    }
}
