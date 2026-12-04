<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        TenantContext::clear();

        $user = Auth::user();
        if (! $user || ! $user->is_active || ! $user->isSuperAdmin()) {
            abort(403, 'Accès réservé au Super Administrateur de STOCKPRO CLOUD.');
        }

        return $next($request);
    }
}
