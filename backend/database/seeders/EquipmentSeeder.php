<?php

namespace Database\Seeders;

use App\Enums\EquipmentCategory;
use App\Enums\EquipmentStatus;
use App\Enums\VehicleType;
use App\Models\Firehouse;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EquipmentSeeder extends Seeder
{
    public function run(): void
    {
        $firehouse = Firehouse::first();
        $gbaId = Vehicle::where('type', VehicleType::GBA->value)->value('id');
        $gcbaId = Vehicle::where('type', VehicleType::GCBA->value)->value('id');
        $gbartId = Vehicle::where('type', VehicleType::GBART->value)->value('id');

        $now = Carbon::now();
        $today = Carbon::today();

        // 10 realistycznych pozycji sprzętu OSP Gdynia (na pojazdach i w magazynie)
        // z miksem: przeglądy wygasające, przeterminowany przegląd, niskie stany magazynowe i sprzęt w serwisie.
        $records = [
            [
                'vehicle_id' => $gbaId,
                'category' => EquipmentCategory::BREATHING_APPARATUS->value,
                'name' => 'Aparat ODO Dräger PSS 4000 z butlą kompozytową',
                'inventory_number' => 'OSP-ODO-001',
                'serial_number' => 'DRG-4000-8812',
                'quantity' => 4,
                'min_quantity' => 4,
                'unit' => 'kpl.',
                'location' => 'Kabina załogi — GBA 339[G]41',
                'status' => EquipmentStatus::OPERATIONAL->value,
                'last_inspection_at' => $today->copy()->subYear()->addDays(8)->toDateString(),
                'inspection_expires_at' => $today->copy()->addDays(8)->toDateString(),
                'notes' => 'Legalizacja masek i automatów oddechowych za 8 dni.',
            ],
            [
                'vehicle_id' => $gbartId,
                'category' => EquipmentCategory::HYDRAULIC_RESCUE->value,
                'name' => 'Zestaw narzędzi hydraulicznych Lukas (rozpieracz + nożyce)',
                'inventory_number' => 'OSP-RT-001',
                'serial_number' => 'LUK-7721-PL',
                'quantity' => 1,
                'min_quantity' => 1,
                'unit' => 'kpl.',
                'location' => 'Skrytka 1 — GBARt 339[G]43',
                'status' => EquipmentStatus::MAINTENANCE->value,
                'last_inspection_at' => $today->copy()->subYear()->subDays(10)->toDateString(),
                'inspection_expires_at' => $today->copy()->subDays(10)->toDateString(),
                'notes' => 'PILNE — przegląd roczny po terminie, oddane do autoryzowanego serwisu.',
            ],
            [
                'vehicle_id' => $gbaId,
                'category' => EquipmentCategory::MEDICAL->value,
                'name' => 'Defibrylator AED Philips HeartStart FRx + torba PSP R1',
                'inventory_number' => 'OSP-MED-001',
                'serial_number' => 'PHL-FRX-3309',
                'quantity' => 1,
                'min_quantity' => 1,
                'unit' => 'kpl.',
                'location' => 'Skrytka medyczna — GBA 339[G]41',
                'status' => EquipmentStatus::OPERATIONAL->value,
                'last_inspection_at' => $today->copy()->subMonths(11)->toDateString(),
                'inspection_expires_at' => $today->copy()->addDays(22)->toDateString(),
                'notes' => 'Zbliża się termin ważności elektrod AED.',
            ],
            [
                'vehicle_id' => $gbaId,
                'category' => EquipmentCategory::COMMUNICATION->value,
                'name' => 'Detektor wielogazowy Dräger X-am 2500',
                'inventory_number' => 'OSP-POM-002',
                'serial_number' => 'DRG-XAM-5510',
                'quantity' => 2,
                'min_quantity' => 2,
                'unit' => 'szt.',
                'location' => 'Kabina dowódcy — GBA 339[G]41',
                'status' => EquipmentStatus::OPERATIONAL->value,
                'last_inspection_at' => $today->copy()->subMonths(6)->addDays(16)->toDateString(),
                'inspection_expires_at' => $today->copy()->addDays(16)->toDateString(),
                'notes' => 'Wymagana okresowa kalibracja co 6 miesięcy.',
            ],
            [
                'vehicle_id' => $gcbaId,
                'category' => EquipmentCategory::PUMPS_AND_HOSES->value,
                'name' => 'Motopompa szlamowa Honda WT 40X',
                'inventory_number' => 'OSP-PMP-003',
                'serial_number' => 'HND-WT40-1044',
                'quantity' => 1,
                'min_quantity' => 1,
                'unit' => 'szt.',
                'location' => 'Skrytka tylna — GCBA 339[G]42',
                'status' => EquipmentStatus::OPERATIONAL->value,
                'last_inspection_at' => $today->copy()->subMonths(5)->toDateString(),
                'inspection_expires_at' => $today->copy()->addMonths(7)->toDateString(),
                'notes' => 'Po wymianie oleju i filtra powietrza.',
            ],
            [
                'vehicle_id' => $gbartId,
                'category' => EquipmentCategory::CUTTING_AND_DEMOLITION->value,
                'name' => 'Pilarka spalinowa do drewna Stihl MS 462',
                'inventory_number' => 'OSP-PIL-004',
                'serial_number' => 'STL-462-9012',
                'quantity' => 2,
                'min_quantity' => 2,
                'unit' => 'szt.',
                'location' => 'Skrytka 3 — GBARt 339[G]43',
                'status' => EquipmentStatus::OPERATIONAL->value,
                'last_inspection_at' => $today->copy()->subMonths(3)->toDateString(),
                'inspection_expires_at' => $today->copy()->addMonths(9)->toDateString(),
                'notes' => 'Łańcuchy naostrzone, zapas mieszanki uzupełniony.',
            ],
            [
                'vehicle_id' => null,
                'category' => EquipmentCategory::PUMPS_AND_HOSES->value,
                'name' => 'Węże tłoczne W-52 (20 m) — zapas magazynowy',
                'inventory_number' => 'OSP-MAG-010',
                'serial_number' => null,
                'quantity' => 4,
                'min_quantity' => 8,
                'unit' => 'szt.',
                'location' => 'Magazyn główny — regał A',
                'status' => EquipmentStatus::OPERATIONAL->value,
                'last_inspection_at' => null,
                'inspection_expires_at' => null,
                'notes' => 'Niski stan po ostatnich działaniach — zaplanować zakup 4 odcinków.',
            ],
            [
                'vehicle_id' => null,
                'category' => EquipmentCategory::PUMPS_AND_HOSES->value,
                'name' => 'Środek pianotwórczy Roteor (koncentrat)',
                'inventory_number' => 'OSP-MAG-011',
                'serial_number' => null,
                'quantity' => 20,
                'min_quantity' => 60,
                'unit' => 'l',
                'location' => 'Magazyn chemiczny — kanistry',
                'status' => EquipmentStatus::OPERATIONAL->value,
                'last_inspection_at' => null,
                'inspection_expires_at' => null,
                'notes' => 'Niski stan magazynowy — domówić 2 kanistry po 20 l.',
            ],
            [
                'vehicle_id' => null,
                'category' => EquipmentCategory::OTHER->value,
                'name' => 'Sorbent uniwersalny Compact (worki 20 kg)',
                'inventory_number' => 'OSP-MAG-012',
                'serial_number' => null,
                'quantity' => 120,
                'min_quantity' => 60,
                'unit' => 'kg',
                'location' => 'Magazyn główny — paleta 2',
                'status' => EquipmentStatus::OPERATIONAL->value,
                'last_inspection_at' => null,
                'inspection_expires_at' => null,
                'notes' => 'Stan pełny.',
            ],
            [
                'vehicle_id' => $gbaId,
                'category' => EquipmentCategory::COMMUNICATION->value,
                'name' => 'Radiotelefon nasobny Motorola DP4600e',
                'inventory_number' => 'OSP-RAD-006',
                'serial_number' => 'MOT-DP46-6620',
                'quantity' => 1,
                'min_quantity' => 1,
                'unit' => 'szt.',
                'location' => 'Ładowarka w garażu — GBA 339[G]41',
                'status' => EquipmentStatus::DAMAGED->value,
                'last_inspection_at' => null,
                'inspection_expires_at' => null,
                'notes' => 'Uszkodzone gniazdo mikrofonogłośnika — do naprawy.',
            ],
        ];

        $rows = array_map(fn (array $row) => [
            'firehouse_id' => $firehouse->id,
            ...$row,
            'created_at' => $now,
            'updated_at' => $now,
        ], $records);

        DB::table('equipment')->insert($rows);
    }
}
