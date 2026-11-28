<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

/** Query parameters. */
class TrainerListRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'category' => ['nullable', 'string'],
            'type' => ['nullable', 'string'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ];
    }

    public function filters(): array
    {
        return array_filter($this->only(['category', 'type']));
    }

    public function perPage(): int
    {
        return $this->input('limit', 200);
    }
}
