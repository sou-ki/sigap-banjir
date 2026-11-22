<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    private const ACTIONS = ['view', 'create', 'update', 'approve', 'confirm'];

    public function handle(Request $request, Closure $next, string $permission, string $action = 'view'): Response
    {
        abort_unless(
            in_array($action, self::ACTIONS, true)
                && $request->user()?->hasPermission($permission, $action),
            403
        );

        return $next($request);
    }
}
