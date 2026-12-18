<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\FcmToken;
use App\Models\Firehouse;
use App\Models\Incident;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Exception\Messaging\NotFound;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\MessageTarget;
use Kreait\Firebase\Messaging\MulticastSendReport;
use Kreait\Firebase\Messaging\SendReport;
use Mockery;
use Tests\TestCase;

class DeviceTokenAndAlarmTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);
    }

    public function test_device_token_register_rebinds_shared_device_and_unregister_deletes_it(): void
    {
        $accountA = Account::factory()->create();
        $userA = User::factory()->create(['account_id' => $accountA->id]);

        $accountB = Account::factory()->create();
        $userB = User::factory()->create(['account_id' => $accountB->id]);

        $this->actingAs($accountA, 'sanctum')
            ->postJson('/api/devices/register', [
                'token' => 'shared-device-fcm-token',
                'platform' => 'android',
            ])
            ->assertOk();

        $this->assertDatabaseHas('fcm_tokens', [
            'user_id' => $userA->id,
            'token' => 'shared-device-fcm-token',
            'platform' => 'android',
        ]);

        // Inny użytkownik loguje się na tym samym telefonie -> token przepina się na userB
        $this->actingAs($accountB, 'sanctum')
            ->postJson('/api/devices/register', [
                'token' => 'shared-device-fcm-token',
                'platform' => 'ios',
            ])
            ->assertOk();

        $this->assertDatabaseCount('fcm_tokens', 1);
        $this->assertDatabaseHas('fcm_tokens', [
            'user_id' => $userB->id,
            'token' => 'shared-device-fcm-token',
            'platform' => 'ios',
        ]);

        // userA nie może usunąć tokenu należącego już do userB
        $this->actingAs($accountA, 'sanctum')
            ->deleteJson('/api/devices/unregister', ['token' => 'shared-device-fcm-token'])
            ->assertOk();

        $this->assertDatabaseCount('fcm_tokens', 1);

        // userB usuwa swój token
        $this->actingAs($accountB, 'sanctum')
            ->deleteJson('/api/devices/unregister', ['token' => 'shared-device-fcm-token'])
            ->assertOk();

        $this->assertDatabaseCount('fcm_tokens', 0);
    }

    public function test_alarm_sends_multicast_only_to_ready_active_firefighters_forces_active_status_and_prunes_dead_tokens(): void
    {
        $firehouse = Firehouse::factory()->create();
        $systemRole = Role::where('name', 'system')->firstOrFail();
        $firefighterRole = Role::where('name', 'firefighter')->firstOrFail();

        // Konto systemowe (wywołuje alarm — nie powinno dostać pusha nawet gdyby miało token)
        $systemAccount = Account::factory()->create();
        $systemUser = User::factory()->create([
            'account_id' => $systemAccount->id,
            'firehouse_id' => $firehouse->id,
            'is_active' => true,
            'readiness_status' => 'active',
        ]);
        $systemUser->roles()->attach($systemRole->id);
        FcmToken::factory()->create(['user_id' => $systemUser->id, 'token' => 'token-system-device']);

        // Gotowy i aktywny strażak (2 urządzenia: jedno sprawne, jedno wygasłe)
        $readyUser = User::factory()->create([
            'firehouse_id' => $firehouse->id,
            'is_active' => true,
            'readiness_status' => 'active',
        ]);
        $readyUser->roles()->attach($firefighterRole->id);
        FcmToken::factory()->create(['user_id' => $readyUser->id, 'token' => 'token-ready-valid']);
        FcmToken::factory()->create(['user_id' => $readyUser->id, 'token' => 'token-ready-stale']);

        // Strażak NIE w gotowości (in_active) — NIE powinien dostać alarmu
        $notReadyUser = User::factory()->notReady()->create([
            'firehouse_id' => $firehouse->id,
            'is_active' => true,
        ]);
        $notReadyUser->roles()->attach($firefighterRole->id);
        FcmToken::factory()->create(['user_id' => $notReadyUser->id, 'token' => 'token-not-ready']);

        // Zdezaktywowany strażak (is_active = false) — NIE powinien dostać alarmu
        $deactivatedUser = User::factory()->inactive()->create([
            'firehouse_id' => $firehouse->id,
            'readiness_status' => 'active',
        ]);
        $deactivatedUser->roles()->attach($firefighterRole->id);
        FcmToken::factory()->create(['user_id' => $deactivatedUser->id, 'token' => 'token-deactivated']);

        // Mock Firebase Messaging::sendMulticast
        $capturedTokens = [];
        $capturedPayload = [];

        $messagingMock = Mockery::mock(Messaging::class);
        $messagingMock->shouldReceive('sendMulticast')
            ->once()
            ->withArgs(function (CloudMessage $message, array $tokens) use (&$capturedTokens, &$capturedPayload) {
                $capturedTokens = $tokens;
                $capturedPayload = $message->jsonSerialize();

                return ! isset($capturedPayload['topic']);
            })
            ->andReturn(MulticastSendReport::withItems([
                SendReport::success(
                    MessageTarget::with(MessageTarget::TOKEN, 'token-ready-valid'),
                    ['name' => 'projects/osp/messages/msg-1']
                ),
                SendReport::failure(
                    MessageTarget::with(MessageTarget::TOKEN, 'token-ready-stale'),
                    new NotFound('Requested entity was not found.')
                ),
            ]));

        $this->app->instance(Messaging::class, $messagingMock);

        $response = $this->actingAs($systemAccount, 'sanctum')
            ->postJson('/api/incident/new', [
                'main_category' => 'F',
                'sub_category' => 'Pożar budynku',
                'description' => 'Gęsty dym z dachu',
                'incident_time' => '2026-06-15T10:00:00Z', // 12:00 w Europe/Warsaw (CEST)
                'address' => 'ul. Morska 10, Gdynia',
                'latitude' => 54.523,
                'longitude' => 18.526,
                'status' => 'END', // Próba utworzenia alarmu jako END musi zostać zignorowana
                'raw_payload' => ['source' => 'SWD-PSP'],
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'ACTIVE')
            ->assertJsonPath('data.fcm_sent_count', 1)
            ->assertJsonPath('data.notified_users_count', 1)
            ->assertJsonMissingPath('data.raw_payload')
            ->assertJsonMissingPath('data.created_at')
            ->assertJsonMissingPath('data.updated_at')
            ->assertJsonMissingPath('data.users.0.phone_number')
            ->assertJsonMissingPath('data.users.0.firehouse');

        // Wyłącznie tokeny gotowego, aktywnego strażaka
        $this->assertEqualsCanonicalizing(['token-ready-valid', 'token-ready-stale'], $capturedTokens);

        // Wiadomość FCM jest czystym data-only (bez bloku notification i android.notification) z wysokim priorytetem
        $this->assertArrayNotHasKey('notification', $capturedPayload);
        $this->assertSame('high', $capturedPayload['android']['priority'] ?? null);
        $this->assertArrayNotHasKey('notification', $capturedPayload['android'] ?? []);

        // Pola data zgodne z aplikacją mobilną + czas w strefie Europe/Warsaw (UTC+2 w czerwcu)
        $this->assertSame('alarm', $capturedPayload['data']['type'] ?? null);
        $this->assertSame('15.06.2026 12:00', $capturedPayload['data']['incident_time'] ?? null);
        $this->assertSame((string) $firehouse->latitude, $capturedPayload['data']['stationLat'] ?? null);
        $this->assertSame((string) $firehouse->longitude, $capturedPayload['data']['stationLng'] ?? null);
        $this->assertNotEmpty($capturedPayload['data']['title'] ?? null);
        $this->assertNotEmpty($capturedPayload['data']['body'] ?? null);

        // Wygasły token został automatycznie usunięty, poprawny został
        $this->assertDatabaseMissing('fcm_tokens', ['token' => 'token-ready-stale']);
        $this->assertDatabaseHas('fcm_tokens', ['token' => 'token-ready-valid']);

        // Incydent ma zapisane metadane FCM w bazie bez nadpisywania raw_payload
        $incident = Incident::firstOrFail();
        $this->assertSame(['source' => 'SWD-PSP'], $incident->raw_payload);
        $this->assertSame('projects/osp/messages/msg-1', $incident->fcm_message_id);
        $this->assertSame(1, $incident->fcm_sent_count);
        $this->assertNotNull($incident->fcm_dispatched_at);
    }

    public function test_vehicle_departed_notifies_only_en_route_and_pending_firefighters_and_stops_gps_tracking(): void
    {
        $firehouse = Firehouse::factory()->create(['latitude' => 54.52200, 'longitude' => 18.52500]);
        $firefighterRole = Role::where('name', 'firefighter')->firstOrFail();
        $chiefRole = Role::where('name', 'chief')->firstOrFail();

        $chiefAccount = Account::factory()->create();
        $chief = User::factory()->create(['account_id' => $chiefAccount->id, 'firehouse_id' => $firehouse->id]);
        $chief->roles()->attach($chiefRole->id);

        // 1. Jadący do remizy (accepted) -> MA dostać push "wóz wyjechał" i zatrzymanie GPS
        $enRouteAccount = Account::factory()->create();
        $enRouteUser = User::factory()->create(['account_id' => $enRouteAccount->id, 'firehouse_id' => $firehouse->id]);
        $enRouteUser->roles()->attach($firefighterRole->id);
        FcmToken::factory()->create(['user_id' => $enRouteUser->id, 'token' => 'token-en-route']);

        // 2. Bez odpowiedzi (pending) -> MA dostać push "wóz wyjechał"
        $pendingUser = User::factory()->create(['firehouse_id' => $firehouse->id]);
        $pendingUser->roles()->attach($firefighterRole->id);
        FcmToken::factory()->create(['user_id' => $pendingUser->id, 'token' => 'token-pending']);

        // 3. Już w wozie (on_scene) -> NIE dostaje pusha
        $onSceneUser = User::factory()->create(['firehouse_id' => $firehouse->id]);
        $onSceneUser->roles()->attach($firefighterRole->id);
        FcmToken::factory()->create(['user_id' => $onSceneUser->id, 'token' => 'token-on-scene']);

        // 4. Odrzucił (rejected) -> NIE dostaje pusha
        $rejectedUser = User::factory()->create(['firehouse_id' => $firehouse->id]);
        $rejectedUser->roles()->attach($firefighterRole->id);
        FcmToken::factory()->create(['user_id' => $rejectedUser->id, 'token' => 'token-rejected']);

        $incident = Incident::factory()->create(['status' => 'ACTIVE', 'address' => 'ul. Morska 165, Gdynia']);
        $incident->users()->attach([
            $enRouteUser->id => ['attendance_status' => 'accepted', 'confirmed_latitude' => 54.515, 'confirmed_longitude' => 18.515, 'confirmed_at' => now()],
            $pendingUser->id => ['attendance_status' => 'pending'],
            $onSceneUser->id => ['attendance_status' => 'on_scene', 'confirmed_latitude' => 54.522, 'confirmed_longitude' => 18.525, 'confirmed_at' => now()],
            $rejectedUser->id => ['attendance_status' => 'rejected', 'confirmed_at' => now()],
        ]);

        // Zwykły strażak nie może wysłać komunikatu o wyjeździe wozu
        $this->actingAs($enRouteAccount, 'sanctum')
            ->postJson("/api/incidents/{$incident->id}/departed")
            ->assertStatus(403);

        $capturedTokens = [];
        $capturedPayload = [];

        $messagingMock = Mockery::mock(Messaging::class);
        $messagingMock->shouldReceive('sendMulticast')
            ->once()
            ->withArgs(function (CloudMessage $message, array $tokens) use (&$capturedTokens, &$capturedPayload) {
                $capturedTokens = $tokens;
                $capturedPayload = $message->jsonSerialize();

                return true;
            })
            ->andReturn(MulticastSendReport::withItems([
                SendReport::success(MessageTarget::with(MessageTarget::TOKEN, 'token-en-route'), ['name' => 'projects/osp/messages/dep-1']),
                SendReport::success(MessageTarget::with(MessageTarget::TOKEN, 'token-pending'), ['name' => 'projects/osp/messages/dep-2']),
            ]));

        $this->app->instance(Messaging::class, $messagingMock);

        $this->actingAs($chiefAccount, 'sanctum')
            ->postJson("/api/incidents/{$incident->id}/departed", [
                'note' => 'Wyjechał GBA 339[G]41, pełna obsada.',
            ])
            ->assertOk()
            ->assertJsonPath('notified_users_count', 2)
            ->assertJsonPath('data.id', $incident->id);

        $this->assertEqualsCanonicalizing(['token-en-route', 'token-pending'], $capturedTokens);
        $this->assertArrayNotHasKey('notification', $capturedPayload);
        $this->assertSame('high', $capturedPayload['android']['priority'] ?? null);
        $this->assertSame('vehicle_departed', $capturedPayload['data']['type'] ?? null);
        $this->assertSame((string) $incident->id, $capturedPayload['data']['incident_id'] ?? null);
        $this->assertStringContainsString('GBA 339[G]41', $capturedPayload['data']['body'] ?? '');

        // Ponowne wywołanie zwraca 409 Conflict
        $this->actingAs($chiefAccount, 'sanctum')
            ->postJson("/api/incidents/{$incident->id}/departed")
            ->assertStatus(409);

        // Spóźniony strażak dostaje sygnał zatrzymania trackingu GPS przy kolejnym pingu
        $this->actingAs($enRouteAccount, 'sanctum')
            ->postJson("/api/incidents/{$incident->id}/track", [
                'latitude' => 54.51800,
                'longitude' => 18.52000,
            ])
            ->assertOk()
            ->assertJsonPath('should_stop_tracking', true);
    }

    public function test_admin_chief_and_president_can_trigger_alarm_while_unauthorized_roles_cannot(): void
    {
        $firehouse = Firehouse::factory()->create();

        $messagingMock = Mockery::mock(Messaging::class);
        $messagingMock->shouldNotReceive('sendMulticast');
        $this->app->instance(Messaging::class, $messagingMock);

        $payload = [
            'main_category' => 'F',
            'sub_category' => 'Alarm testowy',
            'description' => 'Ćwiczebne wywołanie alarmu z panelu',
            'incident_time' => '2026-06-15T10:00:00Z',
            'address' => 'ul. Morska 100, Gdynia',
            'latitude' => 54.522,
            'longitude' => 18.525,
        ];

        foreach (['admin', 'chief', 'president'] as $roleName) {
            $account = Account::factory()->create();
            $user = User::factory()->create([
                'account_id' => $account->id,
                'firehouse_id' => $firehouse->id,
            ]);
            $user->roles()->attach(Role::where('name', $roleName)->firstOrFail()->id);

            $this->actingAs($account, 'sanctum')
                ->postJson('/api/incident/new', $payload)
                ->assertCreated()
                ->assertJsonPath('data.status', 'ACTIVE');
        }

        foreach (['firefighter', 'treasurer'] as $roleName) {
            $account = Account::factory()->create();
            $user = User::factory()->create([
                'account_id' => $account->id,
                'firehouse_id' => $firehouse->id,
            ]);
            $user->roles()->attach(Role::where('name', $roleName)->firstOrFail()->id);

            $this->actingAs($account, 'sanctum')
                ->postJson('/api/incident/new', $payload)
                ->assertStatus(403);
        }
    }
}
