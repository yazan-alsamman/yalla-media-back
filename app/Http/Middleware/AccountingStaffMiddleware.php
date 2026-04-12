<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Accountant routes + workspace: role accountant, admin, super_admin,
 * or employee with employee_type = accounting.
 */
class AccountingStaffMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        if ($user->hasAnyRole(['accountant', 'admin', 'super_admin'])) {
            return $next($request);
        }

        if ($user->hasRole('employee') && $user->employee_type === 'accounting') {
            return $next($request);
        }

        return response()->json(['success' => false, 'message' => 'You do not have the required permissions.'], 403);
    }
}
