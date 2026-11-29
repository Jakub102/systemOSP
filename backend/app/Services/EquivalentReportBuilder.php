<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\IncidentStatus;
use App\Models\Firehouse;
use App\Models\Incident;
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * Buduje zestawienia do wypłaty ekwiwalentu pieniężnego OSP (art. 15 ustawy o OSP — za każdą rozpoczętą godzinę).
 * Jedno źródło prawdy dla odpowiedzi JSON oraz eksportu PDF.
 */
class EquivalentReportBuilder
{
    /**
     * Zestawienie zbiorcze za okres: ile zdarzeń i ile czasu (oraz rozpoczętych godzin) wypracował każdy strażak.
     */
    public function buildPeriodReport(
        ?string $from = null,
        ?string $to = null,
        ?float $hourlyRate = null,
        ?int $onlyUserId = null,
    ): array {
        $tz = (string) config('app.display_timezone', 'Europe/Warsaw');
        $firehouse = Firehouse::first();

        $incidents = Incident::query()
            ->where('status', IncidentStatus::END->value)
            ->whereNotNull('ended_at')
            ->when($from, fn ($q) => $q->whereDate('incident_time', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('incident_time', '<=', $to))
            ->with(['users' => function ($q) use ($onlyUserId) {
                $q->wherePivotIn('attendance_status', [
                    AttendanceStatus::ON_SCENE->value,
                    AttendanceStatus::ACCEPTED->value,
                ])
                    ->whereDoesntHave('roles', fn ($rq) => $rq->where('name', 'system'))
                    ->when($onlyUserId, fn ($uq) => $uq->where('users.id', $onlyUserId))
                    ->with('roles');
            }])
            ->orderBy('incident_time')
            ->get();

        $byFirefighter = [];
        $countedIncidentIds = [];

        foreach ($incidents as $incident) {
            $durationMinutes = $this->diffMinutes($incident->incident_time, $incident->ended_at);
            if ($durationMinutes === null) {
                continue;
            }

            $billableHours = $this->billableHours($durationMinutes);

            foreach ($incident->users as $user) {
                $countedIncidentIds[$incident->id] = true;

                if (! isset($byFirefighter[$user->id])) {
                    $byFirefighter[$user->id] = [
                        'user_id' => $user->id,
                        'full_name' => "{$user->first_name} {$user->last_name}",
                        'last_name' => $user->last_name,
                        'first_name' => $user->first_name,
                        'address' => $user->formattedAddress(),
                        'roles' => $user->roles->pluck('display_name')->values()->all(),
                        'incidents_count' => 0,
                        'total_minutes' => 0,
                        'billable_hours' => 0,
                        'incidents' => [],
                    ];
                }

                $byFirefighter[$user->id]['incidents_count']++;
                $byFirefighter[$user->id]['total_minutes'] += $durationMinutes;
                $byFirefighter[$user->id]['billable_hours'] += $billableHours;
                $byFirefighter[$user->id]['incidents'][] = [
                    'id' => $incident->id,
                    'external_id' => $incident->external_id,
                    'main_category' => $incident->main_category,
                    'category_label' => $incident->categoryLabel(),
                    'sub_category' => $incident->sub_category,
                    'address' => $incident->address,
                    'incident_time' => $incident->incident_time?->toIso8601String(),
                    'incident_time_formatted' => $this->formatLocal($incident->incident_time, $tz),
                    'ended_at' => $incident->ended_at?->toIso8601String(),
                    'ended_at_formatted' => $this->formatLocal($incident->ended_at, $tz),
                    'duration_minutes' => $durationMinutes,
                    'duration_formatted' => $this->formatDuration($durationMinutes),
                    'billable_hours' => $billableHours,
                    'equivalent_amount' => $hourlyRate !== null ? round($billableHours * $hourlyRate, 2) : null,
                ];
            }
        }

        usort($byFirefighter, static fn (array $a, array $b): int => strcmp(
            $a['last_name'].' '.$a['first_name'],
            $b['last_name'].' '.$b['first_name']
        ));

        $firefighters = array_map(function (array $row) use ($hourlyRate): array {
            unset($row['last_name'], $row['first_name']);

            return [
                ...$row,
                'total_duration_formatted' => $this->formatDuration($row['total_minutes']),
                'equivalent_amount' => $hourlyRate !== null ? round($row['billable_hours'] * $hourlyRate, 2) : null,
            ];
        }, $byFirefighter);

        $totalMinutes = array_sum(array_column($firefighters, 'total_minutes'));
        $totalBillableHours = array_sum(array_column($firefighters, 'billable_hours'));

        return [
            'generated_at' => now()->toIso8601String(),
            'generated_at_formatted' => $this->formatLocal(now(), $tz),
            'firehouse' => $this->formatFirehouse($firehouse),
            'period' => [
                'from' => $from,
                'to' => $to,
                'label' => $this->formatPeriodLabel($from, $to),
            ],
            'summary' => [
                'incidents_count' => count($countedIncidentIds),
                'firefighters_count' => count($firefighters),
                'total_minutes' => $totalMinutes,
                'total_duration_formatted' => $this->formatDuration($totalMinutes),
                'total_billable_hours' => $totalBillableHours,
                'hourly_rate' => $hourlyRate,
                'total_equivalent_amount' => $hourlyRate !== null ? round($totalBillableHours * $hourlyRate, 2) : null,
            ],
            'firefighters' => $firefighters,
        ];
    }

    /**
     * Zestawienie udziału strażaków do ekwiwalentu dla pojedynczego zdarzenia.
     */
    public function buildIncidentReport(Incident $incident, ?float $hourlyRate = null): array
    {
        $incident->loadMissing('users.roles');

        $tz = (string) config('app.display_timezone', 'Europe/Warsaw');
        $firehouse = Firehouse::first();

        $durationMinutes = $this->diffMinutes($incident->incident_time, $incident->ended_at);
        $billableHours = $durationMinutes !== null ? $this->billableHours($durationMinutes) : 0;

        $participants = $incident->users
            ->filter(fn (User $u) => in_array($u->pivot->attendance_status, [
                AttendanceStatus::ON_SCENE->value,
                AttendanceStatus::ACCEPTED->value,
            ], true) && ! $u->hasRole('system'))
            ->sortBy(fn (User $u) => $u->last_name.' '.$u->first_name)
            ->values()
            ->map(fn (User $u) => [
                'user_id' => $u->id,
                'full_name' => "{$u->first_name} {$u->last_name}",
                'address' => $u->formattedAddress(),
                'roles' => $u->roles->pluck('display_name')->values()->all(),
                'attendance_status' => $u->pivot->attendance_status,
                'confirmed_at' => $u->pivot->confirmed_at?->toIso8601String(),
                'confirmed_at_formatted' => $this->formatLocal($u->pivot->confirmed_at, $tz),
                'duration_minutes' => $durationMinutes,
                'duration_formatted' => $this->formatDuration($durationMinutes),
                'billable_hours' => $billableHours,
                'equivalent_amount' => $hourlyRate !== null ? round($billableHours * $hourlyRate, 2) : null,
            ])
            ->all();

        $totalBillableHours = $billableHours * count($participants);

        return [
            'generated_at' => now()->toIso8601String(),
            'generated_at_formatted' => $this->formatLocal(now(), $tz),
            'firehouse' => $this->formatFirehouse($firehouse),
            'incident' => [
                'id' => $incident->id,
                'external_id' => $incident->external_id,
                'main_category' => $incident->main_category,
                'category_label' => $incident->categoryLabel(),
                'sub_category' => $incident->sub_category,
                'address' => $incident->address,
                'status' => $incident->status,
            ],
            'timing' => [
                'incident_time' => $incident->incident_time?->toIso8601String(),
                'incident_time_formatted' => $this->formatLocal($incident->incident_time, $tz),
                'ended_at' => $incident->ended_at?->toIso8601String(),
                'ended_at_formatted' => $this->formatLocal($incident->ended_at, $tz),
                'duration_minutes' => $durationMinutes,
                'duration_formatted' => $this->formatDuration($durationMinutes),
                'billable_hours_per_firefighter' => $billableHours,
            ],
            'summary' => [
                'participants_count' => count($participants),
                'total_billable_hours' => $totalBillableHours,
                'hourly_rate' => $hourlyRate,
                'total_equivalent_amount' => $hourlyRate !== null ? round($totalBillableHours * $hourlyRate, 2) : null,
            ],
            'participants' => $participants,
        ];
    }

    /**
     * Liczba rozpoczętych godzin zgodnie z art. 15 ustawy o OSP (np. 25 min -> 1 godz., 78 min -> 2 godz.).
     */
    public function billableHours(int $minutes): int
    {
        if ($minutes <= 0) {
            return 0;
        }

        return (int) ceil($minutes / 60);
    }

    public function formatDuration(?int $minutes): string
    {
        if ($minutes === null) {
            return 'W trakcie';
        }

        if ($minutes < 60) {
            return "{$minutes} min";
        }

        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return $rest > 0 ? "{$hours} godz. {$rest} min" : "{$hours} godz.";
    }

    public function diffMinutes(?CarbonInterface $start, ?CarbonInterface $end): ?int
    {
        if (! $start || ! $end) {
            return null;
        }

        return max(0, (int) $start->diffInMinutes($end, false));
    }

    private function formatLocal(?CarbonInterface $date, string $timezone): ?string
    {
        return $date?->copy()->timezone($timezone)->format('d.m.Y H:i');
    }

    private function formatPeriodLabel(?string $from, ?string $to): string
    {
        if ($from && $to) {
            return "{$from} – {$to}";
        }

        if ($from) {
            return "od {$from}";
        }

        if ($to) {
            return "do {$to}";
        }

        return 'Cały okres';
    }

    private function formatFirehouse(?Firehouse $firehouse): ?array
    {
        if (! $firehouse) {
            return null;
        }

        return [
            'name' => $firehouse->name,
            'full_address' => trim(implode(', ', array_filter([
                trim(($firehouse->street ? 'ul. '.$firehouse->street.' ' : '').($firehouse->address ?? '')),
                trim(($firehouse->postal_code ?? '').' '.($firehouse->city ?? '')),
            ]))),
        ];
    }
}
