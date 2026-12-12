<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\IncidentStatus;
use App\Models\FcmToken;
use App\Models\Firehouse;
use App\Models\Incident;
use App\Models\User;
use App\Services\FcmService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Kolejkowana wysyłka alarmu FCM z ponowieniami (backoff) wyłącznie do gotowych strażaków.
 */
class SendIncidentAlertJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    /**
     * @var list<int>
     */
    public array $backoff = [1, 2, 5, 10];

    public function __construct(
        public int $incidentId,
        public ?int $firehouseId = null,
    ) {
        $this->onQueue('alarms');
    }

    public function handle(FcmService $fcmService): void
    {
        $incident = Incident::find($this->incidentId);

        if (! $incident || $incident->status !== IncidentStatus::ACTIVE->value) {
            return;
        }

        $readyUserIds = User::readyFirefighters($this->firehouseId)->pluck('id');

        if ($readyUserIds->isEmpty()) {
            Log::warning('Brak strażaków w gotowości dla incydentu.', [
                'incident_id' => $incident->id,
            ]);

            return;
        }

        $tokens = FcmToken::query()
            ->whereIn('user_id', $readyUserIds)
            ->pluck('token')
            ->all();

        $firehouse = $this->firehouseId
            ? Firehouse::find($this->firehouseId)
            : Firehouse::first();

        $result = $fcmService->sendIncidentAlert($incident, $tokens, $firehouse);

        $incident->update([
            'fcm_message_id' => $result['first_message_id'],
            'fcm_sent_count' => $result['sent_count'],
            'fcm_dispatched_at' => now(),
        ]);
    }
}
