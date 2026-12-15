<?php

namespace Database\Seeders;

use App\Models\Region;
use Illuminate\Database\Seeder;

/**
 * VAQTINCHA: lokal sinov uchun namunaviy hududlar (Samarqand viloyati).
 * Haqiqiy 2 shahar va 13 tuman ro'yxati buyurtmachidan olingach, admin paneldan
 * yoki shu fayl orqali almashtiriladi.
 */
class DemoRegionSeeder extends Seeder
{
    public function run(): void
    {
        $cities = ['Samarqand shahri', 'Kattaqo\'rg\'on shahri'];
        $districts = [
            'Bulung\'ur tumani', 'Ishtixon tumani', 'Jomboy tumani', 'Kattaqo\'rg\'on tumani', 'Narpay tumani',
            'Nurobod tumani', 'Oqdaryo tumani', 'Paxtachi tumani', 'Payariq tumani', 'Pastdarg\'om tumani',
            'Samarqand tumani', 'Toyloq tumani', 'Urgut tumani',
        ];

        foreach ($cities as $i => $name) {
            Region::query()->firstOrCreate(['name' => $name], ['type' => 'city', 'position' => $i]);
        }
        foreach ($districts as $i => $name) {
            Region::query()->firstOrCreate(['name' => $name], ['type' => 'district', 'position' => $i]);
        }
    }
}
