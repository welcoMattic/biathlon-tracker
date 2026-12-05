# Biathlon Tracker

PWA de suivi des saisons de biathlon d'hiver (Coupe du monde IBU et principales compétitions internationales) :
suivi live des courses en cours, classements des courses et classements de la Coupe du monde.

## Stack

- **Symfony 8.2** (PHP ≥ 8.4) + **Symfony UX 3.x** (Twig Components, Live Components pour le direct avec polling, Turbo, AssetMapper/Stimulus)
- Nouveautés 8.x utilisées : commandes console invokables (`#[AsCommand]` + `__invoke` + `#[Option]`), `#[AsCronTask]` sur `app:ibu:sync-live` (Scheduler interne, plus de cron externe), `#[MapQueryParameter]` pour les filtres de saison, endpoint JSON `#[Serialize]` sur `/api/live`
- **PWA** via `spomky-labs/pwa-bundle` (manifest + service worker), installable sur mobile
- **PostgreSQL** pour les trois rôles :
  - données applicatives (Doctrine ORM)
  - queue Messenger (`doctrine://` transport) pour les fetchs live asynchrones
  - cache applicatif (pool `cache.ibu_api`, adapter PDO) pour les réponses de l'API IBU et la clé API
- Source de données : **datacenter officiel de l'IBU** (`biathlonresults.com/modules/sportapi/api/`)

## Installation

```bash
composer install
php bin/console importmap:install   # télécharge assets/vendor (gitignored)
docker compose up -d            # PostgreSQL 16
cp .env.local.example .env.local 2>/dev/null || true   # ajuster DATABASE_URL si besoin
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console messenger:setup-transports --no-interaction
```

## Synchronisation des données IBU

```bash
php bin/console app:ibu:sync-athletes     # athlètes H/F depuis les classements Coupe du monde
php bin/console app:ibu:sync-races        # calendrier des événements + courses (niveau 1 = CDM)
php bin/console app:ibu:sync-standings    # classements des coupes (total, sprint, poursuite…)
php bin/console app:ibu:sync-live         # fenêtre live : dispatch des fetchs résultats sur la queue
php bin/console app:ibu:sync-live --direct
php bin/console app:ibu:sync-all          # tout enchaîné
```

Options communes : `--season 2526` (saison IBU), `--level 1` (1 = BMW IBU World Cup).

### Planification (Symfony 8.2 Scheduler)

`app:ibu:sync-live` est annotée `#[AsCronTask('* * * * *')]` : lancez le scheduler en daemon (plus besoin de cron externe pour le live) :

```bash
php bin/console messenger:consume scheduler -vv   # en Symfony 8.2, les tâches planifiées passent par le transport Messenger 'scheduler' (plus de commande scheduler:run)
# données statiques : cron classique ou tâche planifiée supplémentaire
```

Consommation de la queue (fetchs live) :

```bash
php bin/console messenger:consume async -vv
```

### Endpoint JSON (PWA / widgets)

`GET /api/live` renvoie en JSON (attribut `#[Serialize]`) les courses en direct avec leurs résultats et le top 5 des classements généraux.

## Fonctionnement du live

La page `/live` et la page d'une course affichent un **Live Component** (`race_live_board`) qui se
re-rend toutes les 15 s (polling). À chaque re-rendu, si la course est dans la fenêtre live et que
les résultats ont plus de 45 s, ils sont re-fetchés depuis l'API IBU. En parallèle, la commande
`app:ibu:sync-live` pousse les fetchs dans la queue PostgreSQL via Messenger.

## Clé API IBU

L'API du datacenter exige un en-tête `apikey`. Par défaut, la clé publique utilisée par le frontend
de biathlonresults.com est récupérée automatiquement et mise en cache 24 h en base (pool `cache.ibu_api`).
Vous pouvez aussi la fixer vous-même : `IBU_API_KEY=...` dans `.env.local`.

## Déploiement (Clever Cloud)

Voir [docs/deploy-clever-cloud.md](docs/deploy-clever-cloud.md) : création de l’app depuis GitHub dans la console, add-on PostgreSQL lié (`POSTGRESQL_ADDON_URI` lu automatiquement), hooks `clevercloud/`, workers queue + scheduler. Déclenchement : chaque push sur la branche suivie, ou bouton redeploy dans la console.

## Lancer le serveur

```bash
symfony serve        # ou : php -S localhost:8000 -t public
```

## Structure

```
src/
  Entity/            Athlete, BiathlonEvent, Race, RaceResult, Cup, CupStanding
  Service/Ibu/       IbuClient, IbuApiKeyProvider, SeasonResolver
  Service/Importer/  AthleteImporter, RaceImporter, RaceResultImporter, CupStandingImporter
  Command/           app:ibu:sync-*
  Message(Handler)/  FetchRaceResultsMessage (queue async)
  Controller/        Home, Athlete, Race, Live, Standing
  Twig/Components/   RaceLiveBoard (live component, polling)
config/packages/     pwa.yaml, messenger.yaml, framework.yaml (cache PDO), doctrine.yaml…
public/sw.js         service worker servi par le bundle PWA
```
