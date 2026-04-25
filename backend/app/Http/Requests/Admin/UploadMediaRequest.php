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
                'max:102400',
                'mimes:jpg,jpeg,png,gif,webp,mp4,webm,mp3,wav,ogg',
            ]
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'File is required.',
            'file.file'     => 'Invalid file upload.',
            'file.max'      => 'Max file size is 100MB.',
            'file.mimes'    => 'Unsupported file format.'
        ];
    }
}
