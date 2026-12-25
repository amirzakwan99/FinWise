#!/bin/sh
set -eu
umask 077
set -C
sed -e "s|^APP_KEY=$|APP_KEY=base64:$(openssl rand -base64 32)|" \
    -e "s/^DB_PASSWORD=$/DB_PASSWORD=$(openssl rand -hex 32)/" \
    -e "s/^POSTGRES_PASSWORD=$/POSTGRES_PASSWORD=$(openssl rand -hex 32)/" .env.example > .env
