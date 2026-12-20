#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

# Adapter le port Apache à la variable $PORT fournie par l'hébergeur (Render, Railway, Fly.io)
PORT="${PORT:-80}"
sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

if [ -z "${APP_KEY:-}" ]; then
    echo "[STOCKPRO] Attention: APP_KEY absent, génération temporaire..."
    export APP_KEY="$(php artisan key:generate --show)"
fi

if [ ! -L public/storage ]; then
    php artisan storage:link || true
fi

# Attendre brièvement la base de données si elle démarre en parallèle, puis migrer
ATTEMPTS=0
until php artisan migrate --force; do
    ATTEMPTS=$((ATTEMPTS + 1))
    if [ "$ATTEMPTS" -ge 10 ]; then
        echo "[STOCKPRO] Échec de connexion ou migration base de données."
        exit 1
    fi
    echo "[STOCKPRO] Base de données indisponible, nouvelle tentative dans 3s..."
    sleep 3
done

# Seed initial uniquement au premier démarrage (DatabaseSeeder reste gardé contre la recréation des comptes démo)
if [ "${RUN_SEED:-false}" = "true" ]; then
    php artisan db:seed --force
fi

php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Préparer et limiter la taille du journal du planificateur sous www-data
touch storage/logs/scheduler.log
chown www-data:www-data storage/logs/scheduler.log
if [ "$(wc -c < storage/logs/scheduler.log)" -gt 5242880 ]; then
    tail -n 500 storage/logs/scheduler.log > storage/logs/scheduler.log.tmp && mv storage/logs/scheduler.log.tmp storage/logs/scheduler.log
    chown www-data:www-data storage/logs/scheduler.log
fi

# Démarrer le planificateur Laravel en boucle supervisée sous www-data
su -s /bin/sh www-data -c '
    while true; do
        php artisan schedule:work >> storage/logs/scheduler.log 2>&1 || true
        echo "[STOCKPRO] $(date -Is) schedule:work arrêté, relance dans 5s..." >> storage/logs/scheduler.log
        sleep 5
    done
' &

exec apache2-foreground
