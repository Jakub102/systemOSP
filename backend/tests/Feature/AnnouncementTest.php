<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Announcement;
use App\Models\Firehouse;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnnouncementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);
    }

    public function test_all_firefighters_see_announcements_newest_first_with_pinned_on_top(): void
    {
        $firehouse = Firehouse::factory()->create();
        $otherFirehouse = Firehouse::factory()->create();

        $firefighterAccount = Account::factory()->create();
        $firefighter = User::factory()->create([
            'account_id' => $firefighterAccount->id,
            'firehouse_id' => $firehouse->id,
        ]);
        $firefighter->roles()->attach(Role::where('name', 'firefighter')->firstOrFail()->id);

        $oldest = Announcement::factory()->create([
            'firehouse_id' => $firehouse->id,
            'author_user_id' => $firefighter->id,
            'title' => 'Najstarsze ogłoszenie',
            'is_pinned' => false,
            'created_at' => now()->subDays(5),
        ]);
        $newest = Announcement::factory()->create([
            'firehouse_id' => $firehouse->id,
            'author_user_id' => $firefighter->id,
            'title' => 'Najnowsze ogłoszenie',
            'is_pinned' => false,
            'created_at' => now()->subHour(),
        ]);
        $pinnedOld = Announcement::factory()->pinned()->create([
            'firehouse_id' => $firehouse->id,
            'author_user_id' => $firefighter->id,
            'title' => 'Przypięty komunikat',
            'created_at' => now()->subDays(10),
        ]);
        $foreign = Announcement::factory()->create([
            'firehouse_id' => $otherFirehouse->id,
            'title' => 'Obca jednostka',
        ]);

        // Kolejność: przypięte -> najnowsze -> najstarsze (bez obcej jednostki)
        $this->actingAs($firefighterAccount, 'sanctum')
            ->getJson('/api/announcements')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id', $pinnedOld->id)
            ->assertJsonPath('data.1.id', $newest->id)
            ->assertJsonPath('data.2.id', $oldest->id);

        // Podgląd szczegółów własnej jednostki działa, obcej -> 403
        $this->actingAs($firefighterAccount, 'sanctum')
            ->getJson("/api/announcements/{$newest->id}")
            ->assertOk()
            ->assertJsonPath('data.title', 'Najnowsze ogłoszenie');

        $this->actingAs($firefighterAccount, 'sanctum')
            ->getJson("/api/announcements/{$foreign->id}")
            ->assertStatus(403);

        // Zwykły strażak nie może tworzyć ani usuwać ogłoszeń
        $this->actingAs($firefighterAccount, 'sanctum')
            ->postJson('/api/admin/announcements', [
                'title' => 'Próba',
                'content' => 'Treść',
            ])
            ->assertStatus(403);
    }

    public function test_board_member_can_create_update_and_delete_announcements(): void
    {
        $firehouse = Firehouse::factory()->create();
        $presidentAccount = Account::factory()->create();
        $president = User::factory()->create([
            'account_id' => $presidentAccount->id,
            'firehouse_id' => $firehouse->id,
            'first_name' => 'Jan',
            'last_name' => 'Prezes',
        ]);
        $president->roles()->attach(Role::where('name', 'president')->firstOrFail()->id);

        $createRes = $this->actingAs($presidentAccount, 'sanctum')
            ->postJson('/api/admin/announcements', [
                'title' => 'Zbiórka sobotnia',
                'content' => 'Spotykamy się o 9:00 w remizie.',
                'is_pinned' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Zbiórka sobotnia')
            ->assertJsonPath('data.is_pinned', true)
            ->assertJsonPath('data.author.full_name', 'Jan Prezes');

        $id = $createRes->json('data.id');

        $this->actingAs($presidentAccount, 'sanctum')
            ->patchJson("/api/admin/announcements/{$id}", [
                'title' => 'Zbiórka sobotnia — zmiana godziny',
                'is_pinned' => false,
            ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Zbiórka sobotnia — zmiana godziny')
            ->assertJsonPath('data.is_pinned', false);

        $this->actingAs($presidentAccount, 'sanctum')
            ->deleteJson("/api/admin/announcements/{$id}")
            ->assertOk();

        $this->assertDatabaseMissing('announcements', ['id' => $id]);
    }

    public function test_database_seeder_populates_announcements_board(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('announcements', 4);
    }
}
