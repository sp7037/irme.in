#!/usr/bin/env python3
"""
One-off pipeline: raster images under /images/ -> WebP with size caps and optional -small variant.
Backs up originals to images/_raster_backup/
"""
from __future__ import annotations

import json
import os
import shutil
from collections import defaultdict
from pathlib import Path

from PIL import Image

ROOT = Path(__file__).resolve().parents[1] / "images"
BACKUP = ROOT / "_raster_backup"
MANIFEST_PATH = Path(__file__).resolve().parent / "images_webp_manifest.json"

RASTER_EXT = {".png", ".jpg", ".jpeg", ".jfif", ".webp"}
SKIP_DIRS = {"_raster_backup"}


def classify(rel: str) -> tuple[str, int]:
    """Return (kind, max_width) kind in logo|hero|content."""
    p = rel.replace("\\", "/").lower()
    if p.startswith("hero/") or "/hero/" in p:
        return "hero", 1200
    if "/logos/" in p or p.startswith("logos/"):
        return "logo", 200
    if "patnar-logo" in p:
        return "logo", 200
    base = os.path.basename(p)
    logo_roots = {
        "logo.png",
        "logo-2.png",
        "irme_logo.png",
        "irme_new_logo.png",
        "tarbiyat-logo.png",
        "who-logo.png",
        "favicon.png",
    }
    if base in logo_roots:
        return "logo", 200
    return "content", 800


def pick_best_source(paths: list[Path]) -> Path:
    """Prefer PNG, then larger pixel area."""
    best = None
    best_score = (-1, -1)

    order = {".png": 3, ".webp": 2, ".jpg": 1, ".jpeg": 1, ".jfif": 0}

    for p in paths:
        ext = p.suffix.lower()
        try:
            im = Image.open(p)
            im.load()
            w, h = im.size
        except Exception:
            continue
        score = (order.get(ext, 0), w * h)
        if score > best_score:
            best_score = score
            best = p
    assert best is not None
    return best


def normalize_mode(im: Image.Image) -> Image.Image:
    if im.mode in ("RGBA", "LA"):
        return im
    if im.mode == "P":
        if "transparency" in im.info:
            return im.convert("RGBA")
        return im.convert("RGB")
    if im.mode == "RGB":
        return im
    return im.convert("RGB")


def resize_max_width(im: Image.Image, max_w: int) -> Image.Image:
    im = normalize_mode(im)
    w, h = im.size
    if w <= max_w:
        return im
    ratio = max_w / w
    nh = max(1, int(round(h * ratio)))
    return im.resize((max_w, nh), Image.Resampling.LANCZOS)


def save_webp_limited(im: Image.Image, out: Path, max_bytes: int) -> None:
    out.parent.mkdir(parents=True, exist_ok=True)
    if im.mode != "RGBA":
        im = im.convert("RGB")
    quality = 90
    while quality >= 35:
        im.save(out, "WEBP", quality=quality, method=6)
        if out.stat().st_size <= max_bytes:
            return
        quality -= 5
    # last resort: shrink slightly
    w, h = im.size
    while out.stat().st_size > max_bytes and w > 32 and h > 32:
        w = max(32, int(w * 0.92))
        h = max(32, int(h * 0.92))
        im2 = im.resize((w, h), Image.Resampling.LANCZOS)
        im2.save(out, "WEBP", quality=75, method=6)


def main() -> None:
    BACKUP.mkdir(parents=True, exist_ok=True)

    groups: dict[tuple[str, str], list[Path]] = defaultdict(list)
    for dirpath, _, filenames in os.walk(ROOT):
        dp = Path(dirpath)
        rel_dir = dp.relative_to(ROOT).as_posix()
        if any(part in SKIP_DIRS for part in dp.parts):
            continue
        for fn in filenames:
            p = dp / fn
            ext = p.suffix.lower()
            if ext not in RASTER_EXT or ext == ".webp":
                continue
            stem = p.stem
            key = (rel_dir, stem)
            groups[key].append(p)

    # Also single webp to recompress if huge
    manifest: dict[str, dict] = {}

    for (rel_dir, stem), paths in sorted(groups.items()):
        out_rel = f"{rel_dir}/{stem}.webp" if rel_dir != "." else f"{stem}.webp"
        out_path = ROOT / out_rel

        src = pick_best_source(paths)
        rel_from_root = src.relative_to(ROOT).as_posix()
        kind, max_w = classify(rel_from_root)

        # Backup all sources in group
        for p in paths:
            bdest = BACKUP / p.relative_to(ROOT)
            bdest.parent.mkdir(parents=True, exist_ok=True)
            if not bdest.exists():
                shutil.copy2(p, bdest)

        im = Image.open(src)
        im.load()
        if im.mode == "P" and "transparency" in im.info:
            im = im.convert("RGBA")
        elif im.mode == "P":
            im = im.convert("RGB")

        main_im = resize_max_width(im, max_w)
        max_bytes = 30 * 1024 if kind == "logo" else 100 * 1024
        save_webp_limited(main_im, out_path, max_bytes)

        w_px, h_px = Image.open(out_path).size
        entry = {
            "width": w_px,
            "height": h_px,
            "kind": kind,
            "srcset": False,
            "small_width": None,
            "small_height": None,
        }

        # Responsive: hero + content (not logos), when main width > 420
        if kind in ("hero", "content") and w_px > 420:
            small_w = min(400, w_px)
            small_im = resize_max_width(im, small_w)
            small_path = out_path.parent / f"{stem}-small.webp"
            save_webp_limited(small_im, small_path, 100 * 1024)
            sw, sh = Image.open(small_path).size
            entry["srcset"] = True
            entry["small_width"] = sw
            entry["small_height"] = sh

        manifest[out_rel.replace("\\", "/")] = entry

        # Remove original rasters (keep backup)
        for p in paths:
            try:
                p.unlink()
            except OSError:
                pass

    # Existing standalone .webp (e.g. CMS_ED.webp) — recompress if over limit
    for dirpath, _, filenames in os.walk(ROOT):
        dp = Path(dirpath)
        if "_raster_backup" in dp.parts:
            continue
        for fn in filenames:
            if not fn.lower().endswith(".webp"):
                continue
            p = dp / fn
            rel = p.relative_to(ROOT).as_posix()
            if rel in manifest:
                continue
            if p.stat().st_size <= 100 * 1024:
                im = Image.open(p)
                w_px, h_px = im.size
                manifest[rel] = {
                    "width": w_px,
                    "height": h_px,
                    "kind": "content",
                    "srcset": False,
                    "small_width": None,
                    "small_height": None,
                }
                continue
            shutil.copy2(p, BACKUP / rel)
            im = Image.open(p)
            im.load()
            main_im = resize_max_width(im, 800)
            save_webp_limited(main_im, p, 100 * 1024)
            im2 = Image.open(p)
            w_px, h_px = im2.size
            manifest[rel] = {
                "width": w_px,
                "height": h_px,
                "kind": "content",
                "srcset": w_px > 420,
                "small_width": None,
                "small_height": None,
            }

    MANIFEST_PATH.write_text(json.dumps(manifest, indent=2), encoding="utf-8")
    print("Wrote", MANIFEST_PATH, "entries:", len(manifest))


if __name__ == "__main__":
    main()
