<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\GradeRange;

class GradeRangesSeeder extends Seeder
{
    public function run(): void
    {
        GradeRange::insert([
            ['label' => '1-4 класс', 'created_at' => now(), 'updated_at' => now()],
            ['label' => '5-9 класс', 'created_at' => now(), 'updated_at' => now()],
            ['label' => '10-11 класс', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
