<?php

declare(strict_types=1);

namespace App\Actions;

use App\Jobs\ProcessUploadedImage;
use App\Models\Image;
use App\Models\ImageFile;
use App\Models\User;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class StoreImage
{
    private const int TRANSACTION_ATTEMPTS = 3;

    public function __construct(
        #[Config('images.disk')] private readonly string $disk,
    ) {}

    public function handle(User $user, UploadedFile $upload): Image
    {
        $hash = hash_file('sha256', $upload->getRealPath());

        return $this->attachExistingFile($user, $upload, $hash)
            ?? $this->queueProcessing($user, $upload, $hash);
    }

    private function attachExistingFile(User $user, UploadedFile $upload, string $hash): ?Image
    {
        return DB::transaction(function () use ($user, $upload, $hash): ?Image {
            $file = ImageFile::lockForUpdateByHash($hash);

            if ($file === null) {
                return null;
            }

            $image = $user->images()->firstOrCreate(
                ['image_file_id' => $file->id],
                ['original_name' => $upload->getClientOriginalName()],
            );

            return $image->setRelation('file', $file);
        }, attempts: self::TRANSACTION_ATTEMPTS);
    }

    private function queueProcessing(User $user, UploadedFile $upload, string $hash): Image
    {
        $temporaryPath = $upload->store('uploads', ['disk' => $this->disk])
            ?: throw new RuntimeException('The uploaded image could not be stored.');

        return DB::transaction(function () use ($user, $upload, $hash, $temporaryPath): Image {
            DB::afterRollBack(fn () => Storage::disk($this->disk)->delete($temporaryPath));

            $image = $user->images()->create(['original_name' => $upload->getClientOriginalName()]);

            ProcessUploadedImage::dispatch($image->id, $temporaryPath, $hash, (string) $upload->getMimeType())
                ->afterCommit();

            return $image->setRelation('file', null);
        });
    }
}
