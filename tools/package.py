"""Reproducible release ZIP. Usage: python3 tools/package.py vX.Y.Z"""
from hashlib import sha256
from pathlib import Path
from zipfile import ZipFile, ZipInfo
import re
import sys

def require(test, reason):
    if not test:
        raise SystemExit(reason)

root = Path("chattycat")
tag = sys.argv[1] if len(sys.argv) == 2 else ""
require(re.fullmatch(r"v(?:0|[1-9]\d*)\.(?:0|[1-9]\d*)\.(?:0|[1-9]\d*)", tag), "Expected vX.Y.Z")
version = tag[1:]
names = """LICENSE protected-replies.php approved-links.php ai-led.php clock.php concierge.php context.php menu-images.php onboarding.php performance.php visitor.php
discovery.php passages.php management.php trials.php actions.php intent.php limit-alerts.php admin.css admin.js answers.php chat.php chattycat.php client-report.php client-pdf.php conversation.js core.php
dashboard.php digest.php documents.php evidence.php forms.php grounding.php verification.php direct.php elementor-button.php events.php event-dates.php event-answers.php event-listings.php event-admin.php inbox.php insights.php trace.php dialogue.php library.php visibility.php knowledge-admin.php knowledge.php
quality.php pilot.php corrections.php replay.php studio.js search.php coverage.php guidance.php workbench.php workbench.js launcher.css launcher.js launcher.php manual.php planning.php preferences.php readme.txt receipts.php
reports.php review.php security.php settings.php sheets.php site.php skin.php summary.php summary.js templates.js updater.php widget.php""".split()
require({p.name for p in root.iterdir()} == set(names), "Review changed runtime file list before publishing")
files = {}
for name in sorted(names):
    p = root / name
    require(p.is_file() and not p.is_symlink(), f"Invalid entry {p}")
    data = p.read_bytes().replace(b"\r\n", b"\n")
    require(data and b"\0" not in data, f"Invalid runtime file {p}")
    files[p.as_posix()] = data
main = files["chattycat/chattycat.php"].decode()
readme = files["chattycat/readme.txt"].decode()
require(f"* Version: {version}\n" in main and f"define('CCAT_PLUGIN_VERSION','{version}');" in main, "Version mismatch")
require(f"Stable tag: {version}\n" in readme and f"= {version} =" in readme, "Readme mismatch")
require(f"## ChattyCat by Calico Design {version}\n" in Path("RELEASE.md").read_text(encoding="utf8"), "Release notes mismatch")
require("Update URI: https://github.com/CalicoDesignCo/chattycat\n" in main and "ChattyCat_GitHub_Updater::register(__FILE__)" in main, "Updater missing")
require(files["chattycat/LICENSE"] == Path("LICENSE").read_bytes().replace(b"\r\n", b"\n"), "License mismatch")
with ZipFile("chattycat.zip", "x") as output:
    for path, data in files.items():
        entry = ZipInfo(path)
        entry.create_system = 3
        entry.external_attr = 0o100644 << 16
        output.writestr(entry, data)
with ZipFile("chattycat.zip") as archive:
    require(archive.namelist() == list(files), "Archive manifest mismatch")
    for path, data in files.items():
        require(archive.read(path) == data, f"Archive mismatch at {path}")
print(tag, len(files), "entries", sha256(Path("chattycat.zip").read_bytes()).hexdigest())
