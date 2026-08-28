#!/usr/bin/env sh

set -eu

drush="/app/backend/vendor/bin/drush"
admin_name="${NTTDATA_ADMIN_NAME:-admin}"
admin_password="${NTTDATA_ADMIN_PASSWORD:-AdminDemo!2026}"
admin_mail="${NTTDATA_ADMIN_MAIL:-admin@example.test}"

is_installed() {
  "$drush" status --field=bootstrap --format=string 2>/dev/null \
    | grep -q 'Successful'
}

install_site() {
  "$drush" site:install --existing-config \
    --db-url=mysql://drupal11:drupal11@database/drupal11 \
    --site-name="NTT DATA Voting" \
    --account-name="$admin_name" \
    --account-pass="$admin_password" \
    --account-mail="$admin_mail" \
    --yes
}

if is_installed; then
  echo "Drupal is already installed; preserving its content."
else
  install_site
fi

"$drush" updatedb --yes
"$drush" config:import --yes
"$drush" cache:rebuild
sh /app/backend/scripts/generate-oauth-keys.sh
"$drush" nttdata-voting:oauth-setup
"$drush" nttdata-voting:ensure-integrity
"$drush" nttdata-voting:seed-demo
"$drush" nttdata-voting:diagnostics

echo "Setup completed. Drupal and Next.js are ready on their HTTPS Lando URLs."
