<?php

namespace App\Http\Requests;

use App\Enums\ComplaintStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateComplaintStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('updateStatus', $this->route('complaint'));
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ComplaintStatus::class)],
            'note' => [
                'nullable', 'string', 'max:1000',
                Rule::requiredIf(fn () => in_array(
                    $this->input('status'),
                    [ComplaintStatus::Resolved->value, ComplaintStatus::Rejected->value],
                    true,
                )),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'note.required' => 'Please write a short note: what was done, or why it was rejected.',
        ];
    }
}
