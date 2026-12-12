<?php

namespace Database\Seeders;

use App\Enums\VehicleStatus;
use App\Enums\VehicleType;
use App\Models\Firehouse;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VehicleSeeder extends Seeder
{
    public function run(): void
    {
        $firehouse = Firehouse::first();
        $now = Carbon::now();
        $today = Carbon::today();

        // 3 realistyczne samochody pożarnicze OSP Gdynia (GBA, GCBA, GBARt)
        // z miksem terminów pod symulację alertów: wygasający przegląd, wygasające OC/AC i przeterminowany przegląd.
        DB::table('vehicles')->insert([
            [
                'firehouse_id' => $firehouse->id,
                'operational_number' => '339[G]41',
                'type' => VehicleType::GBA->value,
                'name' => 'MAN TGM 13.290 (GBA 3/16)',
                'registration_number' => 'GA 41998',
                'vin' => 'WMAN16ZZ2MY418901',
                'production_year' => 2021,
                'water_capacity_liters' => 3000,
                'crew_capacity' => 6,
                'status' => VehicleStatus::OPERATIONAL->value,
                'inspection_expires_at' => $today->copy()->addDays(11)->toDateString(),
                'insurance_expires_at' => $today->copy()->addMonths(7)->toDateString(),
                'insurance_policy_number' => 'PZU/OSP/2026/041',
                'notes' => 'Pierwszowyjazdowy GBA — umówić badanie techniczne w OSKP.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'firehouse_id' => $firehouse->id,
                'operational_number' => '339[G]42',
                'type' => VehicleType::GCBA->value,
                'name' => 'Scania P450 (GCBA 5/32)',
                'registration_number' => 'GA 77214',
                'vin' => 'YS2P4X20005591234',
                'production_year' => 2023,
                'water_capacity_liters' => 5000,
                'crew_capacity' => 6,
                'status' => VehicleStatus::OPERATIONAL->value,
                'inspection_expires_at' => $today->copy()->addMonths(9)->toDateString(),
                'insurance_expires_at' => $today->copy()->addDays(19)->toDateString(),
                'insurance_policy_number' => 'WARTA/OSP/2025/882',
                'notes' => 'Ciężki wóz gaśniczy — zbliża się odnowienie polisy OC/AC.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'firehouse_id' => $firehouse->id,
                'operational_number' => '339[G]43',
                'type' => VehicleType::GBART->value,
                'name' => 'Renault Midlum 300 (GBARt 2,5/24)',
                'registration_number' => 'GA 28501',
                'vin' => 'VF644AEA000017654',
                'production_year' => 2018,
                'water_capacity_liters' => 2500,
                'crew_capacity' => 6,
                'status' => VehicleStatus::MAINTENANCE->value,
                'inspection_expires_at' => $today->copy()->subDays(6)->toDateString(),
                'insurance_expires_at' => $today->copy()->addMonths(5)->toDateString(),
                'insurance_policy_number' => 'PZU/OSP/2026/043',
                'notes' => 'Zestaw ratownictwa technicznego Lukas — przegląd po terminie, pojazd na warsztacie.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }
}
