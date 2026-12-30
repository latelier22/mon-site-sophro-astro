"""Compare the main content from the Astro build and the staging WordPress."""
import concurrent.futures
import json
import os
import re
import urllib.request
from html.parser import HTMLParser
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
BASE = os.environ.get("AC_SITE_URL", "https://alexandracoirier-sophrologue.latelier22.fr").rstrip("/")


class MainContent(HTMLParser):
    def __init__(self):
        super().__init__()
        self.inside = False
        self.skip = 0
        self.text = []

    def handle_starttag(self, tag, attrs):
        if tag == "main":
            self.inside = True
        if tag in ("script", "style"):
            self.skip += 1

    def handle_endtag(self, tag):
        if tag == "main":
            self.inside = False
        if tag in ("script", "style"):
            self.skip -= 1

    def handle_data(self, data):
        if self.inside and not self.skip:
            self.text.append(data)

    def normalized(self, source):
        self.feed(source)
        return re.sub(r"\s+", " ", " ".join(self.text)).strip()


def check(slug):
    path = ROOT / "dist" / ("index.html" if slug == "accueil" else f"{slug}/index.html")
    url = BASE + ("/" if slug == "accueil" else f"/{slug}/")
    with urllib.request.urlopen(url, timeout=60) as response:
        deployed = response.read().decode()
        assert response.status == 200, (slug, response.status)
        assert "noindex" in response.headers.get("X-Robots-Tag", ""), slug
    assert not re.search(r"@@(?:text|image|alt|link)_\d+@@", deployed), slug
    original_text = MainContent().normalized(path.read_text())
    deployed_text = MainContent().normalized(deployed)
    assert original_text == deployed_text, f"Contenu différent : {slug}"
    return f"OK {slug} : HTTP 200, contenu conservé, noindex"


if __name__ == "__main__":
    data = json.loads((ROOT / "wordpress/plugin/catalogue/site.json").read_text())
    with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
        for result in pool.map(check, data["pages"]):
            print(result)
