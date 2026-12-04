<?php

namespace App\Support;

/**
 * Liste des permissions de l'application, regroupées par thème,
 * avec leur libellé en français et les valeurs par défaut de chaque rôle.
 */
class PermissionCatalog
{
    /**
     * @return array<string, array<string, string>> groupe => [permission => libellé]
     */
    public static function groups(): array
    {
        return [
            'Produits' => [
                'products.view'   => 'Voir la liste des produits',
                'products.manage' => 'Ajouter, modifier et archiver les produits',
            ],
            'Catégories' => [
                'categories.view'   => 'Voir les catégories',
                'categories.manage' => 'Ajouter, modifier et supprimer les catégories',
            ],
            'Ventes' => [
                'sales.view'   => "Consulter l'historique des ventes",
                'sales.create' => 'Enregistrer une vente',
                'sales.cancel' => 'Annuler une vente',
            ],
            'Clients' => [
                'clients.view'    => 'Voir les clients',
                'clients.create'  => 'Ajouter un client',
                'clients.manage'  => 'Modifier et supprimer un client',
                'clients.collect' => "Encaisser les dettes d'un client",
            ],
            'Achats et fournisseurs' => [
                'suppliers.manage' => 'Gérer les fournisseurs',
                'purchases.manage' => 'Enregistrer, annuler et payer les achats',
            ],
            'Stock' => [
                'stock.view'   => "Voir les mouvements de stock",
                'stock.adjust' => 'Corriger le stock (inventaire)',
            ],
            'Tableau de bord' => [
                'dashboard.full' => "Voir les chiffres de toute l'entreprise (bénéfice, créances)",
            ],
            'Dépenses' => [
                'expenses.view'   => "Consulter les dépenses de l'entreprise",
                'expenses.manage' => 'Enregistrer, modifier et supprimer les dépenses',
            ],
            'Rapports et audit' => [
                'reports.view'   => 'Consulter les rapports financiers et commerciaux',
                'reports.export' => 'Exporter les rapports en PDF et Excel',
                'audit.view'     => "Consulter le journal d'activité",
            ],
        ];
    }

    /**
     * @return array<string, string> permission => libellé
     */
    public static function all(): array
    {
        $all = [];
        foreach (self::groups() as $permissions) {
            $all += $permissions;
        }

        return $all;
    }

    /**
     * Permissions accordées par défaut à chaque rôle
     * (l'administrateur reçoit toujours tout).
     */
    public static function defaults(): array
    {
        return [
            'gerant'    => array_keys(self::all()),
            'vendeur'   => [
                'products.view',
                'categories.view',
                'sales.view',
                'sales.create',
                'clients.view',
                'clients.create',
            ],
            'comptable' => [
                'products.view',
                'categories.view',
                'sales.view',
                'clients.view',
                'clients.collect',
                'suppliers.manage',
                'purchases.manage',
                'stock.view',
                'dashboard.full',
                'expenses.view',
                'expenses.manage',
                'reports.view',
                'reports.export',
                'audit.view',
            ],
        ];
    }
}