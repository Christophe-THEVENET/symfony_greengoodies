#!/usr/bin/env bash
#
# Met en ligne la branche main sur le VPS, depuis ce PC : make deploie
#
# Une étape qui échoue arrête tout :
#   1. version : origin/main, ce qui est sur GitHub et non la copie locale ;
#   2. serveur : joignable, aucun fichier du site modifié sur place, aucun secret manquant ;
#   3. tests : verts sur GitHub pour cette version exacte (make deploie SECOURS=1 : sur ce PC, si GitHub ne peut plus) ;
#   4. préparation, site en marche : images reconstruites avec les derniers correctifs de PHP, de MySQL et de nginx ;
#   5. mise à jour : sauvegarde de la base, page d'attente, code, dépendances, styles, migrations, conteneurs ;
#   6. contrôle : le site répond, et garde ses en-têtes de sécurité.
#
# Retour en arrière : annuler le commit fautif (git revert), puis make deploie. Une migration ne fait qu'ajouter : le code
# d'avant marche avec la base d'après. Une sauvegarde datée par mise en ligne : ~/greengoodies-sauvegardes, sur le serveur.
#
# Tout part de ce PC : GitHub n'a aucun accès au serveur.

set -euo pipefail

# Lu en entier avant de commencer (accolades, jusqu'à « exit ») : changer de branche en cours de route ne le coupe pas
{

cd "$(dirname "${BASH_SOURCE[0]}")/.."
SERVEUR="${GREENGOODIES_SSH:-greengoodies}"
DOSSIER="${GREENGOODIES_DOSSIER:-/var/www/greengoodies}"
SITE="${GREENGOODIES_URL:-https://greengoodies.eu}"

etape() { printf '\n▶ %s\n' "$*"; }
note() { printf '    %s\n' "$*"; }
echec() { printf '\n✖ %s\n' "$*" >&2; exit 1; }
# Commande sur le serveur, dans le dossier du site : échoue au lieu d'attendre une réponse
distant() { ssh -o BatchMode=yes -o ConnectTimeout=15 "$SERVEUR" "cd $DOSSIER && $*"; }

etape "1/6 Version (origin/main)"
git fetch --quiet origin main
CIBLE="$(git rev-parse origin/main)"
note "$(git log -1 --format='%h %s (%ar)' "$CIBLE")"

etape "2/6 Serveur"
ACTUELLE="$(distant git rev-parse HEAD)" || echec "Serveur ou dossier du site inaccessible (ssh $SERVEUR, $DOSSIER)."
note "en ligne : $(git log -1 --format='%h %s' "$ACTUELLE" 2> /dev/null || echo "$ACTUELLE")"
git merge-base --is-ancestor "$ACTUELLE" "$CIBLE" 2> /dev/null || echec "La version du serveur n'est pas dans l'historique de main : elle serait perdue."
MODIFIES="$(distant git status --porcelain)"
[ -z "$MODIFIES" ] || echec "Fichiers du site modifiés sur le serveur, hors mise en ligne. Comprendre pourquoi avant de continuer :
$MODIFIES"
# Une valeur « à remplacer » de .env.example doit avoir la sienne sur le serveur. Seuls les noms voyagent, jamais les valeurs
ATTENDUS="$(git show "$CIBLE:.env.example" | sed -nE 's/^([A-Z_]+)=.*remplacer.*/\1/p' | sort -u)"
PRESENTS="$(distant "cat .env.local .env.mysql.local | sed -nE 's/^([A-Z_]+)=.+/\1/p' | sort -u")"
MANQUANTS="$(comm -23 <(printf '%s\n' "$ATTENDUS") <(printf '%s\n' "$PRESENTS") | paste -sd' ')"
[ -z "$MANQUANTS" ] || echec "Secrets absents de .env.local ou .env.mysql.local, sur le serveur : $MANQUANTS"
note "aucun fichier modifié sur place, secrets présents"

if [ "${SECOURS:-0}" = 1 ]; then
    etape "3/6 Tests sur ce PC (mode secours, quelques minutes)"
    git diff --quiet "$CIBLE" -- || echec "La copie locale n'est pas la version à mettre en ligne (${CIBLE:0:7}) : voir git status."
    make prepare lint test > /dev/null || echec "Tests en échec : rien n'est mis en ligne. Détail : make lint test"
else
    etape "3/6 Tests GitHub de cette version"
    # Déjà verts sur dev depuis moins d'un jour, ils suffisent. Au-delà, la liste des failles connues a pu changer
    RUN="$(gh run list --workflow ci.yml --commit "$CIBLE" --status success --limit 1 --json databaseId,createdAt \
        --jq '.[] | select((.createdAt | fromdateiso8601) > now - 86400) | .databaseId')"
    for _ in {1..12}; do
        [ -z "$RUN" ] || break
        sleep 5
        RUN="$(gh run list --workflow ci.yml --commit "$CIBLE" --branch main --limit 1 --json databaseId --jq '.[0].databaseId // empty')"
    done
    [ -n "$RUN" ] || echec "GitHub n'a lancé aucun test pour cette version. S'il ne peut plus : make deploie SECOURS=1"
    note "$(gh run view "$RUN" --json url --jq .url)"
    # Une erreur passagère de GitHub fait seulement attendre un tour de plus
    for _ in {1..120}; do
        [ "$(gh run view "$RUN" --json status --jq .status 2> /dev/null)" != completed ] || break
        sleep 10
    done
    CONCLUSION="$(gh run view "$RUN" --json conclusion --jq .conclusion)"
    [ "$CONCLUSION" = success ] || echec "Tests GitHub non verts (${CONCLUSION:-toujours en cours}) : rien n'est mis en ligne."
fi
note "verts"

etape "4/6 Préparation (le site reste en marche)"
# Images construites avec les fichiers Docker de la nouvelle version, sans toucher encore au dossier du site.
# « < /dev/null » : ce bloc arrive par l'entrée standard, une commande qui la lirait avalerait la suite.
ssh -o BatchMode=yes "$SERVEUR" bash -s -- "$DOSSIER" "$CIBLE" << 'DISTANT' || echec "Préparation interrompue : le site n'a pas changé."
set -euo pipefail
cd "$1"
git fetch --quiet origin main
PREPARATION="$(mktemp -d)"
git archive "$2" docker | tar -x -C "$PREPARATION"
for etage in prod outils; do
    docker build --pull --quiet --target "$etage" --tag "greengoodies-php:$etage" "$PREPARATION/docker/php" < /dev/null > /dev/null
done
docker pull --quiet mysql:8.4 < /dev/null > /dev/null
docker pull --quiet nginx:stable < /dev/null > /dev/null
# Des réglages de nginx fautifs mettraient le site à terre : refusés ici
docker run --rm --entrypoint nginx --volume "$PREPARATION/docker/nginx/nginx.conf:/etc/nginx/nginx.conf:ro" \
    --volume "$PREPARATION/docker/nginx/default.conf:/etc/nginx/conf.d/default.conf:ro" nginx:stable -t -q < /dev/null
DISTANT
note "images à jour, réglages de nginx valides"

etape "5/6 Mise à jour (page d'attente)"
ssh -o BatchMode=yes "$SERVEUR" bash -s -- "$DOSSIER" "$CIBLE" << 'DISTANT' || echec "Mise à jour interrompue. Version d'avant : ${ACTUELLE:0:7}. Sauvegarde : la plus récente de ~/greengoodies-sauvegardes, sur le serveur."
set -euo pipefail
cd "$1"
# Vide si la mise en ligne d'avant s'est arrêtée en route : il n'y a alors aucun état sain à rouvrir
AVANT="$([ -f public/.maintenance ] || git rev-parse HEAD)"
compose() { docker compose --progress quiet -f compose.prod.yaml "$@" < /dev/null; }
outils() { compose run --rm --no-deps -T outils "$@"; }
site() { compose run --rm --no-deps -T php "$@"; }

rouvre() { mv -f public/.maintenance /tmp/greengoodies-maintenance; }
fin() {
    [ "$?" != 0 ] || return 0
    echo "    Échec pendant : $EN_COURS." >&2
    if [ "$(git rev-parse HEAD)" = "$AVANT" ]; then
        compose start php
        # Le temps que PHP réponde
        sleep 3
        rouvre
        echo "    Rien n'avait encore changé : le site est rouvert tel quel." >&2
    else
        echo "    Le site affiche la page d'attente. La mise en ligne suivante le rouvrira." >&2
    fi
}
trap fin EXIT

EN_COURS="l'arrêt de PHP"
touch public/.maintenance
# Arrêté, PHP ne mélange pas l'ancien code en mémoire et le nouveau sur le disque
compose stop php

EN_COURS="la sauvegarde de la base"
# Une copie datée par mise en ligne, jamais écrasée, vérifiée avant d'être rangée. Le mot de passe est lu dans le
# conteneur : il ne passe ni par la liste des processus, ni par le disque
SAUVEGARDES="$HOME/greengoodies-sauvegardes"
(umask 077 && mkdir -p "$SAUVEGARDES" && compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysqldump -uroot \
    --single-transaction --routines --triggers --no-tablespaces "$MYSQL_DATABASE"' | gzip > "$SAUVEGARDES/en-cours")
gzip -dc "$SAUVEGARDES/en-cours" | tail -n 1 | grep -q '^-- Dump completed'
mv -n "$SAUVEGARDES/en-cours" "$SAUVEGARDES/base-$(date +%Y-%m-%d-%H%M%S).sql.gz"
# Un an, comme l'annonce la page Confidentialité
find "$SAUVEGARDES" -name 'base-*.sql.gz' -mtime +365 -delete

EN_COURS="le changement de code"
git merge --ff-only --quiet "$2"
# Valeurs par défaut du dépôt ; « docker compose » tapé à la main vise la production, pas l'environnement du PC
{ cat .env.example; echo 'COMPOSE_FILE=compose.prod.yaml'; } > .env
mkdir -p var

EN_COURS="l'installation des dépendances"
outils composer install --no-dev --classmap-authoritative --no-interaction --no-progress --quiet
EN_COURS="la construction des styles et des scripts"
outils sh -c 'mkdir -p public/assets && find public/assets -mindepth 1 -delete && php bin/console sass:build --quiet && php bin/console asset-map:compile --quiet'
EN_COURS="la construction du cache"
# Le cache de l'ancienne version part avant toute commande Symfony : elle le chargerait, et ses classes ont pu disparaître
site sh -c 'mkdir -p var/cache && find var/cache -mindepth 1 -delete && php bin/console cache:warmup --quiet'
EN_COURS="la mise à jour de la base"
compose up -d --wait db
site php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration --quiet
EN_COURS="le démarrage du site"
# Docker ne voit pas qu'un fichier de réglage a changé dans un conteneur en marche
RECREER=()
git diff --quiet "$AVANT" HEAD -- docker/nginx 2> /dev/null || RECREER=(--force-recreate)
compose up -d --wait --remove-orphans "${RECREER[@]}"
rouvre

# Disque du VPS partagé : images remplacées, et cache de construction au-delà de 2 Go
docker image prune --force < /dev/null > /dev/null || true
docker builder prune --all --force --max-used-space 2GB < /dev/null > /dev/null || true
DISTANT
note "serveur à jour : ${CIBLE:0:7}"

etape "6/6 Contrôle"
for _ in {1..10}; do
    SANTE="$(curl -fsS --max-time 20 "$SITE/_sante" 2> /dev/null || true)"
    [ "$SANTE" != OK ] || break
    sleep 3
done
[ "$SANTE" = OK ] || echec "Le site ne répond pas ($SITE/_sante). Version d'avant : ${ACTUELLE:0:7}."
for page in / /connexion /panier; do
    CODE="$(curl -s -o /dev/null --max-time 20 -w '%{http_code}' "$SITE$page" || true)"
    [ "$CODE" = 200 ] || echec "$SITE$page répond $CODE."
done
# Plus de 1 000 paramètres : PHP émet un avertissement. Affiché, il partait avant les en-têtes, et la page les perdait
# tous (docker/php/php.ini)
ENTETES="$(curl -s -g -D - -o /dev/null --max-time 20 "$SITE/?$(printf 'a[]=&%.0s' {1..1100})")"
for entete in content-security-policy strict-transport-security; do
    grep -qi "^$entete:" <<< "$ENTETES" || echec "Le site est en ligne, mais l'en-tête $entete manque quand PHP émet un avertissement."
done
note "le site répond, en-têtes de sécurité présents"
LIBRE="$(distant "df --output=avail -BG / | tail -n 1 | tr -dc '0-9'")"
note "disque du VPS : $LIBRE Go libres"
[ "$LIBRE" -ge 3 ] || note "⚠️  moins de 3 Go : voir « docker system df » sur le serveur"

printf '\n✔ En ligne : %s\n' "$(git log -1 --format='%h %s' "$CIBLE")"
exit
}
