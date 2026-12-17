<?php

declare(strict_types=1);

namespace App\Http\Requests\Image;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreImageRequest extends FormRequest
{
    public function rules(): array
    {
        $maxDimension = config('images.max_dimension');

        return [
            'image' => [
                'required',
                'file',
                'mimetypes:image/jpeg,image/png',
                'max:'.config('images.max_size_kb'),
                Rule::dimensions()->maxWidth($maxDimension)->maxHeight($maxDimension),
            ],
        ];
    }
}
