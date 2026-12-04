<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Résout et verrouille le contexte d'entreprise (company_id) sur chaque requête
 * authentifiée vers l'espace commercial.
 */
class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        TenantContext::clear();

        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Votre compte utilisateur a été désactivé.']);
        }

        // Le Super Administrateur n'accède pas automatiquement aux données privées des entreprises.
        if ($user->isSuperAdmin()) {
            abort(403, "Accès refusé : l'espace commercial est réservé aux comptes d'entreprise.");
        }

        if (! $user->company_id || ! $user->company) {
            abort(403, 'Aucune entreprise associée à ce compte.');
        }

        if (! $user->company->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => "L'espace de cette entreprise est actuellement suspendu."]);
        }

        TenantContext::set((int) $user->company_id);

        try {
            return $next($request);
        } finally {
            TenantContext::clear();
        }
    }
}
