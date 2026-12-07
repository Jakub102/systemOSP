<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Firehouse;
use App\Models\Incident;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquivalentReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);
    }

    public function test_treasurer_can_generate_period_equivalent_report_json_and_pdf_with_accurate_hours(): void
    {
        $firehouse = Firehouse::factory()->create(['name' => 'OSP Gdynia']);
        $treasurerAccount = Account::factory()->create();
        $treasurerUser = User::factory()->create([
            'account_id' => $treasurerAccount->id,
            'firehouse_id' => $firehouse->id,
            'first_name' => 'Jan',
            'last_name' => 'Skarbnik',
        ]);
        $treasurerUser->roles()->attach(Role::where('name', 'treasurer')->firstOrFail()->id);

        $firefighterAccount = Account::factory()->create();
        $firefighterA = User::factory()->create([
            'account_id' => $firefighterAccount->id,
            'firehouse_id' => $firehouse->id,
            'first_name' => 'Adam',
            'last_name' => 'Nowak',
        ]);
        $firefighterA->roles()->attach(Role::where('name', 'firefighter')->firstOrFail()->id);

        $firefighterB = User::factory()->create([
            'firehouse_id' => $firehouse->id,
            'first_name' => 'Piotr',
            'last_name' => 'Kowalski',
        ]);
        $firefighterB->roles()->attach(Role::where('name', 'firefighter')->firstOrFail()->id);

        // Zdarzenie 1: 95 min -> 2 rozpoczęte godziny (A = on_scene, B = rejected)
        $inc1Start = now()->subDays(2)->setTime(10, 0);
        $inc1 = Incident::factory()->ended()->create([
            'external_id' => 'INC-2026-F-10',
            'incident_time' => $inc1Start,
            'ended_at' => $inc1Start->copy()->addMinutes(95),
        ]);
        $inc1->users()->attach([
            $firefighterA->id => ['attendance_status' => 'on_scene', 'confirmed_at' => $inc1Start->copy()->addMinutes(4)],
            $firefighterB->id => ['attendance_status' => 'rejected', 'confirmed_at' => $inc1Start->copy()->addMinutes(2)],
        ]);

        // Zdarzenie 2: 40 min -> 1 rozpoczęta godzina (A = on_scene, B = accepted)
        $inc2Start = now()->subDay()->setTime(14, 0);
        $inc2 = Incident::factory()->ended()->create([
            'external_id' => 'INC-2026-M-11',
            'incident_time' => $inc2Start,
            'ended_at' => $inc2Start->copy()->addMinutes(40),
        ]);
        $inc2->users()->attach([
            $firefighterA->id => ['attendance_status' => 'on_scene', 'confirmed_at' => $inc2Start->copy()->addMinutes(3)],
            $firefighterB->id => ['attendance_status' => 'accepted', 'confirmed_at' => $inc2Start->copy()->addMinutes(5)],
        ]);

        // Zdarzenie 3: AKTYWNE (niezakończone — NIE może wejść do wypłaty ekwiwalentu!)
        $incActive = Incident::factory()->create(['status' => 'ACTIVE', 'ended_at' => null]);
        $incActive->users()->attach($firefighterA->id, ['attendance_status' => 'on_scene']);

        // 1. Zbiorcze zestawienie za okres ze stawką 30 zł/godz.
        // Piotr Kowalski: 1 akcja, 40 min, 1 godz. rozp. = 30 zł
        // Adam Nowak: 2 akcje, 135 min (2 godz. 15 min), 3 godz. rozp. (2+1) = 90 zł
        // Razem: 2 zdarzenia, 2 strażaków, 175 min, 4 godz. rozp. = 120 zł
        $this->actingAs($treasurerAccount, 'sanctum')
            ->getJson('/api/admin/reports/equivalent?hourly_rate=30')
            ->assertOk()
            ->assertJsonPath('data.summary.incidents_count', 2)
            ->assertJsonPath('data.summary.firefighters_count', 2)
            ->assertJsonPath('data.summary.total_minutes', 175)
            ->assertJsonPath('data.summary.total_billable_hours', 4)
            ->assertJsonPath('data.summary.total_equivalent_amount', 120)
            ->assertJsonPath('data.firefighters.0.full_name', 'Piotr Kowalski')
            ->assertJsonPath('data.firefighters.0.billable_hours', 1)
            ->assertJsonPath('data.firefighters.0.equivalent_amount', 30)
            ->assertJsonPath('data.firefighters.1.full_name', 'Adam Nowak')
            ->assertJsonPath('data.firefighters.1.incidents_count', 2)
            ->assertJsonPath('data.firefighters.1.total_minutes', 135)
            ->assertJsonPath('data.firefighters.1.total_duration_formatted', '2 godz. 15 min')
            ->assertJsonPath('data.firefighters.1.billable_hours', 3)
            ->assertJsonPath('data.firefighters.1.equivalent_amount', 90);

        // 2. Zbiorczy PDF ekwiwalentu
        $periodPdf = $this->actingAs($treasurerAccount, 'sanctum')
            ->get('/api/admin/reports/equivalent/pdf?hourly_rate=30');

        $periodPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $periodPdf->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $periodPdf->getContent());

        // 3. Raport ekwiwalentu dla pojedynczego zdarzenia (JSON + PDF)
        $this->actingAs($treasurerAccount, 'sanctum')
            ->getJson("/api/admin/incidents/{$inc1->id}/report?hourly_rate=30")
            ->assertOk()
            ->assertJsonPath('data.timing.duration_minutes', 95)
            ->assertJsonPath('data.timing.billable_hours_per_firefighter', 2)
            ->assertJsonPath('data.summary.participants_count', 1)
            ->assertJsonPath('data.summary.total_equivalent_amount', 60);

        $incidentPdf = $this->actingAs($treasurerAccount, 'sanctum')
            ->get("/api/admin/incidents/{$inc1->id}/report/pdf?hourly_rate=30");

        $incidentPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', $incidentPdf->getContent());

        // 4. Strażak widzi tylko własne godziny w GET /api/me/equivalent
        $this->actingAs($firefighterAccount, 'sanctum')
            ->getJson('/api/me/equivalent?hourly_rate=30')
            ->assertOk()
            ->assertJsonPath('data.summary.firefighters_count', 1)
            ->assertJsonPath('data.summary.total_billable_hours', 3)
            ->assertJsonPath('data.summary.total_equivalent_amount', 90);
    }

    public function test_regular_firefighter_cannot_access_admin_equivalent_reports(): void
    {
        $firehouse = Firehouse::factory()->create();
        $firefighterAccount = Account::factory()->create();
        $firefighterUser = User::factory()->create([
            'account_id' => $firefighterAccount->id,
            'firehouse_id' => $firehouse->id,
        ]);
        $firefighterUser->roles()->attach(Role::where('name', 'firefighter')->firstOrFail()->id);

        $incident = Incident::factory()->ended()->create();

        $this->actingAs($firefighterAccount, 'sanctum')
            ->getJson('/api/admin/reports/equivalent')
            ->assertStatus(403);

        $this->actingAs($firefighterAccount, 'sanctum')
            ->get('/api/admin/reports/equivalent/pdf')
            ->assertStatus(403);

        $this->actingAs($firefighterAccount, 'sanctum')
            ->getJson("/api/admin/incidents/{$incident->id}/report")
            ->assertStatus(403);
    }

    public function test_database_seeder_generates_meaningful_equivalent_summary(): void
    {
        $this->seed(DatabaseSeeder::class);

        $adminAccount = Account::where('email', 'admin@vfd.pl')->firstOrFail();

        $this->actingAs($adminAccount, 'sanctum')
            ->getJson('/api/admin/reports/equivalent?hourly_rate=35')
            ->assertOk()
            ->assertJsonPath('data.summary.incidents_count', 4);

        $this->actingAs($adminAccount, 'sanctum')
            ->getJson('/api/admin/incidents?status=ACTIVE')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [[
                    'id',
                    'external_id',
                    'main_category',
                    'sub_category',
                    'description',
                    'address',
                    'latitude',
                    'longitude',
                    'status',
                    'incident_time',
                ]],
            ]);

        // Konto system w remizie ma dostęp do listy zdarzeń, ale nie do raportów finansowych ekwiwalentu
        $systemAccount = Account::where('email', 'system@vfd.pl')->firstOrFail();

        $this->actingAs($systemAccount, 'sanctum')
            ->getJson('/api/admin/incidents?status=ACTIVE')
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->actingAs($systemAccount, 'sanctum')
            ->getJson('/api/admin/reports/equivalent')
            ->assertStatus(403);
    }
}
