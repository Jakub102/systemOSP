<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\FcmToken;
use App\Models\Firehouse;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);
    }

    public function test_admin_can_list_filter_and_view_accounts_excluding_system_account(): void
    {
        $firehouse = Firehouse::factory()->create(['name' => 'OSP Gdynia']);
        $adminRole = Role::where('name', 'admin')->firstOrFail();
        $firefighterRole = Role::where('name', 'firefighter')->firstOrFail();
        $driverRole = Role::where('name', 'driver')->firstOrFail();
        $systemRole = Role::where('name', 'system')->firstOrFail();

        $adminAccount = Account::factory()->create(['email' => 'admin@osp.pl']);
        $adminUser = User::factory()->create([
            'account_id' => $adminAccount->id,
            'firehouse_id' => $firehouse->id,
            'first_name' => 'Jan',
            'last_name' => 'Kowalski',
        ]);
        $adminUser->roles()->attach($adminRole->id);

        $driverAccount = Account::factory()->create(['email' => 'kierowca@osp.pl']);
        $driverUser = User::factory()->create([
            'account_id' => $driverAccount->id,
            'firehouse_id' => $firehouse->id,
            'first_name' => 'Marek',
            'last_name' => 'Nowak',
            'is_active' => true,
            'readiness_status' => 'active',
        ]);
        $driverUser->roles()->attach([$firefighterRole->id, $driverRole->id]);

        $blockedUser = User::factory()->inactive()->notReady()->create([
            'firehouse_id' => $firehouse->id,
            'first_name' => 'Adam',
            'last_name' => 'Zablokowany',
        ]);
        $blockedUser->roles()->attach($firefighterRole->id);

        $systemUser = User::factory()->create([
            'firehouse_id' => $firehouse->id,
            'first_name' => 'System',
            'last_name' => 'Device',
        ]);
        $systemUser->roles()->attach($systemRole->id);

        // Lista bez konta system (3 użytkowników: admin, kierowca, zablokowany)
        $this->actingAs($adminAccount, 'sanctum')
            ->getJson('/api/admin/users')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [[
                    'id', 'account_id', 'email', 'first_name', 'last_name', 'full_name',
                    'phone_number', 'is_active', 'readiness_status', 'roles', 'role_names',
                ]],
                'meta',
            ]);

        // Filtrowanie po search + role + is_active
        $this->actingAs($adminAccount, 'sanctum')
            ->getJson('/api/admin/users?search=kierowca@osp.pl&role=driver&is_active=true')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $driverUser->id);

        // Podgląd szczegółów konta
        $this->actingAs($adminAccount, 'sanctum')
            ->getJson("/api/admin/users/{$driverUser->id}")
            ->assertOk()
            ->assertJsonPath('data.email', 'kierowca@osp.pl')
            ->assertJsonPath('data.firehouse.name', 'OSP Gdynia');

        // Konto systemowe jest chronione
        $this->actingAs($adminAccount, 'sanctum')
            ->getJson("/api/admin/users/{$systemUser->id}")
            ->assertStatus(403);
    }

    public function test_admin_can_update_account_profile_email_and_roles(): void
    {
        $firehouse = Firehouse::factory()->create();
        $adminRole = Role::where('name', 'admin')->firstOrFail();
        $firefighterRole = Role::where('name', 'firefighter')->firstOrFail();
        $captainRole = Role::where('name', 'captain')->firstOrFail();

        $adminAccount = Account::factory()->create();
        $adminUser = User::factory()->create(['account_id' => $adminAccount->id, 'firehouse_id' => $firehouse->id]);
        $adminUser->roles()->attach($adminRole->id);

        $targetAccount = Account::factory()->create(['email' => 'stary@osp.pl']);
        $targetUser = User::factory()->create([
            'account_id' => $targetAccount->id,
            'firehouse_id' => $firehouse->id,
            'first_name' => 'Stare',
            'last_name' => 'Nazwisko',
        ]);
        $targetUser->roles()->attach($firefighterRole->id);

        $this->actingAs($adminAccount, 'sanctum')
            ->patchJson("/api/admin/users/{$targetUser->id}", [
                'email' => '  NOWY.Email@OSP.PL ',
                'first_name' => 'Piotr',
                'last_name' => 'Zieliński',
                'phone_number' => '600700800',
                'readiness_status' => 'in_active',
                'role_ids' => [$firefighterRole->id, $captainRole->id],
            ])
            ->assertOk()
            ->assertJsonPath('data.email', 'nowy.email@osp.pl')
            ->assertJsonPath('data.first_name', 'Piotr')
            ->assertJsonPath('data.readiness_status', 'in_active');

        $this->assertDatabaseHas('accounts', ['id' => $targetAccount->id, 'email' => 'nowy.email@osp.pl']);
        $this->assertEqualsCanonicalizing(
            ['firefighter', 'captain'],
            $targetUser->fresh()->roles()->pluck('name')->all()
        );
    }

    public function test_blocking_account_revokes_sanctum_and_fcm_tokens_and_unblocking_restores_access(): void
    {
        $firehouse = Firehouse::factory()->create();
        $adminRole = Role::where('name', 'admin')->firstOrFail();
        $firefighterRole = Role::where('name', 'firefighter')->firstOrFail();

        $adminAccount = Account::factory()->create();
        $adminUser = User::factory()->create(['account_id' => $adminAccount->id, 'firehouse_id' => $firehouse->id]);
        $adminUser->roles()->attach($adminRole->id);

        $targetAccount = Account::factory()->create();
        $targetUser = User::factory()->create([
            'account_id' => $targetAccount->id,
            'firehouse_id' => $firehouse->id,
            'is_active' => true,
            'readiness_status' => 'active',
        ]);
        $targetUser->roles()->attach($firefighterRole->id);

        $targetAccount->createToken('android-phone');
        FcmToken::factory()->create(['user_id' => $targetUser->id]);

        // Blokowanie konta
        $this->actingAs($adminAccount, 'sanctum')
            ->patchJson("/api/admin/users/{$targetUser->id}/block")
            ->assertOk()
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.readiness_status', 'in_active');

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseCount('fcm_tokens', 0);

        // Ponowne zablokowanie -> 409 Conflict
        $this->actingAs($adminAccount, 'sanctum')
            ->patchJson("/api/admin/users/{$targetUser->id}/block")
            ->assertStatus(409);

        // Odblokowanie konta
        $this->actingAs($adminAccount, 'sanctum')
            ->patchJson("/api/admin/users/{$targetUser->id}/unblock")
            ->assertOk()
            ->assertJsonPath('data.is_active', true);

        // Ponowne odblokowanie -> 409 Conflict
        $this->actingAs($adminAccount, 'sanctum')
            ->patchJson("/api/admin/users/{$targetUser->id}/unblock")
            ->assertStatus(409);
    }

    public function test_security_guards_prevent_self_block_role_escalation_and_unauthorized_access(): void
    {
        $firehouse = Firehouse::factory()->create();
        $adminRole = Role::where('name', 'admin')->firstOrFail();
        $presidentRole = Role::where('name', 'president')->firstOrFail();
        $firefighterRole = Role::where('name', 'firefighter')->firstOrFail();
        $systemRole = Role::where('name', 'system')->firstOrFail();

        $adminAccount = Account::factory()->create();
        $adminUser = User::factory()->create(['account_id' => $adminAccount->id, 'firehouse_id' => $firehouse->id]);
        $adminUser->roles()->attach($adminRole->id);

        $presidentAccount = Account::factory()->create();
        $presidentUser = User::factory()->create(['account_id' => $presidentAccount->id, 'firehouse_id' => $firehouse->id]);
        $presidentUser->roles()->attach($presidentRole->id);

        $firefighterAccount = Account::factory()->create();
        $firefighterUser = User::factory()->create(['account_id' => $firefighterAccount->id, 'firehouse_id' => $firehouse->id]);
        $firefighterUser->roles()->attach($firefighterRole->id);

        // Zwykły strażak nie ma dostępu do panelu admina
        $this->actingAs($firefighterAccount, 'sanctum')
            ->getJson('/api/admin/users')
            ->assertStatus(403);

        // Admin nie może zablokować samego siebie ani odebrać sobie roli admin
        $this->actingAs($adminAccount, 'sanctum')
            ->patchJson("/api/admin/users/{$adminUser->id}/block")
            ->assertStatus(422);

        $this->actingAs($adminAccount, 'sanctum')
            ->patchJson("/api/admin/users/{$adminUser->id}", [
                'role_ids' => [$firefighterRole->id],
            ])
            ->assertStatus(422);

        // Prezes nie może zablokować ani edytować konta administratora
        $this->actingAs($presidentAccount, 'sanctum')
            ->patchJson("/api/admin/users/{$adminUser->id}/block")
            ->assertStatus(403);

        // Prezes nie może nadać roli admin ani system
        $this->actingAs($presidentAccount, 'sanctum')
            ->patchJson("/api/admin/users/{$firefighterUser->id}", [
                'role_ids' => [$adminRole->id],
            ])
            ->assertStatus(422);

        $this->actingAs($adminAccount, 'sanctum')
            ->patchJson("/api/admin/users/{$firefighterUser->id}", [
                'role_ids' => [$systemRole->id],
            ])
            ->assertStatus(422);
    }

    public function test_admin_can_edit_and_search_user_residential_address_with_postal_code_validation(): void
    {
        $firehouse = Firehouse::factory()->create();
        $adminRole = Role::where('name', 'admin')->firstOrFail();
        $firefighterRole = Role::where('name', 'firefighter')->firstOrFail();

        $adminAccount = Account::factory()->create();
        $adminUser = User::factory()->create(['account_id' => $adminAccount->id, 'firehouse_id' => $firehouse->id]);
        $adminUser->roles()->attach($adminRole->id);

        $targetUser = User::factory()->create([
            'firehouse_id' => $firehouse->id,
            'postal_code' => null,
            'city' => null,
            'street' => null,
            'house_number' => null,
            'apartment_number' => null,
        ]);
        $targetUser->roles()->attach($firefighterRole->id);

        // Nieprawidłowy kod pocztowy -> 422
        $this->actingAs($adminAccount, 'sanctum')
            ->patchJson("/api/admin/users/{$targetUser->id}", [
                'postal_code' => '81222',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('postal_code');

        // Edycja pól płaskich adresu (z numerem mieszkania)
        $this->actingAs($adminAccount, 'sanctum')
            ->patchJson("/api/admin/users/{$targetUser->id}", [
                'postal_code' => ' 81-222 ',
                'city' => ' Gdynia ',
                'street' => ' Morska ',
                'house_number' => '104',
                'apartment_number' => '5',
            ])
            ->assertOk()
            ->assertJsonPath('data.address.postal_code', '81-222')
            ->assertJsonPath('data.address.city', 'Gdynia')
            ->assertJsonPath('data.address.street', 'Morska')
            ->assertJsonPath('data.address.house_number', '104')
            ->assertJsonPath('data.address.apartment_number', '5')
            ->assertJsonPath('data.address.formatted', 'ul. Morska 104/5, 81-222 Gdynia');

        // Edycja przez zagnieżdżony obiekt address + wyczyszczenie nr mieszkania (dom jednorodzinny)
        $this->actingAs($adminAccount, 'sanctum')
            ->patchJson("/api/admin/users/{$targetUser->id}", [
                'address' => [
                    'postal_code' => '81-002',
                    'city' => 'Gdynia',
                    'street' => 'Kartuska',
                    'house_number' => '18A',
                    'apartment_number' => '',
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.address.apartment_number', null)
            ->assertJsonPath('data.address.formatted', 'ul. Kartuska 18A, 81-002 Gdynia');

        // Wyszukiwanie po ulicy w liście admina
        $this->actingAs($adminAccount, 'sanctum')
            ->getJson('/api/admin/users?search=Kartuska')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $targetUser->id);
    }
}
