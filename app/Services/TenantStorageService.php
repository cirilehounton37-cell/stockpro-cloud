<?php

namespace App\Services;

use App\Support\TenantContext;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Gère le stockage persistant (S3/R2/B2 en production, local/public en local)
 * avec cloisonnement strict des fichiers par entreprise.
 */
class TenantStorageService
{
    private const ALLOWED_MEDIA_FOLDERS = ['products', 'logos', 'expenses'];

    public function mediaDiskName(): string
    {
        $configured = (string) config('filesystems.media_disk', 'public');

        if ($configured === 's3' && ! $this->isS3Configured()) {
            return 'public';
        }

        return $configured !== '' ? $configured : 'public';
    }

    public function backupDiskName(): string
    {
        $configured = (string) config('filesystems.backup_disk', config('filesystems.default', 'local'));

        if ($configured === 's3' && ! $this->isS3Configured()) {
            return 'local';
        }

        return $configured !== '' ? $configured : 'local';
    }

    public function mediaDisk(): Filesystem
    {
        return Storage::disk($this->mediaDiskName());
    }

    public function backupDisk(): Filesystem
    {
        return Storage::disk($this->backupDiskName());
    }

    public function isS3Configured(): bool
    {
        $s3 = config('filesystems.disks.s3', []);

        if (filled($s3['key'] ?? null)
            && filled($s3['secret'] ?? null)
            && filled($s3['bucket'] ?? null)) {
            return true;
        }

        if (app()->runningUnitTests()) {
            try {
                if (Storage::disk('s3')->getAdapter() instanceof \League\Flysystem\Local\LocalFilesystemAdapter) {
                    return true;
                }
            } catch (\Throwable) {
                return false;
            }
        }

        return false;
    }

    /**
     * Enregistre un fichier téléversé dans le dossier de l'entreprise active.
     */
    public function storeUploadedFile(UploadedFile $file, string $folder, ?int $companyId = null): string
    {
        if (! in_array($folder, self::ALLOWED_MEDIA_FOLDERS, true)) {
            throw new \InvalidArgumentException("Dossier média non autorisé : {$folder}");
        }

        $companyId = $companyId ?? TenantContext::id();
        if (! $companyId) {
            throw new \RuntimeException('Aucune entreprise active pour enregistrer le fichier.');
        }

        $diskName = $this->mediaDiskName();

        try {
            $stored = $file->store($folder . '/' . $companyId, $diskName);
        } catch (\Throwable $e) {
            Log::error("[STOCKPRO] Échec d'écriture média sur le disque [{$diskName}] : " . $e->getMessage(), [
                'company_id' => $companyId,
                'folder'     => $folder,
            ]);

            throw new \RuntimeException("Échec de l'enregistrement du fichier sur le stockage [{$diskName}].", 0, $e);
        }

        if (! is_string($stored) || trim($stored) === '') {
            Log::error("[STOCKPRO] Le disque [{$diskName}] a refusé l'écriture du fichier (retour false ou vide).", [
                'company_id' => $companyId,
                'folder'     => $folder,
            ]);

            throw new \RuntimeException("Impossible d'enregistrer le fichier sur le stockage [{$diskName}].");
        }

        return $stored;
    }

    /**
     * Vérifie qu'un chemin appartient strictement à l'entreprise donnée (aucune traversée possible).
     */
    public function mediaBelongsToCompany(?string $path, int $companyId): bool
    {
        if (! is_string($path) || $path === '') {
            return false;
        }

        $normalized = ltrim(str_replace('\\', '/', $path), '/');
        if (str_contains($normalized, '..')) {
            return false;
        }

        $folders = implode('|', self::ALLOWED_MEDIA_FOLDERS);

        return (bool) preg_match('#^(' . $folders . ')/' . $companyId . '/[^/]+$#', $normalized);
    }

    public function backupBelongsToCompany(?string $path, int $companyId): bool
    {
        if (! is_string($path) || $path === '') {
            return false;
        }

        $normalized = ltrim(str_replace('\\', '/', $path), '/');
        if (str_contains($normalized, '..')) {
            return false;
        }

        return (bool) preg_match('#^backups/company-' . $companyId . '/[A-Za-z0-9._-]+\.json$#', $normalized);
    }

    /**
     * Résout le disque contenant un fichier média existant (priorité au disque média configuré, puis fallback public).
     */
    public function resolveMediaDiskForPath(?string $path): ?string
    {
        if (! is_string($path) || $path === '') {
            return null;
        }

        $primary = $this->mediaDiskName();

        try {
            if (Storage::disk($primary)->exists($path)) {
                return $primary;
            }
        } catch (\Throwable $e) {
            Log::warning("[STOCKPRO] Erreur d'accès au disque média [{$primary}] pour {$path} : " . $e->getMessage());
        }

        if ($primary !== 'public') {
            try {
                if (Storage::disk('public')->exists($path)) {
                    return 'public';
                }
            } catch (\Throwable $e) {
                Log::warning("[STOCKPRO] Erreur d'accès au disque public pour {$path} : " . $e->getMessage());
            }
        }

        return null;
    }

    public function mediaExists(?string $path): bool
    {
        return $this->resolveMediaDiskForPath($path) !== null;
    }

    public function readMediaBytes(?string $path): ?string
    {
        $disk = $this->resolveMediaDiskForPath($path);
        if ($disk === null || $path === null) {
            return null;
        }

        try {
            $bytes = Storage::disk($disk)->get($path);

            return is_string($bytes) ? $bytes : null;
        } catch (\Throwable $e) {
            Log::warning("[STOCKPRO] Impossible de lire le média [{$path}] sur [{$disk}] : " . $e->getMessage());

            return null;
        }
    }

    public function deleteMedia(?string $path): void
    {
        if (! is_string($path) || $path === '') {
            return;
        }

        $primary = $this->mediaDiskName();

        try {
            if (Storage::disk($primary)->exists($path)) {
                Storage::disk($primary)->delete($path);
            }
        } catch (\Throwable $e) {
            Log::warning("[STOCKPRO] Impossible de supprimer le média [{$path}] sur [{$primary}] : " . $e->getMessage());
        }

        if ($primary !== 'public') {
            try {
                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            } catch (\Throwable $e) {
                Log::warning("[STOCKPRO] Impossible de supprimer le média [{$path}] sur [public] : " . $e->getMessage());
            }
        }
    }

    /**
     * Retourne l'URL sécurisée (isolée par tenant) pour afficher/télécharger un fichier média.
     */
    public function mediaUrl(?string $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        return route('tenant.files.show', ['path' => ltrim(str_replace('\\', '/', $path), '/')]);
    }
}
