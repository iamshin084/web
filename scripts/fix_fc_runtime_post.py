# -*- coding: utf-8 -*-
import re
from pathlib import Path

root = Path(__file__).resolve().parents[1]
path = root / "app" / "Support" / "faculty_content_runtime.php"
s = path.read_text(encoding="utf-8")
s = re.sub(r"\$_POST\['([^']+)'\]", r"$request->input('\1')", s)
# Fix closing bracket from old $_POST['key'] -> was replaced to $request->input('key'] if any
s = re.sub(r"\$request->input\('([^']+)'\]", r"$request->input('\1')", s)
path.write_text(s, encoding="utf-8")
print("done")
