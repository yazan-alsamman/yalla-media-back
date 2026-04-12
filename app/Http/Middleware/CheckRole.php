<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stub middleware — register in bootstrap/app.php if you need a custom role check.
 * Spatie RoleMiddleware is used for route role:... in this project.
 */
class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        return $next($request);
    }
}
