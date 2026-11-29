<?php

namespace Tests\Feature;

use App\Enums\EquipmentCategory;
use App\Enums\EquipmentStatus;
use App\Models\Account;
use App\Models\Equipment;
use App\Models\Firehouse;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);
    }

    public function test_quartermaster_can_manage_equipment_stock_inspections_and_view_alerts(): void
    {
        $firehouse = Firehouse::factory()->create();
        $otherFirehouse = Firehouse::factory()->create();

        $quartermasterAccount = Account::factory()->create();
        $quartermasterUser = User::factory()->create([
            'account_id' => $quartermasterAccount->id,
            'firehouse_id' => $firehouse->id,
        ]);
        $quartermasterUser->roles()->attach(Role::where('name', 'quartermaster')->firstOrFail()->id);

        $vehicle = Vehicle::factory()->create(['firehouse_id' => $firehouse->id, 'operational_number' => '339[G]41']);
        $otherVehicle = Vehicle::factory()->create(['firehouse_id' => $otherFirehouse->id]);

        // Nie można przypisać pojazdu z innej jednostki -> 422
        $this->actingAs($quartermasterAccount, 'sanctum')
            ->postJson('/api/admin/equipment', [
                'vehicle_id' => $otherVehicle->id,
                'category' => EquipmentCategory::BREATHING_APPARATUS->value,
                'name' => 'Aparat ODO',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('vehicle_id');

        // 1. Dodanie sprzętu na pojazd z wygasającym przeglądem za 12 dni
        $createRes = $this->actingAs($quartermasterAccount, 'sanctum')
            ->postJson('/api/admin/equipment', [
                'vehicle_id' => $vehicle->id,
                'category' => EquipmentCategory::BREATHING_APPARATUS->value,
                'name' => 'Aparat ODO Dräger PSS 4000',
                'inventory_number' => 'OSP-ODO-100',
                'quantity' => 4,
                'min_quantity' => 4,
                'unit' => 'kpl.',
                'last_inspection_at' => today()->subYear()->addDays(12)->toDateString(),
                'inspection_expires_at' => today()->addDays(12)->toDateString(),
            ])
            ->assertCreated()
            ->assertJsonPath('data.vehicle.operational_number', '339[G]41')
            ->assertJsonPath('data.inspection.status', 'expiring_soon')
            ->assertJsonPath('data.inspection.days_remaining', 12)
            ->assertJsonPath('data.stock.is_low_stock', false)
            ->assertJsonPath('data.has_alerts', true);

        $equipmentId = $createRes->json('data.id');

        // Dodatkowe pozycje: przeterminowany przegląd + niski stan magazynowy + pozycja w pełni OK
        Equipment::factory()->expiredInspection(7)->create([
            'firehouse_id' => $firehouse->id,
            'name' => 'Zestaw Lukas',
            'quantity' => 1,
            'min_quantity' => 1,
        ]);
        Equipment::factory()->lowStock(2, 6)->create([
            'firehouse_id' => $firehouse->id,
            'vehicle_id' => null,
            'name' => 'Węże W-52',
            'inspection_expires_at' => null,
        ]);
        Equipment::factory()->create([
            'firehouse_id' => $firehouse->id,
            'name' => 'Sorbent',
            'quantity' => 100,
            'min_quantity' => 50,
            'inspection_expires_at' => today()->addMonths(8)->toDateString(),
        ]);

        // 2. Raport alertów /api/admin/equipment/alerts?days=30
        $this->actingAs($quartermasterAccount, 'sanctum')
            ->getJson('/api/admin/equipment/alerts?days=30')
            ->assertOk()
            ->assertJsonPath('summary.total_alerts', 3)
            ->assertJsonPath('summary.expired_inspection_count', 1)
            ->assertJsonPath('summary.expiring_inspection_count', 1)
            ->assertJsonPath('summary.low_stock_count', 1);

        // 3. Filtrowanie po low_stock=true oraz location_scope=warehouse
        $this->actingAs($quartermasterAccount, 'sanctum')
            ->getJson('/api/admin/equipment?low_stock=true&location_scope=warehouse')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Węże W-52');

        // 4. Edycja: aktualizacja przeglądu i stanu magazynowego -> has_alerts = false
        $this->actingAs($quartermasterAccount, 'sanctum')
            ->patchJson("/api/admin/equipment/{$equipmentId}", [
                'last_inspection_at' => today()->toDateString(),
                'inspection_expires_at' => today()->addYear()->toDateString(),
                'status' => EquipmentStatus::OPERATIONAL->value,
            ])
            ->assertOk()
            ->assertJsonPath('data.inspection.status', 'valid')
            ->assertJsonPath('data.has_alerts', false);

        // 5. Usunięcie pozycji
        $this->actingAs($quartermasterAccount, 'sanctum')
            ->deleteJson("/api/admin/equipment/{$equipmentId}")
            ->assertOk();

        $this->assertDatabaseMissing('equipment', ['id' => $equipmentId]);
    }

    public function test_firefighter_can_view_equipment_readonly_but_cannot_modify(): void
    {
        $firehouse = Firehouse::factory()->create();
        $firefighterAccount = Account::factory()->create();
        $firefighterUser = User::factory()->create([
            'account_id' => $firefighterAccount->id,
            'firehouse_id' => $firehouse->id,
        ]);
        $firefighterUser->roles()->attach(Role::where('name', 'firefighter')->firstOrFail()->id);

        Equipment::factory()->create(['firehouse_id' => $firehouse->id]);

        $this->actingAs($firefighterAccount, 'sanctum')
            ->getJson('/api/equipment')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($firefighterAccount, 'sanctum')
            ->getJson('/api/admin/equipment')
            ->assertStatus(403);

        $this->actingAs($firefighterAccount, 'sanctum')
            ->postJson('/api/admin/equipment', [
                'category' => EquipmentCategory::OTHER->value,
                'name' => 'Nieuprawnione',
            ])
            ->assertStatus(403);
    }

    public function test_database_seeder_populates_realistic_equipment_with_inspections_and_low_stock(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('equipment', 10);
        $this->assertGreaterThan(0, Equipment::withExpiredInspection()->count());
        $this->assertGreaterThan(0, Equipment::expiringWithinDays(30, false)->count());
        $this->assertGreaterThan(0, Equipment::lowStock()->count());
    }
}
