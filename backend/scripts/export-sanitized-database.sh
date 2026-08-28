#!/usr/bin/env sh

set -eu

readonly source_database="${MYSQL_DATABASE:-drupal11}"
readonly staging_database="nttdata_voting_sanitized_export"
readonly output="/app/database/nttdata-voting-demo.sql.gz"

case "$source_database" in
  ''|*[!A-Za-z0-9_]*|nttdata_voting_sanitized_export)
    echo "Invalid source database name." >&2
    exit 1
    ;;
esac

if [ "$staging_database" != "nttdata_voting_sanitized_export" ]; then
  echo "Unexpected staging database name." >&2
  exit 1
fi

case "$output" in
  /app/database/*) ;;
  *)
    echo "Refusing to export outside /app/database." >&2
    exit 1
    ;;
esac

readonly archive_tmp="$(mktemp /app/database/.nttdata-voting-demo.XXXXXX.sql.gz)"

drop_staging_database() {
  mysql --user=root --execute="DROP DATABASE IF EXISTS \`$staging_database\`"
}

cleanup() {
  rm -f "$archive_tmp"
  drop_staging_database
}
trap cleanup EXIT HUP INT TERM

drop_staging_database
mysql --user=root --execute="CREATE DATABASE \`$staging_database\` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci"

set -- --user=root --single-transaction --no-tablespaces --skip-comments
for table in $(mysql --user=root --batch --skip-column-names --execute="SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = '$source_database' AND TABLE_NAME LIKE 'test%'"); do
  set -- "$@" "--ignore-table=$source_database.$table"
done

mysqldump "$@" "$source_database" | mysql --user=root "$staging_database"

mysql --user=root "$staging_database" <<'SQL'
SET FOREIGN_KEY_CHECKS = 0;

DELETE FROM oauth2_token__scopes;
DELETE FROM oauth2_token;
DELETE FROM nttdata_vote;
DELETE FROM nttdata_voting_api_metric;
DELETE FROM sessions;
DELETE FROM watchdog;
DELETE FROM flood;
DELETE FROM queue;
DELETE FROM semaphore;
DELETE FROM key_value_expire;
DELETE FROM key_value
WHERE collection = 'state' AND name = 'nttdata_voting_api.metrics';

DELETE option_table
FROM nttdata_question_option option_table
INNER JOIN nttdata_question question_table
  ON question_table.id = option_table.question_id
WHERE question_table.code NOT IN ('plataforma-cms', 'prioridade-arquitetura');

DELETE FROM nttdata_question
WHERE code NOT IN ('plataforma-cms', 'prioridade-arquitetura');

DELETE FROM file_usage
WHERE fid NOT IN (
  SELECT image_id__target_id
  FROM nttdata_question_option
  WHERE image_id__target_id IS NOT NULL
);

DELETE FROM file_managed
WHERE fid NOT IN (
  SELECT image_id__target_id
  FROM nttdata_question_option
  WHERE image_id__target_id IS NOT NULL
);

DELETE FROM user__roles
WHERE entity_id NOT IN (
  SELECT uid FROM users_field_data
  WHERE uid IN (0, 1) OR name = 'voter_demo'
);

DELETE FROM user__user_picture
WHERE entity_id NOT IN (
  SELECT uid FROM users_field_data
  WHERE uid IN (0, 1) OR name = 'voter_demo'
);

DELETE FROM users_data
WHERE uid NOT IN (
  SELECT uid FROM users_field_data
  WHERE uid IN (0, 1) OR name = 'voter_demo'
);

DELETE FROM users
WHERE uid NOT IN (
  SELECT uid FROM users_field_data
  WHERE uid IN (0, 1) OR name = 'voter_demo'
);

DELETE FROM users_field_data
WHERE uid NOT IN (0, 1) AND name <> 'voter_demo';

SET FOREIGN_KEY_CHECKS = 1;
SQL

for table in $(mysql --user=root --batch --skip-column-names --execute="SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = '$staging_database' AND (TABLE_NAME LIKE 'cache_%' OR TABLE_NAME IN ('cachetags', 'config_export', 'config_import', 'config_snapshot'))"); do
  mysql --user=root "$staging_database" --execute="TRUNCATE TABLE \`$table\`"
done

mysqldump \
  --user=root \
  --single-transaction \
  --no-tablespaces \
  --skip-comments \
  --order-by-primary \
  "$staging_database" | gzip -9n > "$archive_tmp"

gzip -t "$archive_tmp"
mv "$archive_tmp" "$output"
chmod 644 "$output"

drop_staging_database
trap - EXIT HUP INT TERM

echo "Sanitized database exported atomically from an isolated clone."
