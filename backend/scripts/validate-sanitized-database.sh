#!/usr/bin/env sh

set -eu

archive="/app/database/nttdata-voting-demo.sql.gz"

require_schema() {
  table="$1"
  if zgrep -Fq "CREATE TABLE \`$table\`" "$archive"; then
    return
  fi

  echo "Missing table schema in dump: $table" >&2
  exit 1
}

reject_data() {
  table="$1"
  if ! zgrep -Fq "INSERT INTO \`$table\`" "$archive"; then
    return
  fi

  echo "Sensitive or volatile table contains data: $table" >&2
  exit 1
}

gzip -t "$archive"

for table in config users_field_data nttdata_question nttdata_question_option nttdata_vote nttdata_voting_api_metric; do
  require_schema "$table"
done

for table in nttdata_vote nttdata_voting_api_metric oauth2_token oauth2_token__scopes sessions watchdog; do
  reject_data "$table"
done

if zgrep -Eq 'CREATE TABLE `test[0-9]+' "$archive"; then
  echo "Simpletest tables must not be present in the delivery dump." >&2
  exit 1
fi

zgrep -Fq 'plataforma-cms' "$archive"
zgrep -Fq 'prioridade-arquitetura' "$archive"
zgrep -Fq 'voter_demo' "$archive"

if zgrep -Fq 'api-smoke' "$archive"; then
  echo "Non-demonstration question data found in dump." >&2
  exit 1
fi

for image in drupal-11 symfony nextjs seguranca performance manutenibilidade; do
  zgrep -Fq "public://nttdata-voting-demo/$image.png" "$archive"
done

echo "Sanitized database structure and content checks passed."
