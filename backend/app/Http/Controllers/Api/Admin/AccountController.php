<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Enums\ReadinessStatus;
use App\Http\Requests\Api\Admin\UpdateUserRequest;
use App\Http\Resources\AdminUserResource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

/**
 * Panel zarządzania kontami strażaków (przeglądanie, edycja danych/adresu/ról, blokowanie i odblokowanie).
 */
class AccountController
{
    /**
     * Lista kont strażaków w jednostce z wyszukiwaniem, filtrowaniem i paginacją.
     * Konto techniczne 'system' jest ukryte.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $actor = $request->user()->user;
        $perPage = min(max($request->integer('per_page', 20), 1), 100);

        $query = User::query()
            ->with(['account', 'roles', 'firehouse', 'qualifications'])
            ->where('firehouse_id', $actor->firehouse_id)
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'system'));

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('street', 'like', "%{$search}%")
                    ->orWhere('postal_code', 'like', "%{$search}%")
                    ->orWhereHas('account', fn ($aq) => $aq->where('email', 'like', "%{$search}%"));
            });
        }

        if ($request->has('is_active') && $request->input('is_active') !== null && $request->input('is_active') !== '') {
            $isActive = filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isActive !== null) {
                $query->where('is_active', $isActive);
            }
        }

        if ($request->filled('readiness_status')) {
            $query->where('readiness_status', (string) $request->input('readiness_status'));
        }

        if ($request->filled('role')) {
            $roleName = (string) $request->input('role');
            $query->whereHas('roles', fn ($rq) => $rq->where('name', $roleName));
        }

        if ($request->filled('qualification_type')) {
            $type = (string) $request->input('qualification_type');
            $query->whereHas('qualifications', fn ($qq) => $qq->where('type', $type));
        }

        if ($request->filled('expiring_within_days')) {
            $days = min(max($request->integer('expiring_within_days', 30), 1), 365);
            $includeExpired = filter_var($request->input('include_expired', false), FILTER_VALIDATE_BOOL);
            $query->whereHas('qualifications', fn ($qq) => $qq->expiringWithinDays($days, $includeExpired));
        }

        if (filter_var($request->input('has_expired', false), FILTER_VALIDATE_BOOL)) {
            $query->whereHas('qualifications', fn ($qq) => $qq->expired());
        }

        $users = $query
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate($perPage);

        return AdminUserResource::collection($users);
    }

    /**
     * Szczegóły pojedynczego konta.
     */
    public function show(Request $request, User $user): AdminUserResource|JsonResponse
    {
        if ($denied = $this->guardManageableTarget($request->user()->user, $user, requireAdminForAdmin: false)) {
            return $denied;
        }

        return new AdminUserResource($user->load(['account', 'roles', 'firehouse', 'qualifications']));
    }

    /**
     * Edycja danych profilu, adresu, e-maila, ról oraz statusu aktywności konta.
     */
    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $actor = $request->user()->user;

        if ($denied = $this->guardManageableTarget($actor, $user, requireAdminForAdmin: true)) {
            return $denied;
        }

        $data = $request->validated();
        $isBeingBlocked = ($data['is_active'] ?? null) === false;

        if ($isBeingBlocked && $user->id === $actor->id) {
            return response()->json(['message' => __('admin.cannot_block_self')], 422);
        }

        if (isset($data['role_ids']) && $user->id === $actor->id && $actor->hasRole('admin')) {
            $adminRoleId = Role::where('name', 'admin')->value('id');
            if ($adminRoleId && ! in_array((int) $adminRoleId, array_map('intval', $data['role_ids']), true)) {
                return response()->json(['message' => __('admin.cannot_remove_own_admin')], 422);
            }
        }

        DB::transaction(function () use ($user, $data, $isBeingBlocked): void {
            if (array_key_exists('email', $data) && $user->account) {
                $user->account->update(['email' => $data['email']]);
            }

            $userFields = array_intersect_key($data, array_flip([
                'first_name',
                'last_name',
                'phone_number',
                'postal_code',
                'city',
                'street',
                'house_number',
                'apartment_number',
                'readiness_status',
                'is_active',
            ]));

            if ($isBeingBlocked) {
                $userFields['readiness_status'] = ReadinessStatus::INACTIVE->value;
            }

            if ($userFields !== []) {
                $user->update($userFields);
            }

            if (isset($data['role_ids'])) {
                $user->roles()->sync($data['role_ids']);
            }

            if ($isBeingBlocked) {
                $user->revokeAllTokens();
            }
        });

        return response()->json([
            'message' => __('admin.updated'),
            'data' => new AdminUserResource($user->refresh()->load(['account', 'roles', 'firehouse'])),
        ], 200);
    }

    /**
     * Blokuje konto: wyłącza aktywność i gotowość oraz natychmiast usuwa sesje Sanctum i tokeny FCM.
     */
    public function block(Request $request, User $user): JsonResponse
    {
        $actor = $request->user()->user;

        if ($denied = $this->guardManageableTarget($actor, $user, requireAdminForAdmin: true)) {
            return $denied;
        }

        if ($user->id === $actor->id) {
            return response()->json(['message' => __('admin.cannot_block_self')], 422);
        }

        if (! $user->is_active) {
            return response()->json(['message' => __('admin.already_blocked')], 409);
        }

        DB::transaction(function () use ($user): void {
            $user->update([
                'is_active' => false,
                'readiness_status' => ReadinessStatus::INACTIVE->value,
            ]);

            $user->revokeAllTokens();
        });

        return response()->json([
            'message' => __('admin.blocked'),
            'data' => new AdminUserResource($user->refresh()->load(['account', 'roles', 'firehouse'])),
        ], 200);
    }

    /**
     * Odblokowuje wcześniej zablokowane konto.
     */
    public function unblock(Request $request, User $user): JsonResponse
    {
        $actor = $request->user()->user;

        if ($denied = $this->guardManageableTarget($actor, $user, requireAdminForAdmin: true)) {
            return $denied;
        }

        if ($user->is_active) {
            return response()->json(['message' => __('admin.already_active')], 409);
        }

        $user->update(['is_active' => true]);

        return response()->json([
            'message' => __('admin.unblocked'),
            'data' => new AdminUserResource($user->refresh()->load(['account', 'roles', 'firehouse'])),
        ], 200);
    }

    /**
     * Wspólna ochrona przed zarządzaniem kontami spoza jednostki, kontem 'system' oraz eskalacją na 'admin'.
     */
    private function guardManageableTarget(User $actor, User $target, bool $requireAdminForAdmin): ?JsonResponse
    {
        if ($target->firehouse_id !== $actor->firehouse_id) {
            return response()->json(['message' => __('auth.permission')], 403);
        }

        if ($target->hasRole('system')) {
            return response()->json(['message' => __('admin.system_account_protected')], 403);
        }

        if ($requireAdminForAdmin && $target->hasRole('admin') && ! $actor->hasRole('admin')) {
            return response()->json(['message' => __('admin.admin_permission_required')], 403);
        }

        return null;
    }
}
