"""Install just the module payload into an unconfigured, disposable core checkout."""

from pathlib import Path
import shutil
import sys

core = Path(sys.argv[1]).resolve()
if not (core / "app/Webtrees.php").is_file() or (core / "data/config.ini.php").exists():
    raise SystemExit("Supply an unconfigured disposable webtrees checkout")
target = core / "modules_v4/hh_contextual_family_tree"
if target.exists():
    raise SystemExit("Refusing to overwrite an installed module")
target.mkdir(parents=True)
module = Path(__file__).resolve().parent.parent
for directory in ("src", "resources"):
    shutil.copytree(module / directory, target / directory)
for filename in ("module.php", "autoload.php", "latest-version.txt"):
    shutil.copy2(module / filename, target / filename)
(core / ".cft-test-install").touch()
