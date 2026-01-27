<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class FinishChainSessionItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'correct_answers' => 'required|integer|min:0',
            'total_answers'   => 'required|integer|min:0',
        ];
    }
}
