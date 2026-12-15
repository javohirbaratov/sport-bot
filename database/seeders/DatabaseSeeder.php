<?php

namespace Database\Seeders;

use App\Models\Stage;
use App\Models\Task;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * TZ va taqdimotdagi 3 bosqich hamda namunaviy mashqlar.
     * Hududlar admin paneldan kiritiladi (lokal sinov uchun: DemoRegionSeeder).
     * Admin: php artisan admin:create
     */
    public function run(): void
    {
        $stages = [
            1 => ['Asosiy texnika va to\'pni boshqarish', true, [
                ['To\'pni bo\'ysundirish va nazorat qilish', "Sherigingiz yoki devordan qaytgan to'pni bir teginishda to'xtatib, nazoratga oling. 5 marta takrorlang."],
                ['Jonglyorlik', "To'pni oyoq va bosh bilan yerga tushirmasdan imkon qadar ko'p marta o'ynating."],
                ['Dribling', "To'pni 5 ta fishka (yoki shishalar) orasidan ilonsimon olib o'ting va qaytib keling."],
            ]],
            2 => ['Tezlik, yo\'nalish o\'zgartirish va zarba aniqligi', false, [
                ['Qisqa masofaga tezlanish', "20 metr masofaga to'p bilan maksimal tezlikda yuguring."],
                ['Yo\'nalishni keskin o\'zgartirish', "To'siqlar orasidan yo'nalishni keskin o'zgartirib, to'pni olib o'ting."],
                ['Aniq zarba', "Jarima maydonchasi chizig'idan darvozaning belgilangan burchaklariga 5 ta zarba bering."],
            ]],
            3 => ['O\'yin tafakkuri, qaror qabul qilish va kreativlik', false, [
                ['Tezkor qaror qabul qilish', "Sherik bilan 1x1 vaziyatda himoyachini aldab o'tib, zarba yoki uzatma bering."],
                ['Kreativ fintlar', "O'zingiz bilgan 3 xil fintni bajaring va har birini to'p bilan yakunlang."],
            ]],
        ];

        foreach ($stages as $number => [$title, $open, $tasks]) {
            $stage = Stage::query()->firstOrCreate(['number' => $number], ['title' => $title, 'is_open' => $open]);

            foreach ($tasks as $i => [$taskTitle, $description]) {
                Task::query()->firstOrCreate(
                    ['stage_id' => $stage->id, 'title' => $taskTitle],
                    ['description' => $description, 'position' => $i],
                );
            }
        }

        if (app()->isLocal()) {
            $this->call(DemoRegionSeeder::class);
        }
    }
}
