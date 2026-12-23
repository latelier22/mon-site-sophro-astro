#!/usr/bin/env bash
# À lancer depuis le dépôt, avec une compilation de test activée en argument.
set -euo pipefail
umask 077
root=$(cd "$(dirname "$0")/.." && pwd)
build=$(cd "${1:?Indiquer le répertoire du site compilé pour le test}" && pwd)
grep -q 'stats.alexandracoirier-sophrologue.fr/collect.php' "$build/index.html" || {
    echo 'Recompiler le site avec PUBLIC_SITE_STATS=true' >&2
    exit 1
}
tmp=$(mktemp -d)
cleanup() {
    if [[ -n ${php_pid:-} ]]; then kill "$php_pid" 2>/dev/null || true; fi
    if [[ -n ${site_pid:-} ]]; then kill "$site_pid" 2>/dev/null || true; fi
    rm -rf "$tmp"
}
trap cleanup EXIT
cd "$tmp"
mkdir stats site
cp -R "$root/public" "$root"/{app.php,setup.php,dashboard.html,pages.json} stats/
cp -R "$build/." site/
find site/ -name index.html -type f -exec sed -i 's|https://stats.alexandracoirier-sophrologue.fr/collect.php|http://127.0.0.1:19802/collect.php|g' {} +
php stats/setup.php > pass.txt
STATS_LOCAL=1 php -S 127.0.0.1:19802 -t stats/public >php.log 2>&1 &
php_pid=$!
python3 -m http.server 19801 --bind 127.0.0.1 --directory site >site.log 2>&1 &
site_pid=$!
sleep 0.5
kill -0 "$site_pid" "$php_pid"
STATS_TEST_DIR="$PWD" node "$root/tests/browser.cjs"
