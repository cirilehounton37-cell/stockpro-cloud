# STOCKPRO CLOUD

Application SaaS multi-entreprises de gestion commerciale et d'inventaire en ligne (montants en **FCFA / XOF**, interface en français).

## Fonctionnalités principales

- **Multi-entreprises isolé** : cloisonnement strict par `company_id` (`BelongsToCompany`, `TenantContext`, `ResolveTenant`) et espace Super Administrateur dédié.
- **Catalogue & Stock** : catégories, produits, seuils d'alerte, valorisation achat/vente, mouvements d'entrée/sortie/inventaire avec bons PDF.
- **Gestion commerciale** : ventes (POS, remises globales, monnaie rendue, idempotence, annulation sécurisée), achats fournisseurs, règlements partiels.
- **Finances & Dettes** : dépenses par catégorie et mode de paiement, dettes clients avec remboursement FIFO, reçus et relevés PDF.
- **Documents & Rapports** : factures/reçus PDF (DomPDF), bilans d'activité et exports Excel (PhpSpreadsheet).
- **Tableau de bord temps réel** : 14 indicateurs clés et graphiques Chart.js (ventes Jour/Semaine/Mois, achats, bénéfice brut & net).
- **Paramètres & Audit** : logo, devise, moyens de paiement configurables, sauvegarde JSON isolée par entreprise et journal d'activité.

## Documentation

- Architecture multi-tenant : [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md)
- Déploiement & production : [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)

## Commandes de vérification

```bash
npm run build
php vendor/phpunit/phpunit/phpunit --testdox
```
