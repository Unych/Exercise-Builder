<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            GradeRangesSeeder::class,
            UsersTableSeeder::class,
            DemoUsersSeeder::class,
            TrainerSeeder::class,
            RecommendationSeeder::class,
            TrainerChainSeeder::class,
        ]);
    }
}
