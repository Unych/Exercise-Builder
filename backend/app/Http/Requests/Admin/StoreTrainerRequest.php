<?php

namespace App\Http\Requests\Admin;

use App\Models\Trainer;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class StoreTrainerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'          => ['required', 'string', 'max:255', 'unique:trainers,name'],
            'description'   => ['nullable', 'string'],

            'type' => ['required', 'string', Rule::in(Trainer::getAvailableTypes()),],
            'category'      => ['required', 'string'],

            'instructions'  => ['nullable', 'string'],
            'is_active'     => ['boolean'],
            'timer'         => ['boolean'],

            'icon'          => ['nullable', 'string'],
            'image'         => ['nullable', 'string'],
            'video'         => ['nullable', 'string'],
            'audio'         => ['nullable', 'string'],

            'mechanic_config' => ['required', 'array'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'  => 'Name is required.',
            'name.string'    => 'Name must be a string.',
            'name.max'       => 'Name must not exceed 255 characters.',
            'name.unique'    => 'A trainer with this name already exists.',

            'description.string' => 'Description must be a valid string.',

            'type.required'     => 'Trainer type is required.',
            'type.in'           => 'The specified trainer type does not exist.',
            'category.required' => 'Category is required.',

            'instructions.string' => 'Instructions must be a valid text.',
            'is_active.boolean'   => 'is_active must be true or false.',
            'timer.boolean'       => 'timer must be true or false.',

            'icon.string'  => 'Icon must be a string.',
            'image.string' => 'Image must be a string.',
            'video.string' => 'Video must be a string.',
            'audio.string' => 'Audio must be a string.',

            'mechanic_config.required' => 'Mechanic configuration is required.',
            'mechanic_config.array'    => 'Mechanic configuration must be a valid JSON structure.',
        ];
    }
}
