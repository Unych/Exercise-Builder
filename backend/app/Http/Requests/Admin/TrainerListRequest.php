<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class TrainerListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category' => ['nullable', 'string'],
            'type'     => ['nullable', 'string'],
            'active'   => ['nullable', 'boolean'],
            'limit'    => ['nullable', 'integer', 'min:1', 'max:200'],
        ];
    }

    public function filters(): array
    {
        return array_filter($this->only([
            'category',
            'type',
            'active'
        ]));
    }

    public function limit(): int
    {
        return $this->input('limit', 20);
    }
}
