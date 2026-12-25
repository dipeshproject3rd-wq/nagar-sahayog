<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreComplaintUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's role:citizen middleware already checked access
    }

    public function rules(): array
    {
        return [
            'photo' => [
                'required', 'file', 'image', 'mimes:jpg,jpeg,png,webp',
                'max:'.(int) config('nagar.uploads.max_kb'),
                'dimensions:min_width=200,min_height=200,max_width=8000,max_height=8000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'photo.required' => 'Please choose a photo.',
            'photo.image' => 'The file must be a photo.',
            'photo.mimes' => 'Please upload a JPG, PNG or WebP photo.',
            'photo.max' => 'The photo is too large (maximum :max KB).',
            'photo.dimensions' => 'Please use a normal phone photo (between 200 and 8000 pixels on each side).',
        ];
    }
}
