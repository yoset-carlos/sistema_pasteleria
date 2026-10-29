"""Move literal connection settings to a private, ignored local PHP file.

Run once in the existing installation. It prints no values and refuses to
overwrite an existing private file. Production can supply the same names as
environment variables instead of copying the local file.
"""

from pathlib import Path
import os
import re

ROOT = Path(__file__).resolve().parents[1]
CONFIG = ROOT / "app" / "config" / "config.php"
PRIVATE = ROOT / "app" / "config" / "secrets.local.php"
NAMES = (
    "DB_HOST", "DB_USER", "DB_PASS", "DB_NAME", "SUNAT_API_URL",
    "SUNAT_API_KEY", "SUNAT_API_SECRET", "SUNAT_API_TOKEN",
    "FACTILIZA_API_URL", "FACTILIZA_API_TOKEN",
)
PATTERN = re.compile(
    r"^define\('(?P<name>" + "|".join(NAMES) +
    r")',\s*(?P<value>'(?:\\.|[^'\\])*')\);.*$"
)

if PRIVATE.exists():
    raise SystemExit("Private configuration already exists; no files changed.")

lines = CONFIG.read_text(encoding="utf-8").splitlines(keepends=True)
values = {}
new_lines = []
inserted = False
for line in lines:
    match = PATTERN.match(line.rstrip("\r\n"))
    if not match:
        new_lines.append(line)
        continue
    values[match.group("name")] = match.group("value")
    if not inserted:
        new_lines.append(
            "$localSecrets = is_file(__DIR__ . '/secrets.local.php')\n"
            "    ? require __DIR__ . '/secrets.local.php' : [];\n"
            "foreach ([" + ", ".join("'" + name + "'" for name in NAMES) + "] as $name) {\n"
            "    $fromEnvironment = getenv($name);\n"
            "    define($name, $fromEnvironment !== false ? $fromEnvironment : ($localSecrets[$name] ?? ''));\n"
            "}\n"
        )
        inserted = True

if set(values) != set(NAMES):
    raise SystemExit("Expected settings were not found; no files changed.")

private_source = "<?php\nreturn [\n" + "".join(
    "    '" + name + "' => " + values[name] + ",\n" for name in NAMES
) + "];\n"
fd = os.open(PRIVATE, os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600)
try:
    with os.fdopen(fd, "w", encoding="utf-8") as stream:
        stream.write(private_source)
    temp = CONFIG.with_suffix(".php.tmp")
    temp.write_text("".join(new_lines), encoding="utf-8")
    os.replace(temp, CONFIG)
except BaseException:
    PRIVATE.unlink(missing_ok=True)
    raise
print("Local settings moved to ignored private configuration.")
