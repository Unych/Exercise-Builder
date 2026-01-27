<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class RecommendationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'text'  => ['required', 'string'],
            'image' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'text.required' => 'Recommendation text is required.',
            'text.string'   => 'Recommendation text must be a string.',
        ];
    }
}
