<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user('api')?->activo) {
            return response()->json([
                'message' => 'El usuario no está autenticado o se encuentra inactivo.',
            ], 401);
        }

        return $next($request);
    }
}
