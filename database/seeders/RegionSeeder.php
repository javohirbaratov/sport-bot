<?php

namespace Database\Seeders;

use App\Models\Mahalla;
use App\Models\Region;
use Illuminate\Database\Seeder;

/**
 * Samarqand viloyati: 2 shahar, 14 tuman va ularning mahallalari.
 * Mahallalar database/data/mahallas.json dan (buyurtmachi bergan ro'yxatdan,
 * lotin yozuviga o'girilgan). Qayta ishga tushirish xavfsiz — mavjudlari takrorlanmaydi.
 */
class RegionSeeder extends Seeder
{
    public function run(): void
    {
        $cities = ['Samarqand shahri', "Kattaqo'rg'on shahri"];
        $districts = [
            "Bulung'ur tumani", 'Ishtixon tumani', 'Jomboy tumani', "Kattaqo'rg'on tumani", 'Narpay tumani',
            'Nurobod tumani', 'Oqdaryo tumani', 'Paxtachi tumani', 'Payariq tumani', "Pastdarg'om tumani",
            "Qo'shrabot tumani", 'Samarqand tumani', 'Toyloq tumani', 'Urgut tumani',
        ];

        foreach ($cities as $i => $name) {
            Region::query()->firstOrCreate(['name' => $name], ['type' => 'city', 'position' => $i]);
        }
        foreach ($districts as $i => $name) {
            Region::query()->firstOrCreate(['name' => $name], ['type' => 'district', 'position' => $i]);
        }

        $data = json_decode((string) file_get_contents(database_path('data/mahallas.json')), true) ?: [];

        foreach ($data as $regionName => $mahallas) {
            $region = Region::query()->where('name', $regionName)->first();
            if ($region === null) {
                continue;
            }

            $existing = $region->mahallas()->pluck('name')->map(fn ($n) => mb_strtolower($n))->flip();
            $rows = collect($mahallas)
                ->reject(fn ($name) => $existing->has(mb_strtolower($name)))
                ->map(fn ($name) => ['region_id' => $region->id, 'name' => $name, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

            foreach ($rows->chunk(500) as $chunk) {
                Mahalla::query()->insert($chunk->values()->all());
            }
        }
    }
}
