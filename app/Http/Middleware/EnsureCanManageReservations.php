<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCanManageReservations
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            !$user ||
            (
                !$user->hasRole('admin') &&
                !$user->can('puede_registrar_oficios')
            )
        ) {
            abort(403);
        }

        return $next($request);
    }
}
