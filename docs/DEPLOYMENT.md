# Guide de déploiement — STOCKPRO CLOUD

Ce guide couvre le déploiement recommandé en ligne (**Render + PostgreSQL via Docker**), ainsi que le déploiement manuel sur **VPS Linux** ou **hébergement cPanel**.

---

## Option recommandée : Déploiement rapide avec Docker & Render (`render.yaml`)

Les fichiers prêts à l'emploi sont déjà inclus dans le projet :
- [Dockerfile](../Dockerfile) (build Vite + Composer + PHP 8.3 Apache + extensions PostgreSQL/GD/Zip)
- [docker/entrypoint.sh](../docker/entrypoint.sh) (port dynamique, lien storage, migrations automatiques, cache Laravel)
- [render.yaml](../render.yaml) (Blueprint Web Service + base de données PostgreSQL)

### Étapes pour mettre en ligne en quelques minutes

1. **Envoyer le code sur GitHub** (dépôt privé ou public) depuis `C:\laragon\www\stockpro-cloud`.
   *(Le fichier `.gitignore` exclut déjà `.env`, `vendor/`, `node_modules/` et `database.sqlite`.)*
2. **Créer un compte sur [Render.com](https://render.com)** (connexion possible directement avec GitHub).
3. Cliquer sur **New + → Blueprint**, sélectionner votre dépôt GitHub : Render détecte automatiquement `render.yaml` (service web `stockpro-cloud` + base `stockpro-cloud-db`).
4. Renseigner les 4 variables secrètes demandées par Render :
   - `APP_KEY` : clé générée avec `php artisan key:generate --show` (format `base64:...`)
   - `APP_URL` : l'URL attribuée par Render (ex : `https://stockpro-cloud.onrender.com`)
   - `SUPER_ADMIN_PASSWORD` : mot de passe fort pour `superadmin@stockpro.cloud`
   - `ADMIN_PASSWORD` : mot de passe fort pour `admin@stockpro.cloud`
5. Cliquer sur **Apply** : Render compile l'image Docker, migre PostgreSQL et démarre le site sur HTTPS automatiquement.
6. *(Recommandé après le premier démarrage)* Passer `RUN_SEED` à `false` dans les variables d'environnement Render.

> Note sur le stockage des fichiers (logos/produits) : sur un hébergement éphémère gratuit, activez un disque persistant monté sur `/var/www/html/storage/app/public` si vous conservez beaucoup de logos/photos entre redéploiements.

---

## Option 2 : Serveur VPS Linux (Ubuntu / Debian avec Nginx ou Apache)

### 1. Prérequis serveur

- **PHP** : `8.3` ou supérieur avec les extensions `pdo`, `pdo_pgsql` (ou `pdo_mysql` / `pdo_sqlite`), `mbstring`, `openssl`, `xml`, `ctype`, `json`, `fileinfo`, `gd`, `zip`, `intl`.
- **Composer** : `2.x`
- **Node.js & npm** : `20.x+`
- **Base de données** : PostgreSQL `15+`, MySQL `8+` ou SQLite.
- **Serveur web** : Nginx ou Apache pointant sur le dossier `public/` avec HTTPS activé.

### 2. Variables d'environnement (`.env`)

```env
APP_NAME="STOCKPRO CLOUD"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://votre-domaine.com

APP_LOCALE=fr
APP_FALLBACK_LOCALE=fr

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=stockpro_cloud
DB_USERNAME=stockpro_user
DB_PASSWORD=MOT_DE_PASSE_FORT

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database

SUPER_ADMIN_EMAIL=superadmin@votre-domaine.com
SUPER_ADMIN_PASSWORD=MOT_DE_PASSE_SUPER_ADMIN_FORT
```

### 3. Installation et build de production

```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate
npm ci
npm run build
php artisan storage:link
php artisan migrate --force
php artisan db:seed --force
php artisan optimize
```

> **Important** : En production, ne réexécutez pas `migrate:fresh`. Changez immédiatement les mots de passe par défaut définis lors du seed initial.

---

## Vérification locale avant mise en ligne

```bash
npm run build
php vendor/phpunit/phpunit/phpunit --testdox
```
