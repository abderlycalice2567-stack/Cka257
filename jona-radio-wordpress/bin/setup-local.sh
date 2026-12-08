#!/usr/bin/env bash
# First-time local setup after `docker compose up -d`.
# Installs WordPress in French, activates the Jona plugin and theme, sets permalinks.
set -euo pipefail
cd "$(dirname "$0")/.."
wp() { docker compose run --rm cli wp "$@"; }

wp core is-installed 2>/dev/null || wp core install \
  --url="http://localhost:8080" --title="Jona Radio" \
  --admin_user="${ADMIN_USER:-admin}" --admin_email="${ADMIN_EMAIL:-admin@example.test}" \
  --admin_password="${ADMIN_PASSWORD:?set ADMIN_PASSWORD}" --skip-email
wp language core install fr_FR --activate || echo "Language pack not installed (offline?)"
wp option update timezone_string "America/Port-au-Prince"
wp rewrite structure '/%postname%/'
wp plugin activate jona-radio-core
wp theme activate jona-radio
wp jona repair
echo "Ready: http://localhost:8080 (admin: http://localhost:8080/wp-admin)"
