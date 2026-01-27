<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UploadMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'max:102400', // 100MB
                'mimes:jpg,jpeg,png,gif,svg,mp4,mp3,wav'
            ]
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'File is required.',
            'file.file'     => 'Invalid file upload.',
            'file.max'      => 'Max file size is 10MB.',
            'file.mimes'    => 'Unsupported file format.'
        ];
    }
}
