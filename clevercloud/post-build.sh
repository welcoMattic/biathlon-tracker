#!/bin/bash
# Hook CC_POST_BUILD_HOOK : exécuté pendant le build Clever Cloud, après le composer install.
set -e

# Force l'environnement prod même si les env vars de l'app ne sont pas encore appliquées au build.
export APP_ENV=prod
export APP_DEBUG=0
# Secours si APP_SECRET n'est pas défini : aucune session/CSRF côté app, une valeur aléatoire par build suffit.
export APP_SECRET="${APP_SECRET:-$(openssl rand -hex 32)}"

php bin/console cache:warmup --env=prod
php bin/console asset-mapper:compile
