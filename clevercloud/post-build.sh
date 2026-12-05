#!/bin/bash -l
# Hook CC_POST_BUILD_HOOK (recette série blog.welcomattic.com "Symfony sur Clever Cloud #2") :
# exécuté une seule fois par commit, pendant le build, avant l'archive.
set -euo pipefail

export APP_ENV=prod
export APP_DEBUG=0
# Secours si APP_SECRET n'est pas défini (aucune session côté app).
export APP_SECRET="${APP_SECRET:-$(openssl rand -hex 32)}"

echo "==> Importmap packages"
php bin/console importmap:install --env=prod --no-debug

echo "==> Compiling assets"
php bin/console asset-map:compile --env=prod --no-debug

echo "==> Warming up the cache"
php bin/console cache:warmup --env=prod --no-debug

# Migrations et queue uniquement si l'add-on PostgreSQL est lié (POSTGRESQL_ADDON_URI injecté).
# Sans add-on, le build ne doit pas échouer : l'app démarre avec une base vide.
if [ -n "${POSTGRESQL_ADDON_URI:-}" ]; then
    echo "==> Doctrine migrations"
    php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration --env=prod --no-debug

    echo "==> Messenger transports"
    php bin/console messenger:setup-transports --no-interaction --env=prod --no-debug
else
    echo "==> Aucun add-on PostgreSQL lié : migrations ignorées pour ce build"
fi
