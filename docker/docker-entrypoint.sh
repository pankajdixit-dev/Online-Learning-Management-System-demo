#!/usr/bin/env bash
set -e

PORT_TO_USE="${PORT:-80}"

sed -i -E "s/^Listen [0-9]+/Listen ${PORT_TO_USE}/g" /etc/apache2/ports.conf
sed -i -E "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT_TO_USE}>/g" /etc/apache2/sites-available/000-default.conf

exec "$@"
