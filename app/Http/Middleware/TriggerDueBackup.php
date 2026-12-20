<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rattrape la sauvegarde quotidienne après mise en veille (utile sur Render Free)
 * sans bloquer la réponse HTTP envoyée à l'utilisateur.
 */
class TriggerDueBackup
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (app()->runningUnitTests() || $request->expectsJson()) {
            return;
        }

        if (! config('app.auto_backup_enabled', true)) {
            return;
        }

        $cacheKey = 'stockpro:due_backup_checked:' . now()->toDateString();
        if (! Cache::add($cacheKey, true, now()->addMinutes(30))) {
            return;
        }

        try {
            if (! Schema::hasTable('platform_settings')) {
                return;
            }

            Artisan::call('stockpro:backup-if-due');
        } catch (\Throwable $e) {
            Log::warning('[STOCKPRO] Échec du rattrapage de sauvegarde automatique : ' . $e->getMessage());
        }
    }
}
