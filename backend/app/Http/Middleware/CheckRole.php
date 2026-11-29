<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sprawdza, czy zalogowany użytkownik ma przynajmniej jedną z wymaganych ról (np. role:admin,chief).
 */
class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user()?->user;

        if (! $user || ! $user->hasAnyRole($roles)) {
            return response()->json([
                'message' => __('auth.permission'),
            ], 403);
        }

        return $next($request);
    }
}
