# Biathlon Tracker

PWA de suivi des saisons de biathlon d'hiver (Coupe du monde IBU et principales compétitions internationales) :
suivi live des courses en cours, classements des courses et classements de la Coupe du monde.

## Stack

- **Symfony 7.3** + **Symfony UX** (Twig Components, Live Components pour le direct avec polling, Turbo, AssetMapper/Stimulus)
- **PWA** via `spomky-labs/pwa-bundle` (manifest + service worker), installable sur mobile
- **PostgreSQL** pour les trois rôles :
  - données applicatives (Doctrine ORM)
  - queue Messenger (`doctrine://` transport) pour les fetchs live asynchrones
  - cache applicatif (pool `cache.ibu_api`, adapter PDO) pour les réponses de l'API IBU et la clé API
- Source de données : **datacenter officiel de l'IBU** (`biathlonresults.com/modules/sportapi/api/`)

## Installation

```bash
composer install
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

### Cron recommandé (saison en cours)

```cron
# fetch live toutes les minutes pendant les week-ends de compétition
* * * * * php /path/bin/console app:ibu:sync-live >> /var/log/biathlon-live.log 2>&1
# données statiques toutes les heures
0 * * * * php /path/bin/console app:ibu:sync-standings >> /var/log/biathlon.log 2>&1
```

Consommation de la queue (fetchs live) :

```bash
php bin/console messenger:consume async -vv
```

## Fonctionnement du live

La page `/live` et la page d'une course affichent un **Live Component** (`race_live_board`) qui se
re-rend toutes les 15 s (polling). À chaque re-rendu, si la course est dans la fenêtre live et que
les résultats ont plus de 45 s, ils sont re-fetchés depuis l'API IBU. En parallèle, la commande
`app:ibu:sync-live` pousse les fetchs dans la queue PostgreSQL via Messenger.

## Clé API IBU

L'API du datacenter exige un en-tête `apikey`. Par défaut, la clé publique utilisée par le frontend
de biathlonresults.com est récupérée automatiquement et mise en cache 24 h en base (pool `cache.ibu_api`).
Vous pouvez aussi la fixer vous-même : `IBU_API_KEY=...` dans `.env.local`.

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
