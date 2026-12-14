<?php

namespace Database\Seeders;

use App\Models\Sport;
use App\Models\Task;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Boshlang'ich sport turlari va namunaviy topshiriqlar.
     * Admin foydalanuvchi alohida yaratiladi: php artisan admin:create
     */
    public function run(): void
    {
        $sports = [
            'Futbol' => [
                ['11 metrlik jarima zarbasi', "11 metrlik nuqtadan jarima zarbasini teping. Video to'pga zarba berilishidan to'p darvozaga kirgunicha to'liq ko'rinsin."],
                ['To\'p o\'ynatish', "To'pni oyoqda yerga tushirmasdan kamida 20 marta o'ynating."],
            ],
            'Basketbol' => [
                ['Jarima chizig\'idan otish', "Jarima chizig'idan ketma-ket 5 marta to'p oting."],
            ],
            'Voleybol' => [],
            'Yengil atletika' => [],
        ];

        $position = 0;
        foreach ($sports as $name => $tasks) {
            $sport = Sport::query()->firstOrCreate(['name' => $name], ['position' => $position++]);

            foreach ($tasks as $i => [$title, $description]) {
                Task::query()->firstOrCreate(
                    ['sport_id' => $sport->id, 'title' => $title],
                    ['description' => $description, 'position' => $i],
                );
            }
        }
    }
}
