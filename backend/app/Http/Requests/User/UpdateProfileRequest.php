<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'                  => 'required|string|max:255',
            'email'                 => 'required|string|email|max:255|unique:users,email,' . $this->user()->id,
            'current_password'      => 'required_with:new_password',
            'new_password'          => 'nullable|string|min:8|confirmed',
            'birthday'              => 'nullable|date',
        ];
    }
}
