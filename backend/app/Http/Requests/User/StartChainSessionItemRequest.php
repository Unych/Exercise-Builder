<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class StartChainSessionItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trainer_id' => 'required|integer|exists:trainers,id',
        ];
    }
}
