<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\GradeRange;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DefaultUsersSeeder extends Seeder
{
    public function run(): void
    {
        $grade = GradeRange::first();

        foreach ([UserRole::Admin->value => 'Admin', UserRole::Student->value => 'Student'] as $role => $name) {
            $email = $role.'@example.test';
            if (! User::where('email', $email)->exists()) {
                User::factory()->unverified()->create([
                    'email' => $email,
                    'name' => $name,
                    'password' => Hash::make('DemoPassword123!'),
                    'remember_token' => null,
                    'role' => $role,
                    'grade_range_id' => $grade?->id,
                ]);
            }
        }
    }
}
