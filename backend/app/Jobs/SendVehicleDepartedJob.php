<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\AttendanceStatus;
use App\Enums\IncidentStatus;
use App\Models\FcmToken;
use App\Models\Incident;
use App\Models\IncidentUser;
use App\Services\FcmService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Kolejkowana wysyłka komunikatu FCM „wóz wyjechał” wyłącznie do strażaków
 * jadących jeszcze do remizy (accepted) lub nieodpowiadających (pending).
 */
class SendVehicleDepartedJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    /**
     * @var list<int>
     */
    public array $backoff = [1, 2, 5, 10];

    public function __construct(
        public int $incidentId,
        public ?string $note = null,
    ) {
        $this->onQueue('alarms');
    }

    public function handle(FcmService $fcmService): void
    {
        $incident = Incident::find($this->incidentId);

        if (! $incident || $incident->status !== IncidentStatus::ACTIVE->value || $incident->departed_at === null) {
            return;
        }

        $targetUserIds = IncidentUser::query()
            ->where('incident_id', $incident->id)
            ->whereIn('attendance_status', [
                AttendanceStatus::ACCEPTED->value,
                AttendanceStatus::PENDING->value,
            ])
            ->pluck('user_id');

        if ($targetUserIds->isEmpty()) {
            return;
        }

        $tokens = FcmToken::query()
            ->whereIn('user_id', $targetUserIds)
            ->pluck('token')
            ->all();

        $fcmService->sendVehicleDepartedAlert($incident, $tokens, $this->note);
    }
}
