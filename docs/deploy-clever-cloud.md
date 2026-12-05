# Déploiement sur Clever Cloud (depuis GitHub)

## 1. Prérequis

- Compte Clever Cloud, dépôt GitHub `welcoMattic/biathlon-tracker` à jour (branche suivie : `main` ou `vibe/...`).
- Les fichiers de déploiement sont dans le dépôt : `clevercloud/post-build.sh`, `clevercloud/pre-run.sh`, `public/.user.ini`.

## 2. Créer l’application depuis GitHub (Console)

> **Ne jamais définir `CC_RUN_COMMAND`** (ni changer le port) : le runtime PHP Apache managé écoute déjà sur le port public attendu par Clever Cloud. Un `php -S ...` custom provoque des 404/503 (l’edge n’atteint pas l’app). Type d’app requis : **PHP** (Apache + PHP-FPM), branche suivie : `main`.

1. Console Clever Cloud → **Create an application** → section **"Create an application from a GitHub repository"**.
2. **Link your GitHub account** et autoriser Clever Cloud sur GitHub (l’app a besoin des droits d’admin sur le dépôt pour poser le webhook).
3. Sélectionner le dépôt `welcoMattic/biathlon-tracker`, choisir la branche à suivre (par défaut la branche par défaut ; modifiable ensuite dans l’onglet **Information** de l’app).
4. Choisir le runtime **PHP**.
5. Le webhook est posé automatiquement : **chaque push sur la branche suivie déclenche un déploiement**. Un déploiement peut aussi être relancé à la main depuis la console (bouton redeploy / activité).

> Tu peux déclencher le déploiement GitHub **dès que** : l’app est créée depuis le dépôt, l’add-on PostgreSQL est lié (étape 3), et les variables d’environnement ci-dessous sont renseignées (étape 4). Le premier déploiement est alors possible immédiatement.

## 3. Créer et lier l’add-on PostgreSQL

- Console → **Add-ons** → créer **PostgreSQL** → **link** à l’application.
- Le linkage injecte automatiquement `POSTGRESQL_ADDON_URI`, `POSTGRESQL_ADDON_VERSION`, etc. dans l’environnement de l’app.
- L’application lit `POSTGRESQL_ADDON_URI` en priorité (`config/packages/doctrine.yaml`), aucune variable `DATABASE_URL` à copier : les 3 rôles PostgreSQL (données Doctrine, queue Messenger, cache) utilisent cette connexion. En local, `DATABASE_URL` (.env) sert de repli.

## 4. Variables d’environnement à définir sur l’application (Console → Environment variables)

| Variable | Valeur | Rôle |
|---|---|---|
| `APP_ENV` | `prod` | environnement Symfony |
| `APP_DEBUG` | `0` | pas de debug en prod |
| `APP_SECRET` | `openssl rand -hex 32` | secret Symfony (générer une valeur aléatoire) |
| `CC_WEBROOT` | `/public` | DocumentRoot Apache (sinon composer.json/.env exposés) |
| `CC_PHP_VERSION` | `8.4` | runtime PHP 8.4 |
| `CC_COMPOSER_VERSION` | `2` | pinne Composer 2 au build |
| `CC_PHP_COMPOSER_FLAGS` | `--no-interaction --no-progress` | retire le `--no-scripts` par défaut du build : les auto-scripts Composer (dont `importmap:install`) s’exécutent pendant le build |
| `CC_HEALTH_CHECK_PATH` | `/cc-health` | healthcheck (listener `HealthCheckListener`, sans DB, prioritaire) |
| `CC_POST_BUILD_HOOK` | `./clevercloud/post-build.sh` | `importmap:install` (assets/vendor est gitignored) + `asset-map:compile` + `cache:warmup` + migrations Doctrine + setup queue Messenger — une seule fois par commit |
| `CC_WORKER_COMMAND_0` | `php bin/console messenger:consume async --time-limit=3500` | consommation de la queue (fetchs live) |
| `CC_WORKER_COMMAND_1` | `php bin/console messenger:consume scheduler` | scheduler interne (transport Messenger `scheduler`) : `app:ibu:sync-live` toutes les minutes (`#[AsCronTask]`) — en 8.2, plus de commande `scheduler:run` |
| `IBU_API_KEY` | *(optionnel)* | clé API IBU ; si vide, elle est récupérée automatiquement sur biathlonresults.com et cachée 24 h en base |
| `MESSENGER_TRANSPORT_DSN` | `doctrine://default?queue_name=biathlon_messages` | queue dans la même base PostgreSQL (déjà la valeur par défaut du `.env`) |

## 5. Déclencher le déploiement

- **Automatique** : `git push` sur la branche suivie → webhook → déploiement.
- **Manuel** : console de l’app → bouton de redéploiement (ou onglet activité → commit précédent).

## 6. Vérifications post-déploiement

```bash
# logs applicatifs
clever logs
# healthcheck
curl https://<app>.cleverapps.io/health        # -> OK
# données
curl https://<app>.cleverapps.io/api/live | head # JSON : courses live + top classements
```

Ordre des opérations : composer install (auto) → `post-build.sh` (importmap + assets + cache + migrations + queue) → démarrage → healthcheck `GET /cc-health` → workers (`messenger:consume async`, `messenger:consume scheduler`).

Le premier sync IBU se fait au premier démarrage via `CC_WORKER_COMMAND_1` (`messenger:consume scheduler` lance `app:ibu:sync-live` chaque minute) ; pour un premier peuplement immédiat : `clever run "php bin/console app:ibu:sync-all"` ou via la console.

## Notes

- Déploiement immutable + zero-downtime : les nouvelles instances prennent le trafic après le healthcheck.
- Rotation du mot de passe de l’add-on : Clever Cloud met à jour les variables et redéploie les apps liées — aucune valeur copiée en dur côté app.
- Pour un environnement de recette, créer une seconde app depuis la même branche (ou une autre) avec son propre add-on PostgreSQL.
