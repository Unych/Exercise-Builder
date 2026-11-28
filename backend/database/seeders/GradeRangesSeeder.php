<?php

namespace Database\Seeders;

use App\Models\GradeRange;
use Illuminate\Database\Seeder;

class GradeRangesSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['1-4 класс', '5-9 класс', '10-11 класс'] as $label) {
            if (! GradeRange::where('label', $label)->exists()) {
                GradeRange::factory()->create(['label' => $label]);
            }
        }
    }
}
