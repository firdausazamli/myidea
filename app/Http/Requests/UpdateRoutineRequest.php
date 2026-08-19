<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRoutineRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'time' => ['nullable', 'date_format:H:i', 'required_with:end_time'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:time'],
            'track_weekly' => ['sometimes', 'boolean'],
            'has_timer' => ['sometimes', 'boolean', function ($attribute, $value, $fail): void {
                if (! $value) {
                    return;
                }

                if (! $this->boolean('track_weekly')) {
                    $fail('A timer requires the routine to be tracked as a weekly goal.');
                }

                if (! $this->input('end_time')) {
                    $fail('A timer requires an end time.');
                }
            }],
        ];
    }
}
