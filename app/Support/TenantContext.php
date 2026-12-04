<?php

namespace App\Support;

use Spatie\Permission\PermissionRegistrar;

/**
 * Contexte d'isolation multi-entreprises pour la requête ou tâche courante.
 * Toutes les requêtes métier s'appuient sur cet identifiant d'entreprise.
 */
class TenantContext
{
    private static ?int $companyId = null;
    private static bool $bypassed = false;

    public static function set(?int $companyId): void
    {
        self::$companyId = $companyId;

        if ($companyId !== null) {
            app(PermissionRegistrar::class)->setPermissionsTeamId($companyId);
        }
    }

    public static function id(): ?int
    {
        return self::$companyId;
    }

    public static function clear(): void
    {
        self::$companyId = null;
        self::$bypassed = false;
    }

    public static function bypassed(): bool
    {
        return self::$bypassed;
    }

    /**
     * Exécute un bloc dans le contexte explicite d'une entreprise donnée,
     * puis restaure l'état précédent.
     */
    public static function runFor(?int $companyId, callable $callback): mixed
    {
        $prevId = self::$companyId;
        $prevBypass = self::$bypassed;

        try {
            self::$bypassed = false;
            self::set($companyId);

            return $callback();
        } finally {
            self::$bypassed = $prevBypass;
            self::set($prevId);
        }
    }

    /**
     * Désactive temporairement le filtre global d'entreprise (réservé
     * aux opérations système ou statistiques agrégées du Super Admin).
     */
    public static function withoutScoping(callable $callback): mixed
    {
        $prevBypass = self::$bypassed;

        try {
            self::$bypassed = true;

            return $callback();
        } finally {
            self::$bypassed = $prevBypass;
        }
    }
}
