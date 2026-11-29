<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Enums\VehicleStatus;
use App\Http\Requests\Api\Admin\StoreVehicleRequest;
use App\Http\Requests\Api\Admin\UpdateVehicleRequest;
use App\Http\Resources\VehicleResource;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Ewidencja pojazdów OSP (przeglądy techniczne, ubezpieczenia OC/AC, status bojowy).
 */
class VehicleController
{
    /**
     * Lista pojazdów w jednostce z filtrami (typ, status, wygasające dokumenty, wyszukiwanie).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $actor = $request->user()->user;

        $query = Vehicle::query()
            ->where('firehouse_id', $actor->firehouse_id);

        if ($request->filled('type')) {
            $query->where('type', (string) $request->input('type'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('expiring_within_days')) {
            $days = min(max($request->integer('expiring_within_days', Vehicle::DEFAULT_EXPIRING_SOON_DAYS), 1), 365);
            $includeExpired = filter_var($request->input('include_expired', false), FILTER_VALIDATE_BOOL);
            $query->expiringWithinDays($days, $includeExpired);
        }

        if (filter_var($request->input('has_expired', false), FILTER_VALIDATE_BOOL)) {
            $query->withExpiredDocuments();
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('operational_number', 'like', "%{$search}%")
                    ->orWhere('registration_number', 'like', "%{$search}%")
                    ->orWhere('insurance_policy_number', 'like', "%{$search}%");
            });
        }

        $vehicles = $query->orderBy('operational_number')->get();

        return VehicleResource::collection($vehicles);
    }

    /**
     * Raport pojazdów z kończącym się przeglądem technicznym lub ubezpieczeniem (domyślnie 30 dni + przeterminowane).
     */
    public function expiring(Request $request): JsonResponse
    {
        $actor = $request->user()->user;
        $days = min(max($request->integer('days', Vehicle::DEFAULT_EXPIRING_SOON_DAYS), 1), 365);
        $includeExpired = filter_var($request->input('include_expired', true), FILTER_VALIDATE_BOOL);

        $vehicles = Vehicle::query()
            ->where('firehouse_id', $actor->firehouse_id)
            ->expiringWithinDays($days, $includeExpired)
            ->orderBy('operational_number')
            ->get();

        return response()->json([
            'summary' => [
                'days' => $days,
                'vehicles_count' => $vehicles->count(),
                'expired_inspection_count' => $vehicles->filter(fn (Vehicle $v) => $v->inspectionStatus($days) === 'expired')->count(),
                'expiring_inspection_count' => $vehicles->filter(fn (Vehicle $v) => $v->inspectionStatus($days) === 'expiring_soon')->count(),
                'expired_insurance_count' => $vehicles->filter(fn (Vehicle $v) => $v->insuranceStatus($days) === 'expired')->count(),
                'expiring_insurance_count' => $vehicles->filter(fn (Vehicle $v) => $v->insuranceStatus($days) === 'expiring_soon')->count(),
            ],
            'data' => VehicleResource::collection($vehicles),
        ], 200);
    }

    /**
     * Szczegóły pojazdu.
     */
    public function show(Request $request, Vehicle $vehicle): VehicleResource|JsonResponse
    {
        if ($vehicle->firehouse_id !== $request->user()->user->firehouse_id) {
            return response()->json(['message' => __('auth.permission')], 403);
        }

        return new VehicleResource($vehicle);
    }

    /**
     * Dodanie nowego pojazdu do ewidencji jednostki.
     */
    public function store(StoreVehicleRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['firehouse_id'] = $request->user()->user->firehouse_id;
        $data['status'] = $data['status'] ?? VehicleStatus::OPERATIONAL->value;

        $vehicle = Vehicle::create($data);

        return response()->json([
            'message' => __('admin.vehicle_created'),
            'data' => new VehicleResource($vehicle),
        ], 201);
    }

    /**
     * Edycja danych pojazdu (m.in. aktualizacja terminu przeglądu, polisy ubezpieczeniowej i statusu).
     */
    public function update(UpdateVehicleRequest $request, Vehicle $vehicle): JsonResponse
    {
        if ($vehicle->firehouse_id !== $request->user()->user->firehouse_id) {
            return response()->json(['message' => __('auth.permission')], 403);
        }

        $vehicle->update($request->validated());

        return response()->json([
            'message' => __('admin.vehicle_updated'),
            'data' => new VehicleResource($vehicle->refresh()),
        ], 200);
    }

    /**
     * Usunięcie pojazdu z ewidencji.
     */
    public function destroy(Request $request, Vehicle $vehicle): JsonResponse
    {
        if ($vehicle->firehouse_id !== $request->user()->user->firehouse_id) {
            return response()->json(['message' => __('auth.permission')], 403);
        }

        $vehicle->delete();

        return response()->json([
            'message' => __('admin.vehicle_deleted'),
        ], 200);
    }
}
