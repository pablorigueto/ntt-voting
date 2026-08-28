#!/usr/bin/env sh

set -eu

database_name="nttdata_voting_dump_verify"
archive="/app/database/nttdata-voting-demo.sql.gz"

if [ "$database_name" != "nttdata_voting_dump_verify" ]; then
  echo "Unexpected validation database name." >&2
  exit 1
fi

cleanup() {
  mysql --user=root --execute="DROP DATABASE IF EXISTS \`$database_name\`"
}
trap cleanup EXIT HUP INT TERM

cleanup
mysql --user=root --execute="CREATE DATABASE \`$database_name\` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci"
gzip -dc "$archive" | mysql --user=root "$database_name"

demo_questions="$(mysql --user=root --batch --skip-column-names "$database_name" --execute="SELECT COUNT(*) FROM nttdata_question")"
demo_options="$(mysql --user=root --batch --skip-column-names "$database_name" --execute="SELECT COUNT(*) FROM nttdata_question_option")"
demo_users="$(mysql --user=root --batch --skip-column-names "$database_name" --execute="SELECT COUNT(*) FROM users_field_data WHERE name = 'voter_demo' AND status = 1")"
unexpected_users="$(mysql --user=root --batch --skip-column-names "$database_name" --execute="SELECT COUNT(*) FROM users_field_data WHERE uid > 0 AND name NOT IN ('admin', 'voter_demo')")"
demo_images="$(mysql --user=root --batch --skip-column-names "$database_name" --execute="SELECT COUNT(DISTINCT image_id__target_id) FROM nttdata_question_option WHERE image_id__target_id IS NOT NULL AND image_id__alt <> ''")"
demo_files="$(mysql --user=root --batch --skip-column-names "$database_name" --execute="SELECT COUNT(*) FROM file_managed WHERE uri LIKE 'public://nttdata-voting-demo/%'")"
volatile_rows="$(mysql --user=root --batch --skip-column-names "$database_name" --execute="SELECT (SELECT COUNT(*) FROM nttdata_vote) + (SELECT COUNT(*) FROM nttdata_voting_api_metric) + (SELECT COUNT(*) FROM oauth2_token) + (SELECT COUNT(*) FROM oauth2_token__scopes) + (SELECT COUNT(*) FROM sessions) + (SELECT COUNT(*) FROM watchdog)")"
test_tables="$(mysql --user=root --batch --skip-column-names "$database_name" --execute="SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = '$database_name' AND TABLE_NAME LIKE 'test%'")"

test "$demo_questions" -eq 2
test "$demo_options" -eq 6
test "$demo_users" -eq 1
test "$unexpected_users" -eq 0
test "$demo_images" -eq 6
test "$demo_files" -eq 6
test "$volatile_rows" -eq 0
test "$test_tables" -eq 0

cleanup
trap - EXIT HUP INT TERM

echo "Sanitized database imported successfully and all invariants passed."
