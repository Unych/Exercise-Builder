<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            GradeRangesSeeder::class,
            DefaultUsersSeeder::class,
            DemoUsersSeeder::class,
            TrainerSeeder::class,
            RecommendationSeeder::class,
            TrainerChainSeeder::class,
            DemoSessionsSeeder::class,
        ]);
    }
}
