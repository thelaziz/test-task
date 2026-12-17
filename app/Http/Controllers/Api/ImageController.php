<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\DeleteImage;
use App\Actions\StoreImage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Image\StoreImageRequest;
use App\Http\Resources\ImageResource;
use App\Models\Image;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImageController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $images = $request->user()
            ->images()
            ->with('file')
            ->latest('id')
            ->paginate();

        return ImageResource::collection($images);
    }

    public function store(StoreImageRequest $request, StoreImage $storeImage): ImageResource
    {
        return ImageResource::make($storeImage->handle($request->user(), $request->file('image')));
    }

    public function show(Image $image): StreamedResponse
    {
        Gate::authorize('view', $image);

        $file = $image->file ?? abort(Response::HTTP_NOT_FOUND);
        $downloadName = pathinfo($image->original_name, PATHINFO_FILENAME).'.'.pathinfo($file->path, PATHINFO_EXTENSION);

        return Storage::disk(config('images.disk'))->response($file->path, $downloadName, [
            'Content-Type' => $file->mime_type,
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function destroy(Image $image, DeleteImage $deleteImage): Response
    {
        Gate::authorize('delete', $image);

        $deleteImage->handle($image);

        return response()->noContent();
    }
}
