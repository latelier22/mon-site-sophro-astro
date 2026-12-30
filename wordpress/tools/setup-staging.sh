#!/usr/bin/env bash
set -euo pipefail
cd /var/www/alexandracoirier-sophrologue
test ! -e wp-config.php
cp wp-content/plugins/sqlite-database-integration/db.copy wp-content/db.php
wp config create --dbname=alexandra_staging --dbuser=unused --dbpass=unused --skip-check
wp config set DB_DIR /var/lib/alexandra-wordpress
wp config set DB_FILE staging.sqlite
wp config set WP_ENVIRONMENT_TYPE staging
wp config set DISALLOW_FILE_EDIT true --raw
wp config set WP_MEMORY_LIMIT 128M
wp config set FS_METHOD direct
wp config set WP_HOME https://alexandracoirier-sophrologue.latelier22.fr
wp config set WP_SITEURL https://alexandracoirier-sophrologue.latelier22.fr
sudo -n install -d -o debian -g www-data -m 2770 /var/lib/alexandra-wordpress
umask 077
mkdir -p /home/debian/.config/alexandra-wordpress
wp eval-file tools/admin-access.php
umask 022
wp plugin install elementor --activate
wp plugin activate alexandra-blocks
wp theme activate alexandra
wp eval-file tools/import.php
sudo -n chown -R debian:www-data wp-content /var/lib/alexandra-wordpress
sudo -n chmod -R g+rwX wp-content /var/lib/alexandra-wordpress
sudo -n chmod 640 wp-config.php
echo 'Installation terminée. Accès enregistré dans ~/.config/alexandra-wordpress/access.txt'
