#!/bin/bash
set -euo pipefail
cd "$(dirname "$0")"
export PATH="/opt/homebrew/bin:/usr/local/bin:$PATH"

target=debian@vps.multimedia-services.fr
preview_port=18423
ssh_options=(-o ConnectTimeout=10 -o ServerAliveInterval=30)
stage=$(mktemp -d)
trap 'rm -rf "$stage"' EXIT

pnpm run build
python3 - "$stage" <<'PY'
import re
import shutil
import sys
from pathlib import Path

preview = Path(sys.argv[1]) / "site"
shutil.copytree("dist", preview, ignore=shutil.ignore_patterns(".*", "*.php", "*.pem", "*.key"))
for page in preview.rglob("*.html"):
    html = page.read_text()
    html = html.replace("</head>", '<meta name="robots" content="noindex,nofollow"></head>')
    if page == preview / "contact/index.html":
        html, count = re.subn(r'(<form\b[^>]*id="formulaire"[^>]*>)', r'\1<p>Aperçu privé · Envoi désactivé</p><fieldset disabled class="space-y-5">', html)
        assert count == 1
        html = html.replace("</form>", "</fieldset></form>", 1)
    page.write_text(html)
assert (preview / "index.html").is_file()
assert not any(item.is_symlink() for item in preview.rglob("*"))
print(len(list(preview.rglob("index.html"))), "pages préparées")
PY

if [[ ${1:-} == --check ]]; then
  exit 0
fi

release=$(ssh "${ssh_options[@]}" "$target" 'set -e
command -v python3 >/dev/null
command -v rsync >/dev/null
umask 077
mkdir -p "$HOME/sophro-dev"
mktemp -d "$HOME/sophro-dev/version.XXXXXXXX"')
[[ "$release" =~ ^/home/debian/sophro-dev/version\.[a-zA-Z0-9]+$ ]] || exit 1
rsync -rtz "$stage/site/" "$target:$release/"
ssh "${ssh_options[@]}" "$target" "set -e
cd '$release'
test -s index.html
test -s accompagnement/index.html
test -s tarifs/index.html
test ! -e contact.php
ln -s '$release' '$release.next'
mv -Tf '$release.next' /home/debian/sophro-dev/current"
echo "Version transférée dans $release"
echo "Aperçu privé sur http://127.0.0.1:$preview_port/ — garder cette fenêtre ouverte."
ssh -tt "${ssh_options[@]}" -o ExitOnForwardFailure=yes \
  -L "127.0.0.1:$preview_port:127.0.0.1:$preview_port" "$target" \
  "cd '$release' && exec python3 -m http.server $preview_port --bind 127.0.0.1"
