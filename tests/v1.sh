#!/usr/bin/env bash
# Tests API REST v1 — Personne 1
# Prérequis : serveur lancé (composer start) sur BASE_URL, curl et jq installés.
# La base SQLite est sauvegardée puis restaurée à la fin du script.

set -u

BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"
ROOT_DIR="$(dirname "$0")/.."
DB_FILE="$ROOT_DIR/database/app.sqlite"
BACKUP_FILE="$(mktemp /tmp/flight-api-v1-backup.XXXXXX.sqlite)"
CORPS="$(mktemp /tmp/flight-api-v1-body.XXXXXX)"
HEADERS="$(mktemp /tmp/flight-api-v1-headers.XXXXXX)"

PASS=0
FAIL=0

cp "$DB_FILE" "$BACKUP_FILE"

restore_db() {
    cp "$BACKUP_FILE" "$DB_FILE"
    rm -f "$BACKUP_FILE" "$CORPS" "$HEADERS"
}
trap restore_db EXIT

req() {
    local methode="$1"
    local chemin="$2"
    local donnees="${3:-}"
    if [ -n "$donnees" ]; then
        CODE="$(curl -s -o "$CORPS" -D "$HEADERS" -w '%{http_code}' -X "$methode" \
            -H 'Content-Type: application/json' -d "$donnees" "$BASE_URL$chemin")"
    else
        CODE="$(curl -s -o "$CORPS" -D "$HEADERS" -w '%{http_code}' -X "$methode" "$BASE_URL$chemin")"
    fi
}

ok() {
    PASS=$((PASS + 1))
    printf 'PASS  %s\n' "$1"
}

ko() {
    FAIL=$((FAIL + 1))
    printf 'FAIL  %s\n' "$1"
    printf '      code=%s corps=%s\n' "$CODE" "$(cat "$CORPS")"
}

assert_code() {
    if [ "$CODE" = "$1" ]; then
        ok "$2 (HTTP $CODE)"
    else
        ko "$2 — code attendu $1, reçu $CODE"
    fi
}

assert_jq() {
    if jq -e "$1" "$CORPS" > /dev/null 2>&1; then
        ok "$2"
    else
        ko "$2 — filtre jq: $1"
    fi
}

if ! curl -s -o /dev/null "$BASE_URL/"; then
    printf 'Serveur injoignable sur %s. Lancez : composer start\n' "$BASE_URL" >&2
    exit 1
fi

# Prix attendus depuis la copie sauvegardée (produits du seed)
PRIX1="$(sqlite3 "$BACKUP_FILE" 'SELECT price FROM products WHERE id = 1;' 2>/dev/null || echo '')"
PRIX2="$(sqlite3 "$BACKUP_FILE" 'SELECT price FROM products WHERE id = 2;' 2>/dev/null || echo '')"
TOTAL_ATTENDU=''
if [ -n "$PRIX1" ] && [ -n "$PRIX2" ]; then
    TOTAL_ATTENDU=$((2 * PRIX1 + PRIX2))
fi

req GET /api/v1/commandes
assert_code 200 'GET liste des commandes'
assert_jq 'type == "array" and length >= 1' 'Liste = tableau non vide'
EXISTING_ID="$(jq -r '.[0].id // empty' "$CORPS")"

req GET "/api/v1/commandes/$EXISTING_ID"
assert_code 200 'GET commande existante'
assert_jq ".id == $EXISTING_ID and (.lines | type == \"array\")" 'Commande avec lignes'

req GET /api/v1/commandes/999999999
assert_code 404 'GET commande inexistante'
assert_jq 'has("error")' 'Erreur 404 en JSON'

req POST /api/v1/commandes '{}'
assert_code 400 'POST corps vide rejeté'
assert_jq 'has("errors") and (.errors | has("customer_id")) and (.errors | has("lines"))' 'Erreurs champ par champ'

req POST /api/v1/commandes '{"customer_id":999999999,"user_id":1,"lines":[{"product_id":1,"quantity":1}]}'
assert_code 400 'POST client inexistant rejeté'
assert_jq '.errors | has("customer_id")' 'Erreur sur customer_id'

req POST /api/v1/commandes '{"customer_id":1,"user_id":1,"delivery_phone":"0340000001","delivery_address":"Antananarivo","lines":[{"product_id":1,"quantity":2},{"product_id":2,"quantity":1}]}'
assert_code 201 'POST commande valide créée'
assert_jq '.status == "en_attente"' 'Statut initial en_attente'
if [ -n "$TOTAL_ATTENDU" ]; then
    assert_jq ".total == $TOTAL_ATTENDU" "Total recalculé serveur ($TOTAL_ATTENDU)"
else
    assert_jq '.total > 0' 'Total positif'
fi
ID_A="$(jq -r '.id // empty' "$CORPS")"
if grep -qi '^location:.*/api/v1/commandes/'"$ID_A" "$HEADERS"; then
    ok 'En-tête Location après création'
else
    ko 'En-tête Location après création'
fi

req GET "/api/v1/commandes/$ID_A"
assert_code 200 'GET commande créée'
assert_jq '(.lines | length) == 2' 'Deux lignes enregistrées'

req PUT "/api/v1/commandes/$ID_A" '{"delivery_address":"Nouvelle adresse de test","status":"payee"}'
assert_code 200 'PUT modification valide'
assert_jq '.delivery_address == "Nouvelle adresse de test" and .status == "payee"' 'Champs mis à jour'

req PUT "/api/v1/commandes/$ID_A" '{"status":"bidon"}'
assert_code 400 'PUT statut invalide rejeté'
assert_jq '.errors | has("status")' 'Erreur sur status'

req PUT "/api/v1/commandes/$ID_A" '{"total":1}'
assert_code 400 'PUT sans champ modifiable rejeté'

req PUT /api/v1/commandes/999999999 '{"status":"payee"}'
assert_code 404 'PUT commande inexistante'

req DELETE "/api/v1/commandes/$ID_A"
assert_code 400 'DELETE commande payée non annulable'

req POST /api/v1/commandes '{"customer_id":1,"user_id":1,"lines":[{"product_id":1,"quantity":1}]}'
assert_code 201 'POST commande B créée'
ID_B="$(jq -r '.id // empty' "$CORPS")"

req DELETE "/api/v1/commandes/$ID_B"
assert_code 204 'DELETE commande en attente (annulation métier)'
if [ ! -s "$CORPS" ]; then
    ok 'Corps vide sur 204'
else
    ko 'Corps vide sur 204'
fi

req DELETE "/api/v1/commandes/$ID_B"
assert_code 204 'DELETE idempotent sur commande déjà annulée'

req GET "/api/v1/commandes/$ID_B"
assert_code 200 'GET commande annulée conserve la ressource'
assert_jq '.status == "annulee"' 'Statut annulee après DELETE'

req DELETE /api/v1/commandes/999999999
assert_code 404 'DELETE commande inexistante'

req GET /api/v1/introuvable
assert_code 404 'Route API inconnue'
assert_jq 'has("error")' '404 route inconnue en JSON'

req PATCH "/api/v1/commandes/$EXISTING_ID" '{}'
assert_code 405 'Méthode non autorisée sur ressource existante'
assert_jq 'has("error")' 'Erreur 405 en JSON'

req GET /page-web-inexistante-test
assert_code 404 'Page web inconnue inchangée (non-JSON toléré)'

printf '\nRésultat : %d PASS, %d FAIL\n' "$PASS" "$FAIL"
[ "$FAIL" -eq 0 ]
