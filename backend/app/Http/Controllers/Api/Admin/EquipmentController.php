<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Enums\EquipmentStatus;
use App\Http\Requests\Api\Admin\StoreEquipmentRequest;
use App\Http\Requests\Api\Admin\UpdateEquipmentRequest;
use App\Http\Resources\EquipmentResource;
use App\Models\Equipment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Ewidencja sprzętu OSP (przeglądy, legalizacje, stan magazynowy i przypisanie do pojazdów).
 */
class EquipmentController
{
    /**
     * Lista sprzętu w jednostce z filtrami (kategoria, status, pojazd/magazyn, przeglądy, niski stan, wyszukiwanie).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $actor = $request->user()->user;
        $perPage = min(max($request->integer('per_page', 20), 1), 100);

        $query = Equipment::query()
            ->with('vehicle')
            ->where('firehouse_id', $actor->firehouse_id);

        if ($request->filled('category')) {
            $query->where('category', (string) $request->input('category'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('vehicle_id')) {
            $query->where('vehicle_id', $request->integer('vehicle_id'));
        } elseif ($request->input('location_scope') === 'warehouse') {
            $query->whereNull('vehicle_id');
        }

        if ($request->filled('expiring_within_days')) {
            $days = min(max($request->integer('expiring_within_days', Equipment::DEFAULT_EXPIRING_SOON_DAYS), 1), 365);
            $includeExpired = filter_var($request->input('include_expired', false), FILTER_VALIDATE_BOOL);
            $query->expiringWithinDays($days, $includeExpired);
        }

        if (filter_var($request->input('has_expired', false), FILTER_VALIDATE_BOOL)) {
            $query->withExpiredInspection();
        }

        if (filter_var($request->input('low_stock', false), FILTER_VALIDATE_BOOL)) {
            $query->lowStock();
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('inventory_number', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        return EquipmentResource::collection($query->orderByUrgency()->paginate($perPage));
    }

    /**
     * Raport alertów sprzętowych dla gospodarza i naczelnika:
     * kończące się/przeterminowane przeglądy, niski stan magazynowy oraz sprzęt uszkodzony.
     */
    public function alerts(Request $request): JsonResponse
    {
        $actor = $request->user()->user;
        $days = min(max($request->integer('days', Equipment::DEFAULT_EXPIRING_SOON_DAYS), 1), 365);
        $endDate = today()->addDays($days)->toDateString();

        $items = Equipment::query()
            ->with('vehicle')
            ->where('firehouse_id', $actor->firehouse_id)
            ->where('status', '!=', EquipmentStatus::DECOMMISSIONED->value)
            ->where(function ($q) use ($endDate) {
                $q->where(fn ($sub) => $sub->whereNotNull('inspection_expires_at')->whereDate('inspection_expires_at', '<=', $endDate))
                    ->orWhereColumn('quantity', '<', 'min_quantity')
                    ->orWhere('status', EquipmentStatus::DAMAGED->value);
            })
            ->orderByUrgency()
            ->get();

        return response()->json([
            'summary' => [
                'days' => $days,
                'total_alerts' => $items->count(),
                'expired_inspection_count' => $items->filter(fn (Equipment $e) => $e->inspectionStatus($days) === 'expired')->count(),
                'expiring_inspection_count' => $items->filter(fn (Equipment $e) => $e->inspectionStatus($days) === 'expiring_soon')->count(),
                'low_stock_count' => $items->filter(fn (Equipment $e) => $e->isLowStock())->count(),
                'damaged_count' => $items->filter(fn (Equipment $e) => $e->status === EquipmentStatus::DAMAGED->value)->count(),
            ],
            'data' => EquipmentResource::collection($items),
        ], 200);
    }

    /**
     * Szczegóły pozycji sprzętowej.
     */
    public function show(Request $request, Equipment $equipment): EquipmentResource|JsonResponse
    {
        if ($equipment->firehouse_id !== $request->user()->user->firehouse_id) {
            return response()->json(['message' => __('auth.permission')], 403);
        }

        return new EquipmentResource($equipment->load('vehicle'));
    }

    /**
     * Dodanie nowej pozycji sprzętu do ewidencji.
     */
    public function store(StoreEquipmentRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['firehouse_id'] = $request->user()->user->firehouse_id;
        $data['status'] = $data['status'] ?? EquipmentStatus::OPERATIONAL->value;
        $data['quantity'] = $data['quantity'] ?? 1;
        $data['min_quantity'] = $data['min_quantity'] ?? 1;
        $data['unit'] = $data['unit'] ?? 'szt.';

        $equipment = Equipment::create($data);

        return response()->json([
            'message' => __('admin.equipment_created'),
            'data' => new EquipmentResource($equipment->load('vehicle')),
        ], 201);
    }

    /**
     * Edycja sprzętu (np. aktualizacja stanu magazynowego, terminu przeglądu, przypisania do pojazdu).
     */
    public function update(UpdateEquipmentRequest $request, Equipment $equipment): JsonResponse
    {
        if ($equipment->firehouse_id !== $request->user()->user->firehouse_id) {
            return response()->json(['message' => __('auth.permission')], 403);
        }

        $equipment->update($request->validated());

        return response()->json([
            'message' => __('admin.equipment_updated'),
            'data' => new EquipmentResource($equipment->refresh()->load('vehicle')),
        ], 200);
    }

    /**
     * Usunięcie sprzętu z ewidencji.
     */
    public function destroy(Request $request, Equipment $equipment): JsonResponse
    {
        if ($equipment->firehouse_id !== $request->user()->user->firehouse_id) {
            return response()->json(['message' => __('auth.permission')], 403);
        }

        $equipment->delete();

        return response()->json([
            'message' => __('admin.equipment_deleted'),
        ], 200);
    }
}
