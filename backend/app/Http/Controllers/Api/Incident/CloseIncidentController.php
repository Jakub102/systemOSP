<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Incident;

use App\Enums\IncidentStatus;
use App\Http\Resources\IncidentResource;
use App\Models\Incident;
use App\Models\IncidentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class CloseIncidentController
{
    public function __invoke(Incident $incident): IncidentResource|JsonResponse
    {
        if ($incident->status === IncidentStatus::END->value) {
            return response()->json([
                'message' => 'Zdarzenie zostało już zakończone.',
            ], 409);
        }

        DB::transaction(function () use ($incident): void {
            $incident->update([
                'status' => IncidentStatus::END->value,
                'ended_at' => $incident->ended_at ?? now(),
            ]);

            // RODO / minimalizacja danych: po zakończeniu akcji usuwamy zapisane współrzędne GPS strażaków,
            // zachowując jedynie status udziału (attendance_status) i czas potwierdzenia (confirmed_at) do ekwiwalentu.
            IncidentUser::query()
                ->where('incident_id', $incident->id)
                ->update([
                    'confirmed_latitude' => null,
                    'confirmed_longitude' => null,
                ]);
        });

        return new IncidentResource($incident->refresh()->load('users.roles'));
    }
}
