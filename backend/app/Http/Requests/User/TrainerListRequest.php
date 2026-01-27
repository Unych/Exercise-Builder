<?php

namespace App\Http\Requests\User;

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
            'category'   => ['nullable', 'string'],
            'type'       => ['nullable', 'string'],
            'limit'      => ['nullable', 'integer', 'min:1', 'max:200'],
        ];
    }

    public function validatedFilters(): array
    {
        return array_filter($this->only(['category', 'type']));
    }

    public function limit(): int
    {
        return $this->input('limit', 200);
    }
}
