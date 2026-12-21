<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Firehouse;
use App\Models\Incident;
use App\Models\IncidentUser;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);
    }

    public function test_gps_ping_does_not_auto_accept_pending_firefighter(): void
    {
        $firehouse = Firehouse::factory()->create(['latitude' => 54.52200, 'longitude' => 18.52500]);
        $account = Account::factory()->create();
        $user = User::factory()->create(['account_id' => $account->id, 'firehouse_id' => $firehouse->id]);
        $incident = Incident::factory()->create(['status' => 'ACTIVE']);

        $incident->users()->attach($user->id, ['attendance_status' => 'pending']);

        $this->actingAs($account, 'sanctum')
            ->postJson("/api/incidents/{$incident->id}/location", [
                'latitude' => 54.51000,
                'longitude' => 18.51000,
            ])
            ->assertStatus(409)
            ->assertJsonPath('should_stop_tracking', true);

        $this->assertDatabaseHas('incident_user', [
            'incident_id' => $incident->id,
            'user_id' => $user->id,
            'attendance_status' => 'pending',
        ]);
    }

    public function test_firefighter_responds_tracks_gps_arrives_at_firehouse_and_system_sees_location(): void
    {
        $firehouse = Firehouse::factory()->create(['latitude' => 54.52200, 'longitude' => 18.52500]);
        $firefighterAccount = Account::factory()->create();
        $firefighter = User::factory()->create([
            'account_id' => $firefighterAccount->id,
            'firehouse_id' => $firehouse->id,
        ]);
        $firefighter->roles()->attach(Role::where('name', 'firefighter')->firstOrFail()->id);

        $systemAccount = Account::factory()->create();
        $systemUser = User::factory()->create([
            'account_id' => $systemAccount->id,
            'firehouse_id' => $firehouse->id,
        ]);
        $systemUser->roles()->attach(Role::where('name', 'system')->firstOrFail()->id);

        $incident = Incident::factory()->create(['status' => 'ACTIVE']);

        // 1. Deklaracja udziału z daleka (>100m od remizy) — lekki JSON bez redundantnych danych profilu
        $this->actingAs($firefighterAccount, 'sanctum')
            ->postJson("/api/incidents/{$incident->id}/respond", [
                'attendance_status' => 'accepted',
                'latitude' => 54.51000,
                'longitude' => 18.51000,
            ])
            ->assertOk()
            ->assertJsonPath('attendance_status', 'accepted')
            ->assertJsonPath('should_stop_tracking', false)
            ->assertJsonMissingPath('first_name')
            ->assertJsonMissingPath('roles');

        // 2. Aktualizacja GPS bliżej, wciąż w drodze
        $this->actingAs($firefighterAccount, 'sanctum')
            ->postJson("/api/incidents/{$incident->id}/location", [
                'latitude' => 54.51800,
                'longitude' => 18.52000,
            ])
            ->assertOk()
            ->assertJsonPath('attendance_status', 'accepted')
            ->assertJsonPath('should_stop_tracking', false)
            ->assertJsonMissingPath('first_name')
            ->assertJsonMissingPath('roles');

        // 3. System oraz kadra/zarząd widzą strażaka na mapie wraz z confirmed_at (zwykły strażak dostaje 403)
        $this->actingAs($systemAccount, 'sanctum')
            ->getJson("/api/incidents/{$incident->id}/location")
            ->assertOk()
            ->assertJsonCount(1, 'data.users')
            ->assertJsonPath('data.users.0.attendance_status', 'accepted')
            ->assertJsonStructure(['data' => ['users' => [['first_name', 'last_name', 'full_name', 'roles', 'attendance_status', 'latitude', 'longitude', 'confirmed_at']]]]);

        $adminAccount = Account::factory()->create();
        $adminUser = User::factory()->create([
            'account_id' => $adminAccount->id,
            'firehouse_id' => $firehouse->id,
        ]);
        $adminUser->roles()->attach(Role::where('name', 'admin')->firstOrFail()->id);

        $this->actingAs($adminAccount, 'sanctum')
            ->getJson("/api/incidents/{$incident->id}/location")
            ->assertOk()
            ->assertJsonCount(1, 'data.users');

        $this->actingAs($firefighterAccount, 'sanctum')
            ->getJson("/api/incidents/{$incident->id}/location")
            ->assertStatus(403);

        // 3b. Lista aktywnych alarmów dla strażaka zawiera współrzędne zdarzenia
        $this->actingAs($firefighterAccount, 'sanctum')
            ->getJson('/api/incidents/my')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'latitude', 'longitude', 'my_attendance_status']]]);

        // 4. Strażak dociera w promień <= 100m od remizy -> automatyczne on_scene + stop tracking
        $this->actingAs($firefighterAccount, 'sanctum')
            ->postJson("/api/incidents/{$incident->id}/location", [
                'latitude' => 54.52205,
                'longitude' => 18.52505,
            ])
            ->assertOk()
            ->assertJsonPath('attendance_status', 'on_scene')
            ->assertJsonPath('should_stop_tracking', true);
    }

    public function test_authorized_role_can_close_incident_and_firefighter_cannot(): void
    {
        $firehouse = Firehouse::factory()->create();

        $firefighterAccount = Account::factory()->create();
        $firefighter = User::factory()->create([
            'account_id' => $firefighterAccount->id,
            'firehouse_id' => $firehouse->id,
        ]);
        $firefighter->roles()->attach(Role::where('name', 'firefighter')->firstOrFail()->id);

        $chiefAccount = Account::factory()->create();
        $chief = User::factory()->create([
            'account_id' => $chiefAccount->id,
            'firehouse_id' => $firehouse->id,
        ]);
        $chief->roles()->attach(Role::where('name', 'chief')->firstOrFail()->id);

        $incident = Incident::factory()->create(['status' => 'ACTIVE']);
        $confirmedAt = now()->subMinutes(5);
        $incident->users()->attach($firefighter->id, [
            'attendance_status' => 'on_scene',
            'confirmed_latitude' => 54.52205,
            'confirmed_longitude' => 18.52505,
            'confirmed_at' => $confirmedAt,
        ]);

        // Zwykły strażak nie może zamknąć incydentu
        $this->actingAs($firefighterAccount, 'sanctum')
            ->patchJson("/api/incidents/{$incident->id}/close")
            ->assertStatus(403);

        // Naczelnik zamyka incydent -> status END + wyczyszczenie GPS (RODO) z zachowaniem statusu do ekwiwalentu
        $this->actingAs($chiefAccount, 'sanctum')
            ->patchJson("/api/incidents/{$incident->id}/close")
            ->assertOk()
            ->assertJsonPath('data.status', 'END');

        $this->assertDatabaseHas('incident_user', [
            'incident_id' => $incident->id,
            'user_id' => $firefighter->id,
            'attendance_status' => 'on_scene',
            'confirmed_latitude' => null,
            'confirmed_longitude' => null,
        ]);
        $this->assertNotNull(
            $incident->users()->where('users.id', $firefighter->id)->first()?->pivot?->confirmed_at
        );

        // Ponowne zamknięcie zwraca 409 Conflict
        $this->actingAs($chiefAccount, 'sanctum')
            ->patchJson("/api/incidents/{$incident->id}/close")
            ->assertStatus(409);

        // Zamknięty incydent znika z listy aktywnych i zatrzymuje tracking
        $this->actingAs($firefighterAccount, 'sanctum')
            ->getJson('/api/incidents/my')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($firefighterAccount, 'sanctum')
            ->postJson("/api/incidents/{$incident->id}/location", [
                'latitude' => 54.51000,
                'longitude' => 18.51000,
            ])
            ->assertOk()
            ->assertJsonPath('should_stop_tracking', true);
    }

    public function test_firefighter_can_fetch_paginated_alarm_history_with_filters(): void
    {
        $firehouse = Firehouse::factory()->create();
        $firefighterRole = Role::where('name', 'firefighter')->firstOrFail();

        $account = Account::factory()->create();
        $firefighter = User::factory()->create([
            'account_id' => $account->id,
            'firehouse_id' => $firehouse->id,
        ]);
        $firefighter->roles()->attach($firefighterRole->id);

        $otherUser = User::factory()->create(['firehouse_id' => $firehouse->id]);
        $otherUser->roles()->attach($firefighterRole->id);

        $olderEnded = Incident::factory()->create([
            'main_category' => 'F',
            'sub_category' => 'Pożar lasu',
            'incident_time' => now()->subDays(2),
            'ended_at' => now()->subDays(2)->addHours(2),
            'status' => 'END',
        ]);
        $olderEnded->users()->attach($firefighter->id, [
            'attendance_status' => 'on_scene',
            'confirmed_at' => now()->subDays(2)->addMinutes(4),
        ]);

        $recentEnded = Incident::factory()->create([
            'main_category' => 'LT',
            'sub_category' => 'Wypadek drogowy',
            'incident_time' => now()->subDay(),
            'ended_at' => now()->subDay()->addHour(),
            'status' => 'END',
        ]);
        $recentEnded->users()->attach($firefighter->id, [
            'attendance_status' => 'rejected',
            'confirmed_at' => now()->subDay()->addMinutes(2),
        ]);

        $newestActive = Incident::factory()->create([
            'main_category' => 'F',
            'sub_category' => 'Pożar budynku',
            'incident_time' => now()->subHour(),
            'ended_at' => null,
            'status' => 'ACTIVE',
        ]);
        $newestActive->users()->attach($firefighter->id, [
            'attendance_status' => 'pending',
        ]);

        // Zdarzenie innego strażaka — nie powinno pojawić się w historii zalogowanego
        $unrelated = Incident::factory()->create([
            'incident_time' => now()->subMinutes(10),
            'status' => 'END',
        ]);
        $unrelated->users()->attach($otherUser->id, [
            'attendance_status' => 'on_scene',
        ]);

        // Pełna historia posortowana od najnowszego po najstarsze
        $this->actingAs($account, 'sanctum')
            ->getJson('/api/incidents/history')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.id', $newestActive->id)
            ->assertJsonPath('data.0.my_attendance_status', 'pending')
            ->assertJsonPath('data.0.category_name', 'Pożar')
            ->assertJsonPath('data.1.id', $recentEnded->id)
            ->assertJsonPath('data.1.my_attendance_status', 'rejected')
            ->assertJsonPath('data.1.category_name', 'Miejscowe zagrożenie')
            ->assertJsonPath('data.2.id', $olderEnded->id)
            ->assertJsonPath('data.2.my_attendance_status', 'on_scene')
            ->assertJsonStructure([
                'data' => [[
                    'id',
                    'external_id',
                    'main_category',
                    'category_name',
                    'sub_category',
                    'description',
                    'address',
                    'latitude',
                    'longitude',
                    'incident_time',
                    'ended_at',
                    'status',
                    'my_attendance_status',
                    'confirmed_at',
                ]],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ]);

        // Filtrowanie po statusie i odpowiedzi
        $this->actingAs($account, 'sanctum')
            ->getJson('/api/incidents/history?status=END&attendance_status=on_scene')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $olderEnded->id);
    }

    public function test_firefighter_participating_in_active_incident_cannot_accept_another_active_incident(): void
    {
        $firehouse = Firehouse::factory()->create(['latitude' => 54.52200, 'longitude' => 18.52500]);
        $account = Account::factory()->create();
        $firefighter = User::factory()->create([
            'account_id' => $account->id,
            'firehouse_id' => $firehouse->id,
        ]);
        $firefighter->roles()->attach(Role::where('name', 'firefighter')->firstOrFail()->id);

        $incidentA = Incident::factory()->create(['status' => 'ACTIVE']);
        $incidentB = Incident::factory()->create(['status' => 'ACTIVE']);

        // Strażak ma status pending w obu zdarzeniach (dostał oba alarmy)
        $incidentA->users()->attach($firefighter->id, ['attendance_status' => 'pending']);
        $incidentB->users()->attach($firefighter->id, ['attendance_status' => 'pending']);

        // 1. Potwierdza udział w zdarzeniu A -> OK
        $this->actingAs($account, 'sanctum')
            ->postJson("/api/incidents/{$incidentA->id}/respond", [
                'attendance_status' => 'accepted',
                'latitude' => 54.51000,
                'longitude' => 18.51000,
            ])
            ->assertOk()
            ->assertJsonPath('attendance_status', 'accepted');

        // 2. Próbuje potwierdzić udział w zdarzeniu B (accepted oraz on_scene) -> 409 Conflict
        $this->actingAs($account, 'sanctum')
            ->postJson("/api/incidents/{$incidentB->id}/respond", [
                'attendance_status' => 'accepted',
                'latitude' => 54.51000,
                'longitude' => 18.51000,
            ])
            ->assertStatus(409)
            ->assertJsonPath('active_incident_id', $incidentA->id)
            ->assertJsonPath('active_incident_external_id', $incidentA->external_id)
            ->assertJsonPath('should_stop_tracking', true);

        $this->actingAs($account, 'sanctum')
            ->postJson("/api/incidents/{$incidentB->id}/respond", [
                'attendance_status' => 'on_scene',
            ])
            ->assertStatus(409)
            ->assertJsonPath('active_incident_id', $incidentA->id);

        // Status w zdarzeniu B nadal pozostał pending
        $this->assertDatabaseHas('incident_user', [
            'incident_id' => $incidentB->id,
            'user_id' => $firefighter->id,
            'attendance_status' => 'pending',
        ]);

        // 3. Może nadal zaktualizować swój status w tym samym zdarzeniu A (accepted -> on_scene)
        $this->actingAs($account, 'sanctum')
            ->postJson("/api/incidents/{$incidentA->id}/respond", [
                'attendance_status' => 'on_scene',
            ])
            ->assertOk()
            ->assertJsonPath('attendance_status', 'on_scene');

        // 4. Może odrzucić (rejected) zdarzenie B mimo aktywnego udziału w A
        $this->actingAs($account, 'sanctum')
            ->postJson("/api/incidents/{$incidentB->id}/respond", [
                'attendance_status' => 'rejected',
            ])
            ->assertOk()
            ->assertJsonPath('attendance_status', 'rejected');

        // 5. Po zakończeniu zdarzenia A (status END) może już potwierdzić udział w B
        $incidentA->update(['status' => 'END', 'ended_at' => now()]);

        $this->actingAs($account, 'sanctum')
            ->postJson("/api/incidents/{$incidentB->id}/respond", [
                'attendance_status' => 'accepted',
                'latitude' => 54.51000,
                'longitude' => 18.51000,
            ])
            ->assertOk()
            ->assertJsonPath('attendance_status', 'accepted');
    }

    public function test_database_seeder_assigns_each_firefighter_to_at_most_one_active_incident(): void
    {
        $this->seed(DatabaseSeeder::class);

        $activeIncidentIds = Incident::where('status', 'ACTIVE')->pluck('id');
        $this->assertNotEmpty($activeIncidentIds);

        $duplicateActiveUsers = IncidentUser::query()
            ->whereIn('incident_id', $activeIncidentIds)
            ->whereIn('attendance_status', ['accepted', 'on_scene'])
            ->select('user_id')
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('user_id');

        $this->assertTrue(
            $duplicateActiveUsers->isEmpty(),
            'Znaleziono strażaków przypisanych do wielu aktywnych zdarzeń naraz: '.$duplicateActiveUsers->implode(', ')
        );
    }
}
