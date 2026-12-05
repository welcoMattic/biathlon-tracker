#!/bin/bash -l
# No-op conservé pour compatibilité : si CC_PRE_RUN_HOOK pointe encore ici, le déploiement ne casse pas.
# Tout se fait désormais dans post-build.sh (recette série blog.welcomattic.com).
# À supprimer côté console Clever Cloud : retirer la variable CC_PRE_RUN_HOOK.
exit 0
