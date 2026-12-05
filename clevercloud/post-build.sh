#!/bin/bash
# Hook CC_POST_BUILD_HOOK : exécuté pendant le build Clever Cloud, après le composer install.
set -e

php bin/console cache:warmup --env=prod
php bin/console asset-mapper:compile
