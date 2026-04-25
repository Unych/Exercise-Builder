<?php

namespace Database\Seeders;

use App\Models\GradeRange;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUsersSeeder extends Seeder
{
    private const COUNT = 5;

    private const FIRST_NAMES = [
        'Иван', 'Мария', 'Алексей', 'Анна', 'Дмитрий', 'Елена', 'Сергей', 'Ольга',
        'Никита', 'Екатерина', 'Артём', 'Полина', 'Максим', 'Дарья', 'Кирилл',
        'София', 'Роман', 'Виктория', 'Андрей', 'Алиса',
    ];

    private const LAST_NAMES = [
        'Иванов', 'Петров', 'Смирнов', 'Кузнецов', 'Попов', 'Соколов', 'Лебедев',
        'Козлов', 'Новиков', 'Морозов', 'Волков', 'Соловьёв', 'Васильев',
        'Зайцев', 'Павлов', 'Семёнов', 'Голубев', 'Виноградов', 'Богданов', 'Воробьёв',
    ];

    public function run(): void
    {
        $gradeRangeIds = GradeRange::pluck('id')->all();

        for ($i = 1; $i <= self::COUNT; $i++) {
            $first = self::FIRST_NAMES[array_rand(self::FIRST_NAMES)];
            $last  = self::LAST_NAMES[array_rand(self::LAST_NAMES)];

            User::firstOrCreate(
                ['email' => ''],
                [
                    'name'           => "{$first} {$last}",
                    'password'       => Hash::make(self::passwordFor($i)),
                    'role'           => User::ROLE_STUDENT,
                    'is_active'      => true,
                    'is_blocked'     => false,
                    'grade_range_id' => $gradeRangeIds ? $gradeRangeIds[array_rand($gradeRangeIds)] : null,
                    'birthday'       => now()->subYears(random_int(8, 17))->subDays(random_int(0, 364))->toDateString(),
                ]
            );
        }
    }

    public static function passwordFor(int $index): string
    {
        return '';
    }
}
