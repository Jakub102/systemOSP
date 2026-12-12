<?php

namespace Tests\Feature;

use App\Enums\QualificationType;
use App\Models\Account;
use App\Models\Firehouse;
use App\Models\Role;
use App\Models\User;
use App\Models\UserQualification;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QualificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);
    }

    public function test_firefighter_sees_own_qualifications_and_expiry_dates_in_profile_and_me_endpoint(): void
    {
        $firehouse = Firehouse::factory()->create();
        $account = Account::factory()->create();
        $user = User::factory()->create([
            'account_id' => $account->id,
            'firehouse_id' => $firehouse->id,
        ]);
        $user->roles()->attach(Role::where('name', 'firefighter')->firstOrFail()->id);

        UserQualification::factory()->expired(7)->create([
            'user_id' => $user->id,
            'type' => QualificationType::MEDICAL_EXAM->value,
            'name' => 'Badania lekarskie',
        ]);
        UserQualification::factory()->expiringSoon(10)->create([
            'user_id' => $user->id,
            'type' => QualificationType::KPP_COURSE->value,
            'name' => 'Kurs KPP',
        ]);
        UserQualification::factory()->permanent()->create([
            'user_id' => $user->id,
            'type' => QualificationType::OTHER_COURSE->value,
            'name' => 'Kurs podstawowy OSP',
        ]);

        // Widoczne na własnym profilu GET /api/me (posortowane od najpilniejszych: expired -> expiring_soon -> permanent)
        $this->actingAs($account, 'sanctum')
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.qualifications_summary.total', 3)
            ->assertJsonPath('user.qualifications_summary.expired_count', 1)
            ->assertJsonPath('user.qualifications_summary.expiring_soon_count', 1)
            ->assertJsonPath('user.qualifications.0.status', 'expired')
            ->assertJsonPath('user.qualifications.0.days_remaining', -7)
            ->assertJsonPath('user.qualifications.1.status', 'expiring_soon')
            ->assertJsonPath('user.qualifications.1.days_remaining', 10)
            ->assertJsonPath('user.qualifications.2.status', 'permanent')
            ->assertJsonPath('user.qualifications.2.days_remaining', null);

        // Dedykowany endpoint GET /api/me/qualifications
        $this->actingAs($account, 'sanctum')
            ->getJson('/api/me/qualifications')
            ->assertOk()
            ->assertJsonPath('summary.total', 3)
            ->assertJsonCount(3, 'data');
    }

    public function test_board_member_can_manage_qualifications_and_filter_expiring_within_30_days(): void
    {
        $firehouse = Firehouse::factory()->create();
        $chiefRole = Role::where('name', 'chief')->firstOrFail();
        $firefighterRole = Role::where('name', 'firefighter')->firstOrFail();

        $chiefAccount = Account::factory()->create();
        $chiefUser = User::factory()->create([
            'account_id' => $chiefAccount->id,
            'firehouse_id' => $firehouse->id,
        ]);
        $chiefUser->roles()->attach($chiefRole->id);

        $firefighterA = User::factory()->create(['firehouse_id' => $firehouse->id, 'first_name' => 'Adam', 'last_name' => 'Pilny']);
        $firefighterA->roles()->attach($firefighterRole->id);

        $firefighterB = User::factory()->create(['firehouse_id' => $firehouse->id, 'first_name' => 'Marek', 'last_name' => 'Spokojny']);
        $firefighterB->roles()->attach($firefighterRole->id);

        // 1. Dodanie badań lekarskich bez ręcznej nazwy -> automatyczna nazwa z enuma
        $createRes = $this->actingAs($chiefAccount, 'sanctum')
            ->postJson("/api/admin/users/{$firefighterA->id}/qualifications", [
                'type' => QualificationType::MEDICAL_EXAM->value,
                'issued_at' => today()->subYear()->toDateString(),
                'expires_at' => today()->addDays(15)->toDateString(),
                'certificate_number' => 'MED/2025/99',
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Badania lekarskie')
            ->assertJsonPath('data.status', 'expiring_soon')
            ->assertJsonPath('data.days_remaining', 15);

        $qualificationId = $createRes->json('data.id');

        // 2. Dodanie other_course bez nazwy -> 422, z nazwą -> 201
        $this->actingAs($chiefAccount, 'sanctum')
            ->postJson("/api/admin/users/{$firefighterA->id}/qualifications", [
                'type' => QualificationType::OTHER_COURSE->value,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');

        $this->actingAs($chiefAccount, 'sanctum')
            ->postJson("/api/admin/users/{$firefighterA->id}/qualifications", [
                'type' => QualificationType::OTHER_COURSE->value,
                'name' => 'Kurs ratownictwa technicznego',
                'expires_at' => null,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'permanent');

        // Przeterminowana komora dla A oraz ważne KPP za 200 dni dla B
        UserQualification::factory()->expired(5)->create([
            'user_id' => $firefighterA->id,
            'type' => QualificationType::SMOKE_CHAMBER->value,
            'name' => 'Komora dymowa',
        ]);
        UserQualification::factory()->create([
            'user_id' => $firefighterB->id,
            'type' => QualificationType::KPP_COURSE->value,
            'name' => 'Kurs KPP',
            'expires_at' => today()->addDays(200)->toDateString(),
        ]);

        // 3. Lista strażaków z uprawnieniami przefiltrowana po wygasających w 30 dni (tylko firefighterA)
        $this->actingAs($chiefAccount, 'sanctum')
            ->getJson('/api/admin/users?expiring_within_days=30')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $firefighterA->id)
            ->assertJsonPath('data.0.qualifications_summary.expiring_soon_count', 1)
            ->assertJsonPath('data.0.qualifications_summary.expired_count', 1);

        // 4. Raport /api/admin/qualifications/expiring?days=30 (wygasające + przeterminowane)
        $this->actingAs($chiefAccount, 'sanctum')
            ->getJson('/api/admin/qualifications/expiring?days=30')
            ->assertOk()
            ->assertJsonPath('summary.expired_count', 1)
            ->assertJsonPath('summary.expiring_soon_count', 1)
            ->assertJsonPath('summary.total', 2);

        // 5. Edycja uprawnienia (przedłużenie o 2 lata + walidacja daty)
        $this->actingAs($chiefAccount, 'sanctum')
            ->patchJson("/api/admin/qualifications/{$qualificationId}", [
                'issued_at' => today()->toDateString(),
                'expires_at' => today()->subDays(1)->toDateString(),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('expires_at');

        $this->actingAs($chiefAccount, 'sanctum')
            ->patchJson("/api/admin/qualifications/{$qualificationId}", [
                'expires_at' => today()->addYears(2)->toDateString(),
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'valid');

        // 6. Usunięcie uprawnienia
        $this->actingAs($chiefAccount, 'sanctum')
            ->deleteJson("/api/admin/qualifications/{$qualificationId}")
            ->assertOk();

        $this->assertDatabaseMissing('user_qualifications', ['id' => $qualificationId]);
    }

    public function test_regular_firefighter_cannot_access_board_qualifications_and_system_account_is_protected(): void
    {
        $firehouse = Firehouse::factory()->create();
        $presidentAccount = Account::factory()->create();
        $presidentUser = User::factory()->create(['account_id' => $presidentAccount->id, 'firehouse_id' => $firehouse->id]);
        $presidentUser->roles()->attach(Role::where('name', 'president')->firstOrFail()->id);

        $firefighterAccount = Account::factory()->create();
        $firefighterUser = User::factory()->create(['account_id' => $firefighterAccount->id, 'firehouse_id' => $firehouse->id]);
        $firefighterUser->roles()->attach(Role::where('name', 'firefighter')->firstOrFail()->id);

        $systemUser = User::factory()->create(['firehouse_id' => $firehouse->id]);
        $systemUser->roles()->attach(Role::where('name', 'system')->firstOrFail()->id);

        // Zwykły strażak -> 403
        $this->actingAs($firefighterAccount, 'sanctum')
            ->getJson('/api/admin/qualifications')
            ->assertStatus(403);

        $this->actingAs($firefighterAccount, 'sanctum')
            ->getJson('/api/admin/qualifications/expiring')
            ->assertStatus(403);

        // Konto systemowe jest chronione nawet przed prezesem -> 403
        $this->actingAs($presidentAccount, 'sanctum')
            ->postJson("/api/admin/users/{$systemUser->id}/qualifications", [
                'type' => QualificationType::MEDICAL_EXAM->value,
            ])
            ->assertStatus(403);
    }

    public function test_database_seeder_populates_realistic_qualifications_for_simulation(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThan(20, UserQualification::count());
        $this->assertGreaterThan(0, UserQualification::expired()->count());
        $this->assertGreaterThan(0, UserQualification::expiringWithinDays(30, false)->count());
        $this->assertGreaterThan(0, UserQualification::whereNull('expires_at')->count());
    }
}
