<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

/** @mixin User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Keep model date serialization and omit attributes absent after registration.
        $data = Arr::only($this->resource->attributesToArray(), [
            'id',
            'name',
            'email',
            'email_verified_at',
            'photo',
            'role',
            'is_active',
            'is_blocked',
            'block_reason',
            'blocked_at',
            'blocked_by',
            'birthday',
            'grade_range_id',
            'created_at',
            'updated_at',
            'last_login_at',
        ]);

        if ($this->resource->relationLoaded('gradeRange')) {
            $data['grade_range'] = $this->resource->getRelation('gradeRange')?->toArray();
        }

        return $data;
    }
}
