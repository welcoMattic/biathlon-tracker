#!/bin/bash
# Hook CC_PRE_RUN_HOOK : exécuté au démarrage de l'instance 0, après le build.
# La base (add-on PostgreSQL) est joignable ici : on migre et on prépare la queue.
set -e

export APP_ENV=prod
export APP_DEBUG=0

php bin/console doctrine:migrations:migrate --no-interaction --env=prod
php bin/console messenger:setup-transports --no-interaction --env=prod
php bin/console app:ibu:sync-all --env=prod || true
