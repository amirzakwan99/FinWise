#!/bin/sh
set -eu
psql -v ON_ERROR_STOP=1 --username postgres --dbname finwise <<'SQL'
\getenv password DB_PASSWORD
CREATE ROLE finwise LOGIN PASSWORD :'password';
GRANT USAGE, CREATE ON SCHEMA public TO finwise;
SQL
