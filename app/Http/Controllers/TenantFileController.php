<?php

namespace App\Http\Controllers;

use App\Services\TenantStorageService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sert les fichiers média (logos, photos produits, justificatifs)
 * uniquement aux utilisateurs authentifiés appartenant à l'entreprise propriétaire
 * et disposant des permissions métier adaptées.
 */
class TenantFileController extends Controller
{
    public function show(Request $request, TenantStorageService $storage): Response
    {
        $companyId = TenantContext::id();
        $path = ltrim(str_replace('\\', '/', (string) $request->query('path', '')), '/');

        if (! $companyId || ! $storage->mediaBelongsToCompany($path, $companyId)) {
            abort(403, 'Accès non autorisé à ce fichier.');
        }

        if (! $this->userCanAccessFolder($path)) {
            abort(403, 'Vous ne disposez pas des droits nécessaires pour consulter ce document.');
        }

        $diskName = $storage->resolveMediaDiskForPath($path);
        if (! $diskName) {
            abort(404, 'Fichier introuvable.');
        }

        $bytes = $storage->readMediaBytes($path);
        if ($bytes === null) {
            abort(404, 'Fichier introuvable.');
        }

        $detectedMime = null;
        try {
            $detectedMime = Storage::disk($diskName)->mimeType($path) ?: null;
        } catch (\Throwable $e) {
            Log::warning("[STOCKPRO] Impossible de détecter le type MIME de {$path} : " . $e->getMessage());
        }

        $mime = $this->detectMimeType($path, $detectedMime);

        return response($bytes, 200, [
            'Content-Type'           => $mime,
            'Content-Disposition'    => 'inline; filename="' . basename($path) . '"',
            'Cache-Control'          => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function userCanAccessFolder(string $path): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        if ($user->hasRole('admin')) {
            return true;
        }

        $folder = explode('/', $path)[0] ?? '';

        return match ($folder) {
            'logos'    => true,
            'products' => $user->canAny([
                'products.view',
                'products.manage',
                'sales.view',
                'sales.create',
                'purchases.manage',
                'stock.view',
                'stock.adjust',
            ]),
            'expenses' => $user->canAny(['expenses.view', 'expenses.manage']),
            default    => false,
        };
    }

    private function detectMimeType(string $path, ?string $detected): string
    {
        if ($detected && $detected !== 'application/octet-stream') {
            return $detected;
        }

        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png'         => 'image/png',
            'webp'        => 'image/webp',
            'pdf'         => 'application/pdf',
            default       => 'application/octet-stream',
        };
    }
}
