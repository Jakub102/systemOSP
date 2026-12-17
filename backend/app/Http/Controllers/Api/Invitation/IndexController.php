<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Invitation;

use App\Http\Resources\InvitationResource;
use App\Models\Invitation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Zwraca listę oczekujących (niewykorzystanych) zaproszeń w jednostce OSP zalogowanego członka zarządu.
 */
class IndexController
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $firehouseId = $request->user()->user->firehouse_id;
        $includeExpired = $request->boolean('include_expired', false);

        $query = Invitation::query()
            ->with(['role', 'firehouse'])
            ->where('firehouse_id', $firehouseId)
            ->whereNull('used_at')
            ->latest('id');

        if (! $includeExpired) {
            $query->where('expires_at', '>', now());
        }

        return InvitationResource::collection($query->get());
    }
}
