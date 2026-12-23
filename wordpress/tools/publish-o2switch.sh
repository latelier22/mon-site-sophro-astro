#!/usr/bin/env bash
# Initial publication only, after a verified import into the dedicated database.
set -euo pipefail
ac_stage=${1:?Provide the private migration directory}
ac_target=/home/yljd7979/wordpress
test -f "$ac_stage/site/wp-config.php"
test -f "$ac_stage/o2switch.htaccess"
test -d "$ac_target"
if test -e "$ac_target/index.php" || test -e "$ac_target/wp-config.php"; then
  echo 'A WordPress installation already exists at the destination; publication stopped.' >&2
  exit 1
fi
cp -p "$ac_target/.htaccess" "$ac_stage/htaccess-before-publication" 2>/dev/null || true
printf '<?php $upgrading = %s; ?>\n' "$(date +%s)" > "$ac_target/.maintenance"
# Preserve the domain directory and cPanel files, including ACME challenges.
rsync -a --exclude=.htaccess --exclude=.maintenance "$ac_stage/site/" "$ac_target/"
cat "$ac_stage/o2switch.htaccess" >> "$ac_target/.htaccess"
cd "$ac_target"
wp rewrite flush
wp eval '\Elementor\Plugin::$instance->files_manager->clear_cache();'
wp cache flush
php -r 'unlink(".maintenance");'
echo 'WordPress publié dans /home/yljd7979/wordpress.'
