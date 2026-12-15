#!/usr/bin/env bash
set -eu

ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"

php "$ROOT_DIR/tests/v2_api_test.php" vendeur
php "$ROOT_DIR/tests/v2_api_test.php" anonyme
php "$ROOT_DIR/tests/v2_api_test.php" utilisateur
