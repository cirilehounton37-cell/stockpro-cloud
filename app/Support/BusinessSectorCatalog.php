<?php

namespace App\Support;

class BusinessSectorCatalog
{
    public const SECTORS = [
        'commerce_general' => 'Commerce général',
        'informatique'     => 'Boutique informatique',
        'alimentation'     => 'Alimentation & Supermarché',
        'quincaillerie'    => 'Quincaillerie',
        'vetements'        => 'Magasin de vêtements et chaussures',
        'telephones'       => 'Boutique de téléphones',
        'cosmetiques'      => 'Magasin de cosmétiques',
        'librairie'        => 'Librairie et papeterie',
        'pieces_detachees' => 'Magasin de pièces détachées',
    ];

    public const DEFAULT_UNITS = [
        'pièce',
        'carton',
        'paquet',
        'boîte',
        'kg',
        'g',
        'L',
        'm',
        'lot',
        'flacon',
        'ramette',
        'sac',
    ];

    public const SALE_METHODS = [
        'comptoir'       => 'Vente au comptoir (POS)',
        'detail_gros'    => 'Détail & Demi-gros / Gros',
        'credit_client'  => 'Vente à crédit / Échéancier',
        'commande'       => 'Sur commande / Livraison',
    ];

    public static function suggestedUnitsForSector(?string $sector): array
    {
        return match ($sector) {
            'alimentation'     => ['pièce', 'carton', 'paquet', 'boîte', 'kg', 'g', 'L', 'sac'],
            'quincaillerie'    => ['pièce', 'boîte', 'carton', 'm', 'kg', 'lot', 'sac'],
            'informatique', 'telephones', 'pieces_detachees' => ['pièce', 'boîte', 'carton', 'lot', 'paquet'],
            'cosmetiques'      => ['pièce', 'flacon', 'boîte', 'paquet', 'carton'],
            'librairie'        => ['pièce', 'paquet', 'ramette', 'boîte', 'carton'],
            'vetements'        => ['pièce', 'paire', 'lot', 'paquet', 'carton'],
            default            => self::DEFAULT_UNITS,
        };
    }

    public static function suggestedCategoriesForSector(?string $sector): array
    {
        return match ($sector) {
            'informatique'     => ['Ordinateurs', 'Accessoires', 'Périphériques', 'Réseaux', 'Consommables'],
            'alimentation'     => ['Boissons', 'Épicerie', 'Produits frais', 'Entretien', 'Boulangerie'],
            'quincaillerie'    => ['Outillage', 'Plomberie', 'Électricité', 'Peinture', 'Visserie'],
            'vetements'        => ['Hommes', 'Femmes', 'Enfants', 'Chaussures', 'Accessoires'],
            'telephones'       => ['Smartphones', 'Chargeurs & Câbles', 'Écouteurs', 'Coques & Verres', 'Tablettes'],
            'cosmetiques'      => ['Soins visage', 'Parfums', 'Cheveux', 'Corps', 'Maquillage'],
            'librairie'        => ['Fournitures scolaires', 'Livres', 'Papeterie bureau', 'Impression'],
            'pieces_detachees' => ['Moteur', 'Freinage', 'Électrique', 'Filtration', 'Carrosserie'],
            default            => ['Produits courants', 'Nouveautés', 'Promotions'],
        };
    }
}
