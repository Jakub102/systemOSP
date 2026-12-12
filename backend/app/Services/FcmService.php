<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\IncidentCategory;
use App\Models\FcmToken;
use App\Models\Firehouse;
use App\Models\Incident;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\AndroidConfig;
use Kreait\Firebase\Messaging\CloudMessage;

class FcmService
{
    private const MULTICAST_CHUNK_SIZE = 500;

    public function __construct(protected Messaging $messaging) {}

    /**
     * Wysyła alarm FCM jako wiadomość data-only (wysoki priorytet Androida, bez bloku notification)
     * przez sendMulticast() wyłącznie na podane tokeny urządzeń (strażaków w gotowości).
     * Brak bloku notification gwarantuje, że na Androidzie powiadomienie wyświetli aplikacja
     * mobilna na własnym kanale alarmowym (osp-alarm-v4 + syrena) bez dublowania.
     * Automatycznie usuwa z bazy wygasłe/nieprawidłowe tokeny.
     *
     * @param  list<string>  $tokens
     * @return array{
     *     sent_count: int,
     *     failed_count: int,
     *     invalid_tokens_removed: int,
     *     first_message_id: ?string
     * }
     */
    public function sendIncidentAlert(Incident $incident, array $tokens, ?Firehouse $firehouse = null): array
    {
        $categoryName = IncidentCategory::tryFrom((string) $incident->main_category)?->label() ?? 'Zdarzenie';
        $title = $incident->sub_category
            ? "ALARM: {$categoryName} - {$incident->sub_category}"
            : "ALARM: {$categoryName}";

        $displayTimezone = (string) config('app.display_timezone', 'Europe/Warsaw');
        $timeFormatted = $incident->incident_time
            ? $incident->incident_time->copy()->timezone($displayTimezone)->format('d.m.Y H:i')
            : '';

        $body = "Adres: {$incident->address}\nCzas: {$timeFormatted}\nOpis: {$incident->description}";

        $firehouse ??= Firehouse::first();

        $dataPayload = [
            'type' => 'alarm',
            'title' => $title,
            'body' => $body,
            'incident_id' => (string) $incident->id,
            'external_id' => (string) $incident->external_id,
            'main_category' => (string) $incident->main_category,
            'category_name' => (string) $categoryName,
            'sub_category' => (string) ($incident->sub_category ?? ''),
            'description' => (string) ($incident->description ?? ''),
            'incident_time' => (string) $timeFormatted,
            'address' => (string) ($incident->address ?? ''),
            'latitude' => $incident->latitude !== null ? (string) $incident->latitude : '',
            'longitude' => $incident->longitude !== null ? (string) $incident->longitude : '',
            'stationLat' => $firehouse?->latitude !== null ? (string) $firehouse->latitude : '',
            'stationLng' => $firehouse?->longitude !== null ? (string) $firehouse->longitude : '',
        ];

        $message = CloudMessage::new()
            ->withData($dataPayload)
            ->withAndroidConfig(AndroidConfig::fromArray(['priority' => 'high']));

        return $this->dispatchMulticast($message, $tokens, [
            'type' => 'alarm',
            'incident_id' => $incident->id,
            'category' => $incident->main_category,
        ]);
    }

    /**
     * Wysyła komunikat data-only „wóz wyjechał” do strażaków w drodze lub oczekujących,
     * aby mogli przerwać dojazd do remizy i zatrzymać tracking GPS.
     *
     * @param  list<string>  $tokens
     * @return array{
     *     sent_count: int,
     *     failed_count: int,
     *     invalid_tokens_removed: int,
     *     first_message_id: ?string
     * }
     */
    public function sendVehicleDepartedAlert(Incident $incident, array $tokens, ?string $note = null): array
    {
        $displayTimezone = (string) config('app.display_timezone', 'Europe/Warsaw');
        $departedFormatted = $incident->departed_at
            ? $incident->departed_at->copy()->timezone($displayTimezone)->format('d.m.Y H:i')
            : now()->timezone($displayTimezone)->format('d.m.Y H:i');

        $title = 'WÓZ WYJECHAŁ Z REMIZY';
        $body = $note !== null && trim($note) !== ''
            ? "Zastęp wyjechał o {$departedFormatted} ({$incident->address}). {$note}"
            : "Zastęp wyjechał do zdarzenia ({$incident->address}) o {$departedFormatted}. Możesz przerwać dojazd do remizy.";

        $dataPayload = [
            'type' => 'vehicle_departed',
            'title' => $title,
            'body' => $body,
            'incident_id' => (string) $incident->id,
            'external_id' => (string) $incident->external_id,
            'address' => (string) ($incident->address ?? ''),
            'departed_at' => (string) $departedFormatted,
            'note' => (string) ($note ?? ''),
        ];

        $message = CloudMessage::new()
            ->withData($dataPayload)
            ->withAndroidConfig(AndroidConfig::fromArray(['priority' => 'high']));

        return $this->dispatchMulticast($message, $tokens, [
            'type' => 'vehicle_departed',
            'incident_id' => $incident->id,
        ]);
    }

    /**
     * @param  list<string>  $tokens
     * @param  array<string, mixed>  $logContext
     * @return array{
     *     sent_count: int,
     *     failed_count: int,
     *     invalid_tokens_removed: int,
     *     first_message_id: ?string
     * }
     */
    private function dispatchMulticast(CloudMessage $message, array $tokens, array $logContext): array
    {
        $tokens = array_values(array_unique(array_filter($tokens, static fn ($token): bool => is_string($token) && $token !== '')));

        if ($tokens === []) {
            Log::warning('Pominięto wysyłkę FCM — brak zarejestrowanych tokenów urządzeń.', $logContext);

            return [
                'sent_count' => 0,
                'failed_count' => 0,
                'invalid_tokens_removed' => 0,
                'first_message_id' => null,
            ];
        }

        $sentCount = 0;
        $failedCount = 0;
        $tokensToPrune = [];
        $firstMessageId = null;

        foreach (array_chunk($tokens, self::MULTICAST_CHUNK_SIZE) as $chunk) {
            $report = $this->messaging->sendMulticast($message, $chunk);

            $sentCount += $report->successes()->count();
            $failedCount += $report->failures()->count();

            if ($firstMessageId === null) {
                foreach ($report->successes()->getItems() as $successItem) {
                    $result = $successItem->result();
                    if (is_array($result) && isset($result['name']) && is_string($result['name'])) {
                        $firstMessageId = $result['name'];
                        break;
                    }
                }
            }

            $tokensToPrune = array_merge(
                $tokensToPrune,
                $report->unknownTokens(),
                $report->invalidTokens()
            );
        }

        $tokensToPrune = array_values(array_unique($tokensToPrune));
        $invalidRemoved = 0;

        if ($tokensToPrune !== []) {
            $invalidRemoved = FcmToken::whereIn('token', $tokensToPrune)->delete();
        }

        Log::info('FCM multicast message processed.', [
            ...$logContext,
            'target_tokens' => count($tokens),
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
            'invalid_tokens_removed' => $invalidRemoved,
            'first_message_id' => $firstMessageId,
        ]);

        return [
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
            'invalid_tokens_removed' => $invalidRemoved,
            'first_message_id' => $firstMessageId,
        ];
    }
}
