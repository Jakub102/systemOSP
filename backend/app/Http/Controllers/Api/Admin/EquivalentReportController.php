<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Enums\AttendanceStatus;
use App\Models\Incident;
use App\Services\EquivalentReportBuilder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Generowanie zestawień i raportów PDF do wypłaty ekwiwalentu pieniężnego dla strażaków OSP.
 */
class EquivalentReportController
{
    public function __construct(private readonly EquivalentReportBuilder $reportBuilder) {}

    /**
     * Lista zdarzeń z czasem trwania (do powrotu), liczbą rozpoczętych godzin i liczbą uczestników.
     */
    public function incidents(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 20), 1), 100);

        $query = Incident::query()
            ->with('users')
            ->latest('incident_time');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('main_category')) {
            $query->where('main_category', (string) $request->input('main_category'));
        }

        if ($request->filled('from')) {
            $query->whereDate('incident_time', '>=', (string) $request->input('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('incident_time', '<=', (string) $request->input('to'));
        }

        $paginated = $query->paginate($perPage);

        $items = $paginated->getCollection()->map(function (Incident $incident) {
            $durationMinutes = $this->reportBuilder->diffMinutes($incident->incident_time, $incident->ended_at);
            $billableHours = $durationMinutes !== null ? $this->reportBuilder->billableHours($durationMinutes) : 0;

            $participantsCount = $incident->users
                ->filter(fn ($u) => in_array($u->pivot->attendance_status, [
                    AttendanceStatus::ON_SCENE->value,
                    AttendanceStatus::ACCEPTED->value,
                ], true))
                ->count();

            return [
                'id' => $incident->id,
                'external_id' => $incident->external_id,
                'main_category' => $incident->main_category,
                'category_label' => $incident->categoryLabel(),
                'sub_category' => $incident->sub_category,
                'description' => $incident->description,
                'address' => $incident->address,
                'latitude' => $incident->latitude,
                'longitude' => $incident->longitude,
                'status' => $incident->status,
                'incident_time' => $incident->incident_time?->toIso8601String(),
                'ended_at' => $incident->ended_at?->toIso8601String(),
                'duration_minutes' => $durationMinutes,
                'duration_formatted' => $this->reportBuilder->formatDuration($durationMinutes),
                'billable_hours' => $billableHours,
                'participants_count' => $participantsCount,
            ];
        });

        return response()->json([
            'data' => $items,
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
        ], 200);
    }

    /**
     * Zbiorcze zestawienie do wypłaty ekwiwalentu za okres (JSON).
     * Parametry: ?from=YYYY-MM-DD&to=YYYY-MM-DD&hourly_rate=30&user_id=...
     */
    public function period(Request $request): JsonResponse
    {
        $filters = $this->validatePeriodFilters($request);

        return response()->json([
            'data' => $this->reportBuilder->buildPeriodReport(
                $filters['from'],
                $filters['to'],
                $filters['hourly_rate'],
                $filters['user_id']
            ),
        ], 200);
    }

    /**
     * Eksport zbiorczego zestawienia ekwiwalentu za okres do pliku PDF (?inline=1 otwiera w przeglądarce).
     */
    public function periodPdf(Request $request): Response
    {
        $filters = $this->validatePeriodFilters($request);
        $reportData = $this->reportBuilder->buildPeriodReport(
            $filters['from'],
            $filters['to'],
            $filters['hourly_rate'],
            $filters['user_id']
        );

        $suffix = ($filters['from'] || $filters['to'])
            ? trim(($filters['from'] ?? 'start').'_'.($filters['to'] ?? 'now'), '_')
            : now()->format('Y-m');
        $fileName = "ekwiwalent-osp-{$suffix}.pdf";

        $pdf = Pdf::loadView('reports.equivalent_period', ['report' => $reportData])
            ->setPaper('a4', 'portrait');

        return filter_var($request->query('inline', false), FILTER_VALIDATE_BOOL)
            ? $pdf->stream($fileName)
            : $pdf->download($fileName);
    }

    /**
     * Raport ekwiwalentu dla pojedynczego zdarzenia (JSON).
     */
    public function incident(Request $request, Incident $incident): JsonResponse
    {
        $hourlyRate = $this->parseHourlyRate($request);

        return response()->json([
            'data' => $this->reportBuilder->buildIncidentReport($incident, $hourlyRate),
        ], 200);
    }

    /**
     * Eksport raportu ekwiwalentu dla pojedynczego zdarzenia do PDF (?inline=1 otwiera w przeglądarce).
     */
    public function incidentPdf(Request $request, Incident $incident): Response
    {
        $hourlyRate = $this->parseHourlyRate($request);
        $reportData = $this->reportBuilder->buildIncidentReport($incident, $hourlyRate);

        $safeCode = preg_replace('/[^A-Za-z0-9_-]/', '-', (string) ($incident->external_id ?: "INC-{$incident->id}"));
        $fileName = "ekwiwalent-{$safeCode}.pdf";

        $pdf = Pdf::loadView('reports.equivalent_incident', ['report' => $reportData])
            ->setPaper('a4', 'portrait');

        return filter_var($request->query('inline', false), FILTER_VALIDATE_BOOL)
            ? $pdf->stream($fileName)
            : $pdf->download($fileName);
    }

    /**
     * Własne zestawienie wyrobionych godzin i akcji do ekwiwalentu dla zalogowanego strażaka.
     */
    public function myEquivalent(Request $request): JsonResponse
    {
        $filters = $this->validatePeriodFilters($request);
        $userId = $request->user()->user->id;

        return response()->json([
            'data' => $this->reportBuilder->buildPeriodReport(
                $filters['from'],
                $filters['to'],
                $filters['hourly_rate'],
                $userId
            ),
        ], 200);
    }

    /**
     * @return array{from: ?string, to: ?string, hourly_rate: ?float, user_id: ?int}
     */
    private function validatePeriodFilters(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        return [
            'from' => $validated['from'] ?? null,
            'to' => $validated['to'] ?? null,
            'hourly_rate' => isset($validated['hourly_rate']) ? (float) $validated['hourly_rate'] : null,
            'user_id' => isset($validated['user_id']) ? (int) $validated['user_id'] : null,
        ];
    }

    private function parseHourlyRate(Request $request): ?float
    {
        $validated = $request->validate([
            'hourly_rate' => ['nullable', 'numeric', 'min:0', 'max:1000'],
        ]);

        return isset($validated['hourly_rate']) ? (float) $validated['hourly_rate'] : null;
    }
}
