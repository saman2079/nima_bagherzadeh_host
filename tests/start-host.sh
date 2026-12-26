#!/usr/bin/env bash
# Lays the project out like the real host and serves it with Apache on port 8080.
#   site/nima_app          <- app/
#   site/public_html/test  <- public/
set -euo pipefail
php_version="$1"
site="$RUNNER_TEMP/site"
mkdir -p "$site/public_html/test"
cp -r app "$site/nima_app"
cp -r public/. "$site/public_html/test/"

cat > "$site/nima_app/config.php" <<'PHP'
<?php
return [
    'db' => ['host' => '127.0.0.1', 'name' => 'nima', 'user' => 'nima', 'password' => 'nima-test-only'],
    'setup_key' => 'stand-in-host-key-123',
];
PHP

docker run -d --name host --network host -v "$site:/srv/site" "php:$php_version-apache" bash -c '
  set -e
  docker-php-ext-install pdo_mysql > /dev/null
  a2enmod rewrite expires > /dev/null
  sed -i "s/Listen 80$/Listen 8080/" /etc/apache2/ports.conf
  cat > /etc/apache2/sites-available/000-default.conf <<CONF
<VirtualHost *:8080>
    DocumentRoot /srv/site/public_html/test
    <Directory /srv/site/public_html>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
CONF
  chown -R www-data:www-data /srv/site
  exec apache2-foreground
'

for _ in $(seq 1 90); do
  curl -sf -o /dev/null http://127.0.0.1:8080/health && exit 0
  sleep 2
done
docker logs host
exit 1
