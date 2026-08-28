#!/usr/bin/env sh

set -eu

while [ "$#" -gt 0 ]; do
  case "$1" in
    --token-file=*)
      POSTMAN_ACCESS_TOKEN_FILE="${1#*=}"
      export POSTMAN_ACCESS_TOKEN_FILE
      ;;
    --token-file)
      shift
      POSTMAN_ACCESS_TOKEN_FILE="${1:-}"
      export POSTMAN_ACCESS_TOKEN_FILE
      ;;
    *)
      echo "Unsupported option: $1" >&2
      exit 2
      ;;
  esac
  shift
done

if [ -z "${POSTMAN_ACCESS_TOKEN:-}" ] \
  && [ -n "${POSTMAN_ACCESS_TOKEN_FILE:-}" ] \
  && [ -s "$POSTMAN_ACCESS_TOKEN_FILE" ]; then
  POSTMAN_ACCESS_TOKEN="$(tr -d '\r\n' < "$POSTMAN_ACCESS_TOKEN_FILE")"
  export POSTMAN_ACCESS_TOKEN
fi

if [ -z "${POSTMAN_ACCESS_TOKEN:-}" ]; then
  echo "POSTMAN_ACCESS_TOKEN is required for the protected collection." >&2
  echo "Obtain it with Authorization Code + PKCE as documented in postman/README.md." >&2
  exit 2
fi

exec npx --yes postman-cli@1.49.0 collection run \
  /app/postman/NTT-DATA-Voting.postman_collection.json \
  --environment /app/postman/NTT-DATA-Voting.local.postman_environment.json \
  --env-var "access_token=$POSTMAN_ACCESS_TOKEN" \
  --bail
