#!/usr/bin/env sh

set -eu

script_directory="$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)"
drush="$script_directory/../vendor/bin/drush"
keys_directory="${OAUTH_KEYS_DIRECTORY:-/var/www/nttdata-voting-secrets/oauth}"
private_key="$keys_directory/private.key"
public_key="$keys_directory/public.key"

if [ -s "$private_key" ] && [ -s "$public_key" ]; then
  echo "OAuth keys already exist outside the repository; no files changed."
  exit 0
fi

if [ -e "$private_key" ] || [ -e "$public_key" ]; then
  echo "OAuth key pair is incomplete; refusing to overwrite it." >&2
  exit 1
fi

mkdir -p "$keys_directory"
"$drush" simple-oauth:generate-keys "$keys_directory"

if [ ! -s "$private_key" ] || [ ! -s "$public_key" ]; then
  echo "OAuth key generation did not create both expected files." >&2
  exit 1
fi

chmod 600 "$private_key" "$public_key"
echo "OAuth keys created outside the repository at $keys_directory."
