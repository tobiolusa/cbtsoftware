#!/bin/sh
# Container start: listen on Railway's $PORT, set up the database on first run, start Apache.
set -e

PORT="${PORT:-8080}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

php /var/www/html/docker/init-db.php || echo "[init-db] continuing without database setup"

exec apache2-foreground
