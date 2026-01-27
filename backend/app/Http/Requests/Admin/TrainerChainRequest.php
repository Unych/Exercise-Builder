<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class TrainerChainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'               => 'required|string|max:255',

            'trainers'           => 'required|array|min:1',
            'trainers.*'         => 'integer|exists:trainers,id',

            'grade_range_id'     => 'required|integer|exists:grade_ranges,id',

            'recommendation_ids'     => 'required|array|size:3',
            'recommendation_ids.1'   => 'required|array|min:1',
            'recommendation_ids.2'   => 'required|array|min:1',
            'recommendation_ids.3'   => 'required|array|min:1',

            'recommendation_ids.1.*' => 'integer|exists:recommendations,id',
            'recommendation_ids.2.*' => 'integer|exists:recommendations,id',
            'recommendation_ids.3.*' => 'integer|exists:recommendations,id',

            'is_active'          => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Chain name is required.',
            'name.string'   => 'Chain name must be a string.',
            'name.max'      => 'Chain name may not exceed 255 characters.',

            'trainers.required' => 'Trainers list is required.',
            'trainers.array'    => 'Trainers must be an array.',
            'trainers.min'      => 'At least one trainer must be selected.',
            'trainers.*.integer'=> 'Each trainer ID must be an integer.',
            'trainers.*.exists' => 'One or more selected trainers do not exist.',

            'grade_range_id.required' => 'Grade range is required.',
            'grade_range_id.integer'  => 'Grade range ID must be an integer.',
            'grade_range_id.exists'   => 'Selected grade range does not exist.',

            'recommendation_ids.required' => 'Recommendations are required.',
            'recommendation_ids.array'    => 'Recommendations must be an object with 3 blocks.',
            'recommendation_ids.size'     => 'Recommendations must contain exactly 3 blocks (1, 2, 3).',

            'recommendation_ids.1.required' => 'Recommendations for attempt 1 are required.',
            'recommendation_ids.2.required' => 'Recommendations for attempt 2 are required.',
            'recommendation_ids.3.required' => 'Recommendations for attempt 3 are required.',

            'recommendation_ids.1.array' => 'Attempt 1 recommendations must be an array.',
            'recommendation_ids.2.array' => 'Attempt 2 recommendations must be an array.',
            'recommendation_ids.3.array' => 'Attempt 3 recommendations must be an array.',

            'recommendation_ids.1.min' => 'Attempt 1 must contain at least one recommendation.',
            'recommendation_ids.2.min' => 'Attempt 2 must contain at least one recommendation.',
            'recommendation_ids.3.min' => 'Attempt 3 must contain at least one recommendation.',

            'recommendation_ids.1.*.integer' => 'Each recommendation ID in attempt 1 must be an integer.',
            'recommendation_ids.2.*.integer' => 'Each recommendation ID in attempt 2 must be an integer.',
            'recommendation_ids.3.*.integer' => 'Each recommendation ID in attempt 3 must be an integer.',

            'recommendation_ids.1.*.exists' => 'One or more recommendations in attempt 1 do not exist.',
            'recommendation_ids.2.*.exists' => 'One or more recommendations in attempt 2 do not exist.',
            'recommendation_ids.3.*.exists' => 'One or more recommendations in attempt 3 do not exist.',

            'is_active.boolean' => 'is_active must be true or false.',
        ];
    }
}
