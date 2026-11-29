<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Enums\QualificationType;
use App\Http\Requests\Api\Admin\StoreQualificationRequest;
use App\Http\Requests\Api\Admin\UpdateQualificationRequest;
use App\Http\Resources\QualificationResource;
use App\Models\User;
use App\Models\UserQualification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Ewidencja uprawnień, badań lekarskich, komory dymowej i kursów członków OSP (dla zarządu).
 */
class QualificationController
{
    /**
     * Przegląd wszystkich uprawnień w jednostce z filtrami (typ, status, wygasające w N dni, wyszukiwanie).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $actor = $request->user()->user;
        $perPage = min(max($request->integer('per_page', 20), 1), 100);

        $query = UserQualification::query()
            ->with(['user.roles'])
            ->whereHas('user', function ($q) use ($actor) {
                $q->where('firehouse_id', $actor->firehouse_id)
                    ->whereDoesntHave('roles', fn ($rq) => $rq->where('name', 'system'));
            });

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        if ($request->filled('type')) {
            $query->where('type', (string) $request->input('type'));
        }

        if ($request->filled('expiring_within_days')) {
            $days = min(max($request->integer('expiring_within_days', 30), 1), 365);
            $includeExpired = filter_var($request->input('include_expired', false), FILTER_VALIDATE_BOOL);
            $query->expiringWithinDays($days, $includeExpired);
        }

        if ($request->filled('status')) {
            $today = today()->toDateString();
            $soonLimit = today()->addDays(UserQualification::DEFAULT_EXPIRING_SOON_DAYS)->toDateString();

            match ((string) $request->input('status')) {
                'expired' => $query->expired(),
                'expiring_soon' => $query->expiringWithinDays(UserQualification::DEFAULT_EXPIRING_SOON_DAYS, false),
                'valid' => $query->whereNotNull('expires_at')->whereDate('expires_at', '>', $soonLimit),
                'permanent' => $query->whereNull('expires_at'),
                default => null,
            };
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('certificate_number', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%");
                    });
            });
        }

        return QualificationResource::collection($query->orderByUrgency()->paginate($perPage));
    }

    /**
     * Dedykowany raport wygasających uprawnień (domyślnie w ciągu 30 dni + już przeterminowane).
     */
    public function expiring(Request $request): JsonResponse
    {
        $actor = $request->user()->user;
        $days = min(max($request->integer('days', UserQualification::DEFAULT_EXPIRING_SOON_DAYS), 1), 365);
        $includeExpired = filter_var($request->input('include_expired', true), FILTER_VALIDATE_BOOL);

        $qualifications = UserQualification::query()
            ->with(['user.roles'])
            ->whereHas('user', function ($q) use ($actor) {
                $q->where('firehouse_id', $actor->firehouse_id)
                    ->where('is_active', true)
                    ->whereDoesntHave('roles', fn ($rq) => $rq->where('name', 'system'));
            })
            ->when($request->filled('type'), fn ($q) => $q->where('type', (string) $request->input('type')))
            ->expiringWithinDays($days, $includeExpired)
            ->orderByUrgency()
            ->get();

        $expiredCount = $qualifications->filter(fn (UserQualification $q) => $q->validityStatus($days) === 'expired')->count();
        $expiringSoonCount = $qualifications->count() - $expiredCount;

        return response()->json([
            'summary' => [
                'days' => $days,
                'expired_count' => $expiredCount,
                'expiring_soon_count' => $expiringSoonCount,
                'total' => $qualifications->count(),
            ],
            'data' => QualificationResource::collection($qualifications),
        ], 200);
    }

    /**
     * Wszystkie uprawnienia wybranego strażaka.
     */
    public function userQualifications(Request $request, User $user): JsonResponse
    {
        if ($denied = $this->guardManageableUser($request->user()->user, $user)) {
            return $denied;
        }

        $qualifications = $user->qualifications()->get();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'full_name' => "{$user->first_name} {$user->last_name}",
            ],
            'data' => QualificationResource::collection($qualifications),
        ], 200);
    }

    /**
     * Dodanie nowego uprawnienia / badania / kursu dla strażaka.
     */
    public function store(StoreQualificationRequest $request, User $user): JsonResponse
    {
        if ($denied = $this->guardManageableUser($request->user()->user, $user)) {
            return $denied;
        }

        $data = $request->validated();
        $type = QualificationType::from($data['type']);

        $qualification = $user->qualifications()->create([
            'type' => $type->value,
            'name' => $data['name'] ?? $type->label(),
            'certificate_number' => $data['certificate_number'] ?? null,
            'issued_at' => $data['issued_at'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        return response()->json([
            'message' => __('admin.qualification_created'),
            'data' => new QualificationResource($qualification),
        ], 201);
    }

    /**
     * Edycja istniejącego uprawnienia (np. aktualizacja terminu badań lub KPP).
     */
    public function update(UpdateQualificationRequest $request, UserQualification $qualification): JsonResponse
    {
        $qualification->loadMissing('user');

        if (! $qualification->user || ($denied = $this->guardManageableUser($request->user()->user, $qualification->user))) {
            return $denied ?? response()->json(['message' => __('auth.permission')], 403);
        }

        $data = $request->validated();

        if (isset($data['type']) && (! array_key_exists('name', $data) || $data['name'] === null)) {
            $newType = QualificationType::from($data['type']);
            if ($newType !== QualificationType::OTHER_COURSE) {
                $data['name'] = $newType->label();
            }
        }

        $qualification->update($data);

        return response()->json([
            'message' => __('admin.qualification_updated'),
            'data' => new QualificationResource($qualification->refresh()),
        ], 200);
    }

    /**
     * Usunięcie uprawnienia z ewidencji.
     */
    public function destroy(Request $request, UserQualification $qualification): JsonResponse
    {
        $qualification->loadMissing('user');

        if (! $qualification->user || ($denied = $this->guardManageableUser($request->user()->user, $qualification->user))) {
            return $denied ?? response()->json(['message' => __('auth.permission')], 403);
        }

        $qualification->delete();

        return response()->json([
            'message' => __('admin.qualification_deleted'),
        ], 200);
    }

    private function guardManageableUser(User $actor, User $target): ?JsonResponse
    {
        if ($target->firehouse_id !== $actor->firehouse_id) {
            return response()->json(['message' => __('auth.permission')], 403);
        }

        if ($target->hasRole('system')) {
            return response()->json(['message' => __('admin.system_account_protected')], 403);
        }

        return null;
    }
}
