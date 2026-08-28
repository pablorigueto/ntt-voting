#!/usr/bin/env sh

set -eu

if [ "${LANDO:-}" = "ON" ]; then
  default_admin_host="database"
  default_admin_password=""
else
  default_admin_host="127.0.0.1"
  default_admin_password="root"
fi

admin_host="${NTTDATA_TEST_DB_ADMIN_HOST:-$default_admin_host}"
admin_port="${NTTDATA_TEST_DB_ADMIN_PORT:-3306}"
admin_user="${NTTDATA_TEST_DB_ADMIN_USER:-root}"
admin_password="${NTTDATA_TEST_DB_ADMIN_PASSWORD-$default_admin_password}"
main_database="${NTTDATA_MAIN_DATABASE:-drupal11}"

case "$main_database" in
  ''|*[!a-zA-Z0-9_]*)
    echo "NTTDATA_MAIN_DATABASE has an invalid format." >&2
    exit 1
    ;;
esac

random_hex() {
  byte_count="$1"
  od -An -N "$byte_count" -tx1 /dev/urandom | tr -d '[:space:]'
}

suffix="$(random_hex 8)"
database_name="nttdata_test_$suffix"
database_user="ntt_t_$suffix"
database_password="$(random_hex 16)"

mysql_admin() {
  MYSQL_PWD="$admin_password" mysql \
    --protocol=TCP \
    --host="$admin_host" \
    --port="$admin_port" \
    --user="$admin_user" \
    "$@"
}

main_test_table_count() {
  mysql_admin --batch --skip-column-names --execute="
    SELECT COUNT(*)
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = '$main_database'
      AND TABLE_NAME LIKE 'test%';
  "
}

assert_main_database_is_clean() {
  phase="$1"
  if ! count="$(main_test_table_count)"; then
    echo "Unable to inspect the main database $phase the test run." >&2
    return 1
  fi
  case "$count" in
    ''|*[!0-9]*)
      echo "The main database inspection returned an invalid result." >&2
      return 1
      ;;
  esac
  if [ "$count" -ne 0 ]; then
    echo "Refusing to continue: the main database contains Simpletest tables." >&2
    return 1
  fi
}

cleanup_resources() {
  cleanup_status=0
  if ! mysql_admin --execute="
    DROP DATABASE IF EXISTS \`$database_name\`;
    DROP USER IF EXISTS '$database_user'@'%';
  "; then
    echo "Unable to remove the disposable test database resources." >&2
    cleanup_status=1
  fi

  if ! remaining="$(mysql_admin --batch --skip-column-names --execute="
    SELECT
      (SELECT COUNT(*) FROM information_schema.SCHEMATA
        WHERE SCHEMA_NAME = '$database_name')
      +
      (SELECT COUNT(*) FROM mysql.user
        WHERE User = '$database_user' AND Host = '%');
  ")"; then
    echo "Unable to verify the disposable database teardown." >&2
    cleanup_status=1
  elif [ "$remaining" != "0" ]; then
    echo "The disposable database teardown left resources behind." >&2
    cleanup_status=1
  fi

  if ! assert_main_database_is_clean "after"; then
    cleanup_status=1
  fi

  return "$cleanup_status"
}

finish() {
  test_status="$?"
  trap - EXIT HUP INT TERM
  if ! cleanup_resources; then
    test_status=1
  fi
  exit "$test_status"
}

trap finish EXIT
trap 'exit 129' HUP
trap 'exit 130' INT
trap 'exit 143' TERM

assert_main_database_is_clean "before"

mysql_admin --execute="
  CREATE DATABASE \`$database_name\`
    CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
  CREATE USER '$database_user'@'%' IDENTIFIED BY '$database_password';
  GRANT ALL PRIVILEGES ON \`$database_name\`.* TO '$database_user'@'%';
"

export SIMPLETEST_DB="mysql://$database_user:$database_password@$admin_host:$admin_port/$database_name"

php vendor/bin/phpunit --configuration=phpunit.xml "$@"
