<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\GradeRange;

class UsersTableSeeder extends Seeder
{
    public function run(): void
    {
        $grade = GradeRange::first();

        User::create([
            'name'           => 'Admin',
            'email'          => '',
            'password'       => Hash::make(''),
            'role'           => User::ROLE_ADMIN,
            'is_active'      => true,
            'is_blocked'     => false,
            'grade_range_id' => $grade?->id,
        ]);

        User::create([
            'name'           => 'Student',
            'email'          => '',
            'password'       => Hash::make(''),
            'role'           => User::ROLE_STUDENT,
            'is_active'      => true,
            'is_blocked'     => false,
            'grade_range_id' => $grade?->id,
        ]);
    }
}
