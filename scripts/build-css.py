#!/usr/bin/env python3
"""Build CSS tema Fresh Consultant.

Menggabungkan file source layer fc-base (tokens, layout, components, loading)
menjadi satu file produksi assets/css/fresh.min.css: satu request
render-blocking, satu baris, tanpa dependensi eksternal.

Urutan concat mengikuti urutan layer lama: tokens -> layout -> components ->
loading. responsive.css dan file pages-*.css tetap terpisah dan tidak lewat
skrip ini (sengaja tanpa layer / layer fc-pages, lihat functions.php).

Verifikasi bawaan (gagal = exit 1):
- tiap source <= 250 baris (R73);
- output seimbang kurung kurawal;
- tidak ada konten hilang: source concat vs minified dibandingkan setelah
  komentar dan seluruh whitespace dibuang (harus identik);
- jumlah selector (kurung buka) sebelum = sesudah.
"""

import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
SOURCES = ["tokens.css", "layout.css", "components.css", "loading.css"]
OUTPUT = ROOT / "assets/css/fresh.min.css"
MAX_LINES = 250


def strip_comments(css: str) -> str:
    return re.sub(r"/\*.*?\*/", "", css, flags=re.S)


def normalize(css: str) -> str:
    """Bandingkan konten: buang komentar dan seluruh whitespace."""
    return re.sub(r"\s+", "", strip_comments(css))


def minify(css: str) -> str:
    css = strip_comments(css)
    css = re.sub(r"\s+", " ", css)
    css = re.sub(r"\s*([{};:,>])\s*", r"\1", css)
    # Jarak satu spasi setelah kata kunci at-rule agar prelude tetap jelas.
    css = re.sub(
        r"@(media|supports|document|keyframes|font-face|layer|page)\b\s*",
        lambda m: "@" + m.group(1) + " ",
        css,
    )
    return css.strip()


def brace_balance(css: str) -> tuple:
    depth = 0
    minimum = 0
    for ch in css:
        if ch == "{":
            depth += 1
        elif ch == "}":
            depth -= 1
            minimum = min(minimum, depth)
    return depth, minimum


def main() -> int:
    parts = []
    for name in SOURCES:
        path = ROOT / "assets/css" / name
        if not path.is_file():
            print(f"GAGAL: {name} tidak ditemukan")
            return 1
        text = path.read_text(encoding="utf-8")
        lines = len(text.splitlines())
        if lines > MAX_LINES:
            print(f"GAGAL: {name} {lines} baris > {MAX_LINES} (R73)")
            return 1
        parts.append(text)
        print(f"source: {name} ({lines} baris)")

    concat = "\n".join(parts)
    mini = minify(concat)

    depth, minimum = brace_balance(mini)
    if depth != 0 or minimum != 0:
        print(f"GAGAL: kurung tidak seimbang (akhir={depth}, minimum={minimum})")
        return 1

    if normalize(concat) != normalize(mini):
        print("GAGAL: konten minified berbeda dari source")
        return 1

    selectors_before = concat.count("{")
    selectors_after = mini.count("{")
    if selectors_before != selectors_after:
        print(f"GAGAL: jumlah selector berubah ({selectors_before} -> {selectors_after})")
        return 1

    OUTPUT.write_text(mini + "\n", encoding="utf-8")
    print(
        f"OK: {OUTPUT.relative_to(ROOT)} | {len(mini)} chars, 1 baris, "
        f"{selectors_after} selector, kurung seimbang, konten utuh"
    )
    return 0


if __name__ == "__main__":
    sys.exit(main())
