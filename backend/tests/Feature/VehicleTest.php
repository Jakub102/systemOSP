<?php

namespace Tests\Feature;

use App\Enums\VehicleStatus;
use App\Enums\VehicleType;
use App\Models\Account;
use App\Models\Firehouse;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);
    }

    public function test_quartermaster_can_manage_vehicles_and_check_expiring_inspection_and_insurance(): void
    {
        $firehouse = Firehouse::factory()->create();
        $quartermasterAccount = Account::factory()->create();
        $quartermasterUser = User::factory()->create([
            'account_id' => $quartermasterAccount->id,
            'firehouse_id' => $firehouse->id,
        ]);
        $quartermasterUser->roles()->attach(Role::where('name', 'quartermaster')->firstOrFail()->id);

        // 1. Dodanie GBA z przeglądem wygasającym za 10 dni
        $createRes = $this->actingAs($quartermasterAccount, 'sanctum')
            ->postJson('/api/admin/vehicles', [
                'operational_number' => '339[G]41',
                'type' => VehicleType::GBA->value,
                'name' => 'MAN TGM 13.290 (GBA 3/16)',
                'registration_number' => ' ga 41998 ',
                'production_year' => 2021,
                'water_capacity_liters' => 3000,
                'crew_capacity' => 6,
                'inspection_expires_at' => today()->addDays(10)->toDateString(),
                'insurance_expires_at' => today()->addMonths(8)->toDateString(),
                'insurance_policy_number' => 'PZU/OSP/2026/041',
            ])
            ->assertCreated()
            ->assertJsonPath('data.registration_number', 'GA 41998')
            ->assertJsonPath('data.inspection.status', 'expiring_soon')
            ->assertJsonPath('data.inspection.days_remaining', 10)
            ->assertJsonPath('data.insurance.status', 'valid')
            ->assertJsonPath('data.has_alerts', true);

        $vehicleId = $createRes->json('data.id');

        // Duplikat numeru rejestracyjnego -> 422
        $this->actingAs($quartermasterAccount, 'sanctum')
            ->postJson('/api/admin/vehicles', [
                'operational_number' => '339[G]99',
                'type' => VehicleType::GCBA->value,
                'name' => 'Duplikat',
                'registration_number' => 'GA 41998',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('registration_number');

        // Dodanie GCBA z przeterminowanym przeglądem i GBARt w pełni ważnego
        Vehicle::factory()->expiredInspection(4)->create([
            'firehouse_id' => $firehouse->id,
            'operational_number' => '339[G]42',
            'type' => VehicleType::GCBA->value,
            'insurance_expires_at' => today()->addDays(15)->toDateString(),
        ]);
        Vehicle::factory()->create([
            'firehouse_id' => $firehouse->id,
            'operational_number' => '339[G]43',
            'type' => VehicleType::GBART->value,
            'inspection_expires_at' => today()->addMonths(10)->toDateString(),
            'insurance_expires_at' => today()->addMonths(10)->toDateString(),
        ]);

        // 2. Raport /api/admin/vehicles/expiring?days=30
        $this->actingAs($quartermasterAccount, 'sanctum')
            ->getJson('/api/admin/vehicles/expiring?days=30')
            ->assertOk()
            ->assertJsonPath('summary.vehicles_count', 2)
            ->assertJsonPath('summary.expired_inspection_count', 1)
            ->assertJsonPath('summary.expiring_inspection_count', 1)
            ->assertJsonPath('summary.expiring_insurance_count', 1);

        // 3. Filtrowanie po typie i przeterminowanych dokumentach
        $this->actingAs($quartermasterAccount, 'sanctum')
            ->getJson('/api/admin/vehicles?has_expired=true')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'GCBA');

        // 4. Edycja: przedłużenie przeglądu GBA -> status wraca na valid i has_alerts = false
        $this->actingAs($quartermasterAccount, 'sanctum')
            ->patchJson("/api/admin/vehicles/{$vehicleId}", [
                'inspection_expires_at' => today()->addYear()->toDateString(),
                'status' => VehicleStatus::OPERATIONAL->value,
            ])
            ->assertOk()
            ->assertJsonPath('data.inspection.status', 'valid')
            ->assertJsonPath('data.has_alerts', false);

        // 5. Usunięcie pojazdu
        $this->actingAs($quartermasterAccount, 'sanctum')
            ->deleteJson("/api/admin/vehicles/{$vehicleId}")
            ->assertOk();

        $this->assertDatabaseMissing('vehicles', ['id' => $vehicleId]);
    }

    public function test_firefighter_can_view_fleet_readonly_but_cannot_manage_vehicles(): void
    {
        $firehouse = Firehouse::factory()->create();
        $firefighterAccount = Account::factory()->create();
        $firefighterUser = User::factory()->create([
            'account_id' => $firefighterAccount->id,
            'firehouse_id' => $firehouse->id,
        ]);
        $firefighterUser->roles()->attach(Role::where('name', 'firefighter')->firstOrFail()->id);

        Vehicle::factory()->create([
            'firehouse_id' => $firehouse->id,
            'type' => VehicleType::GBA->value,
        ]);

        // Zalogowany strażak ma podgląd read-only GET /api/vehicles
        $this->actingAs($firefighterAccount, 'sanctum')
            ->getJson('/api/vehicles')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // Brak dostępu do tras zarządu /api/admin/vehicles*
        $this->actingAs($firefighterAccount, 'sanctum')
            ->getJson('/api/admin/vehicles')
            ->assertStatus(403);

        $this->actingAs($firefighterAccount, 'sanctum')
            ->postJson('/api/admin/vehicles', [
                'operational_number' => '339[G]50',
                'type' => VehicleType::GBA->value,
                'name' => 'Nieuprawniony',
                'registration_number' => 'GA 00001',
            ])
            ->assertStatus(403);
    }

    public function test_database_seeder_populates_gba_gcba_and_gbart_vehicles(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('vehicles', 3);
        $this->assertEqualsCanonicalizing(
            ['GBA', 'GCBA', 'GBARt'],
            Vehicle::pluck('type')->all()
        );
        $this->assertSame(1, Vehicle::withExpiredDocuments()->count());
        $this->assertSame(3, Vehicle::expiringWithinDays(30, true)->count());
    }
}
