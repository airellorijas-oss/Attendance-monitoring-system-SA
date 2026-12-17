"""Build the CPSC logo PNG files and favicon from the attached logo image."""
from pathlib import Path

from PIL import Image

ROOT = Path(__file__).resolve().parent.parent
SRC = ROOT / ".cloud-attachments" / "0f7358cbee1792eb8516743b3cac97f144d6f41512d307d279df4f8ec52891b4.webp"
OUT = ROOT / "assets" / "img"

img = Image.open(SRC).convert("RGBA")

# Trim the flat white margin so the emblem fills the icon.
bg = Image.new("RGBA", img.size, (255, 255, 255, 255))
flat = Image.alpha_composite(bg, img).convert("RGB")
gray = flat.convert("L")
mask = gray.point(lambda p: 255 if p < 245 else 0)
box = mask.getbbox() or (0, 0, flat.width, flat.height)

# Square crop around the trimmed emblem.
left, top, right, bottom = box
side = max(right - left, bottom - top)
cx, cy = (left + right) // 2, (top + bottom) // 2
half = side // 2
sq = (
    max(cx - half, 0),
    max(cy - half, 0),
    min(cx + half, flat.width),
    min(cy + half, flat.height),
)
crop = flat.crop(sq)
# Pad to a perfect square if the crop hit an edge.
if crop.width != crop.height:
    side = max(crop.width, crop.height)
    canvas = Image.new("RGB", (side, side), (255, 255, 255))
    canvas.paste(crop, ((side - crop.width) // 2, (side - crop.height) // 2))
    crop = canvas

OUT.mkdir(parents=True, exist_ok=True)
for size, name in ((512, "cpsc-logo.png"), (180, "cpsc-logo-180.png"), (64, "cpsc-logo-64.png"), (32, "cpsc-logo-32.png")):
    crop.resize((size, size), Image.LANCZOS).save(OUT / name, "PNG", optimize=True)
    print("wrote", name)

crop.resize((64, 64), Image.LANCZOS).save(
    OUT / "favicon.ico", sizes=[(16, 16), (32, 32), (48, 48), (64, 64)]
)
print("wrote favicon.ico")
