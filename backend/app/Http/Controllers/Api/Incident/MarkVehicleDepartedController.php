<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Incident;

use App\Enums\AttendanceStatus;
use App\Enums\IncidentStatus;
use App\Http\Requests\Api\Incident\MarkDepartedRequest;
use App\Http\Resources\IncidentResource;
use App\Jobs\SendVehicleDepartedJob;
use App\Models\Incident;
use App\Models\IncidentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * Oznacza wyjazd zastępu z remizy i wysyła kolejkowany komunikat FCM „wóz wyjechał”
 * do strażaków będących jeszcze w drodze (accepted) lub bez odpowiedzi (pending).
 */
class MarkVehicleDepartedController
{
    public function __invoke(MarkDepartedRequest $request, Incident $incident): JsonResponse
    {
        if ($incident->status === IncidentStatus::END->value) {
            return response()->json([
                'message' => 'Zdarzenie zostało już zakończone.',
            ], 409);
        }

        if ($incident->departed_at !== null) {
            return response()->json([
                'message' => 'Komunikat o wyjeździe wozu został już wysłany dla tego zdarzenia.',
            ], 409);
        }

        $note = $request->validated()['note'] ?? null;

        $notifiedUsersCount = DB::transaction(function () use ($incident, $note): int {
            $incident->update([
                'departed_at' => now(),
            ]);

            $count = IncidentUser::query()
                ->where('incident_id', $incident->id)
                ->whereIn('attendance_status', [
                    AttendanceStatus::ACCEPTED->value,
                    AttendanceStatus::PENDING->value,
                ])
                ->count();

            SendVehicleDepartedJob::dispatch($incident->id, $note)->afterCommit();

            return $count;
        });

        return response()->json([
            'message' => 'Wysłano komunikat o wyjeździe wozu z remizy.',
            'notified_users_count' => $notifiedUsersCount,
            'data' => new IncidentResource($incident->refresh()->load('users.roles')),
        ], 200);
    }
}
