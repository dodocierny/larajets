#!/bin/sh
# Runs once on first MariaDB init (empty volume). Creates the test database
# and grants the app user privileges on every database whose name starts with
# "${MARIADB_DATABASE}_test": the single-process one and the per-worker ones
# Laravel's parallel testing creates (<db>_test_test_1, _2, ...).
#
# The underscores in the GRANT pattern are escaped so MariaDB treats them as
# literal `_` instead of single-char wildcards.

set -eu

mariadb -uroot --password="${MARIADB_ROOT_PASSWORD}" <<EOSQL
CREATE DATABASE IF NOT EXISTS \`${MARIADB_DATABASE}_test\`;
GRANT ALL PRIVILEGES ON \`${MARIADB_DATABASE}\\_test%\`.* TO '${MARIADB_USER}'@'%';
FLUSH PRIVILEGES;
EOSQL
