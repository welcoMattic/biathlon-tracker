#!/bin/bash
# Hook CC_PRE_RUN_HOOK : exécuté au démarrage de l'instance 0, après le build.
# Ne touche à la base que si un add-on PostgreSQL est lié (POSTGRESQL_ADDON_URI injecté),
# sinon on laisse l'app démarrer sans données plutôt que de faire échouer le healthcheck.
export APP_ENV=prod
export APP_DEBUG=0
export APP_SECRET="${APP_SECRET:-$(openssl rand -hex 32)}"

if [ -n "$POSTGRESQL_ADDON_URI" ] || [ -n "$DATABASE_URL" ]; then
    php bin/console doctrine:migrations:migrate --no-interaction --env=prod
    php bin/console messenger:setup-transports --no-interaction --env=prod
    php bin/console app:ibu:sync-all --env=prod || true
else
    echo "Aucun add-on PostgreSQL lié : migrations ignorées (l'app démarre avec une base vide)."
fi
