"""Translate unsupported event RESN to Gramps' _PRIV; never use for webtrees tests."""

from pathlib import Path
import sys

source = Path(__file__).with_name("cft-test.ged").read_text(encoding="utf-8")
converted = []
for line in source.splitlines():
    if line in ("2 RESN privacy", "2 RESN confidential"):
        # Gramps has a boolean privacy flag, not webtrees' access levels.
        line = "2 _PRIV Y"
    converted.append(line)
output = Path(sys.argv[1])
output.parent.mkdir(parents=True, exist_ok=True)
output.write_text("\n".join(converted) + "\n", encoding="utf-8", newline="\n")
print(f"Wrote {output} (only event-level RESN converted to _PRIV Y)")
