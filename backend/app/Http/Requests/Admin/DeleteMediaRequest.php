<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class DeleteMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'path' => ['required', 'string', 'regex:/^media\/[A-Za-z0-9_\-\/.]+$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'path.required' => 'File path is required.',
            'path.regex'    => 'Path must be inside the media/ directory and contain only safe characters.',
        ];
    }
}
