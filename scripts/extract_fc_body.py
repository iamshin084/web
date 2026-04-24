# -*- coding: utf-8 -*-
import re
from pathlib import Path

root = Path(__file__).resolve().parents[1]
path = root / "public" / "legacy" / "faculty-content.php"
lines = path.read_text(encoding="utf-8", errors="replace").splitlines(keepends=True)
# Line 1081-2315 in file (1-based) -> indices 1080-2314
chunk = "".join(lines[1080:2315])
sidebar_pat = re.compile(
    r"<\?php\s*\$active_nav\s*=\s*'content';\s*\$show_create_folder\s*=\s*true;\s*include\s+__DIR__\s*\.\s*['\"]/includes/faculty-sidebar\.php['\"];\s*\?>",
    re.S,
)
chunk2 = sidebar_pat.sub(
    '@include("partials.faculty-sidebar", ["activeNav" => "content", "showCreateFolder" => true])',
    chunk,
)
out = root / "storage" / "app" / "fc_inner_raw.blade.php"
out.parent.mkdir(parents=True, exist_ok=True)
out.write_text(chunk2, encoding="utf-8")
print("written", out, "bytes", len(chunk2.encode("utf-8")))
