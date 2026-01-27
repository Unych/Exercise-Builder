<?php

namespace App\Http\Requests\Admin;

use App\Models\Trainer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTrainerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $trainerId = $this->trainer->id ?? null;

        return [
            'name'          => ['sometimes', 'string', 'max:255', "unique:trainers,name,{$trainerId}"],
            'description'   => ['sometimes', 'nullable', 'string'],

            'type'          => ['sometimes', 'string', Rule::in(Trainer::getAvailableTypes()),],
            'category'      => ['sometimes', 'string'],

            'instructions'  => ['sometimes', 'nullable', 'string'],
            'is_active'     => ['sometimes', 'boolean'],
            'timer'         => ['sometimes', 'boolean'],

            'icon'          => ['sometimes', 'nullable', 'string'],
            'image'         => ['sometimes', 'nullable', 'string'],
            'video'         => ['sometimes', 'nullable', 'string'],
            'audio'         => ['sometimes', 'nullable', 'string'],

            'mechanic_config' => ['sometimes', 'array'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.string'         => 'Trainer name must be a string.',
            'name.unique'         => 'A trainer with this name already exists.',
            'type.in'             => 'The specified trainer type does not exist.',
            'instructions.string' => 'Instructions must be a valid string.',
            'is_active.boolean'   => 'is_active must be true or false.',
            'timer.boolean'       => 'timer must be true or false.',

            'mechanic_config.array' => 'Mechanic config must be a valid JSON object.',
        ];
    }
}
