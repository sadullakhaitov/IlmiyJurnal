#!/bin/sh
# Apache'ni platforma bergan portda ishga tushiradi va sayt o'rnatilmagan bo'lsa, avtomatik o'rnatadi.
set -e
PORT="${PORT:-8080}"
sed -ri "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

cd /var/www/html
if [ ! -f config/config.php ] && [ -n "$ADMIN_EMAIL" ] && [ -n "$ADMIN_PASSWORD" ]; then
  su -s /bin/sh www-data -c "php tools/auto_install.php" || echo "Avtomatik o'rnatish bajarilmadi — saytni ochib, veb-o'rnatuvchidan foydalaning."
fi

exec "$@"
