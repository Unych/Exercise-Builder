<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

/** Query parameters. */
class TrainerChainListRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'grade' => ['nullable', 'integer', 'exists:grade_ranges,id'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ];
    }

    public function grade(): ?int
    {
        return $this->input('grade');
    }

    public function perPage(): int
    {
        return $this->input('limit', 20);
    }
}
