<?php

namespace App\Http\Requests;

use App\Enums\LocationSource;
use App\Support\Geo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'upload_token' => ['required', 'uuid'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'ward_no' => ['nullable', 'integer', 'between:1,'.(int) config('nagar.wards')],
            'landmark' => ['nullable', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'location_source' => ['required', Rule::enum(LocationSource::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'upload_token.required' => 'Please add a photo of the problem.',
            'upload_token.uuid' => 'Please add the photo again.',
            'category_id.required' => 'Please choose a category.',
            'latitude.required' => 'Please set the location on the map.',
            'longitude.required' => 'Please set the location on the map.',
            'location_source.required' => 'Please set the location on the map.',
        ];
    }

    /** Runs after the rules above pass: the location must be inside the municipality. */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['latitude', 'longitude'])) {
                    return;
                }

                if (! Geo::withinServiceArea((float) $this->input('latitude'), (float) $this->input('longitude'))) {
                    $validator->errors()->add(
                        'latitude',
                        'This location is outside the '.config('nagar.municipality').' service area.',
                    );
                }
            },
        ];
    }
}
