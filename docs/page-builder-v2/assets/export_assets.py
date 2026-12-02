"""Exports the picked ComfyUI renders to WebP defaults + manifest + contact sheet. Run from docs/page-builder-v2/assets."""
import json, os, subprocess, shutil
from PIL import Image, ImageOps
OUT = "/var/www/marketplace/backend/resources/page-builder/defaults"
SRC = "source"
os.makedirs(OUT, exist_ok=True); os.makedirs(SRC, exist_ok=True)
picks = json.load(open("picks.json"))["picks"]
# key: (variant, w, h, crop gravity, mirrored?, alt_en, alt_ar)
A = {}
def add(key, w, h, alt_en, alt_ar, variant=None, mirror=False, grav="center"): A[key if not variant else f"{key}-{variant}"] = dict(key=key, variant=variant, w=w, h=h, mirror=mirror, grav=grav, alt_en=alt_en, alt_ar=alt_ar)
H = [("Electronics sale: laptop, headphones and gadgets", "تخفيضات الإلكترونيات: لابتوب وسماعات وأجهزة"), ("New season fashion: handbag, sneakers and accessories", "أزياء الموسم الجديد: حقيبة وحذاء رياضي وإكسسوارات"), ("Home and kitchen essentials", "أساسيات المنزل والمطبخ")]
for i, (e, a) in enumerate(H, 1):
    add(f"hero-{i}", 1920, 640, e, a, "desktop", True); add(f"hero-{i}", 1080, 1080, e, a, "mobile", True)
add("side-banner", 800, 640, "Perfumes and beauty offers", "عروض العطور والجمال", mirror=True)
for i, (e, a) in enumerate([("Latest mobiles and accessories", "أحدث الجوالات والإكسسوارات"), ("Fresh grocery delivered", "بقالة طازجة تصلك"), ("Sports and fitness gear", "مستلزمات الرياضة واللياقة")], 1): add(f"trio-{i}", 960, 540, e, a, mirror=True)
add("mosaic-1", 1280, 960, "Furniture and home decor", "الأثاث وديكور المنزل", mirror=True)
add("mosaic-2", 960, 480, "Toys and kids", "الألعاب ومستلزمات الأطفال", mirror=True)
add("mosaic-3", 960, 480, "Watches and accessories", "الساعات والإكسسوارات", mirror=True)
for i, (e, a) in enumerate([("Free delivery", "توصيل مجاني"), ("Cash on delivery", "الدفع عند الاستلام"), ("Easy returns", "إرجاع سهل"), ("Global store", "المتجر العالمي")], 1): add(f"quad-{i}", 800, 800, e, a)
for i, (e, a) in enumerate([("Headphones", "سماعات"), ("Sneakers", "أحذية رياضية"), ("Perfume", "عطر"), ("Blender", "خلاط"), ("Smartwatch", "ساعة ذكية"), ("Backpack", "حقيبة ظهر")], 1): add(f"cluster-{i}", 600, 600, e, a)
CAT = {"electronics": [("Smartphone", "هاتف ذكي"), ("Laptop", "لابتوب"), ("Headphones", "سماعات"), ("Bluetooth speaker", "مكبر صوت بلوتوث")],
       "fashion": [("Sneakers", "أحذية رياضية"), ("Handbag", "حقيبة يد"), ("Shirts", "قمصان"), ("Sunglasses", "نظارات شمسية")],
       "home": [("Armchair", "كرسي بذراعين"), ("Table lamp", "مصباح طاولة"), ("Cookware set", "طقم أواني طهي"), ("Cushions", "وسائد")],
       "beauty": [("Perfume", "عطر"), ("Lipstick", "أحمر شفاه"), ("Skincare", "العناية بالبشرة"), ("Hair dryer", "مجفف شعر")]}
for s, items in CAT.items():
    for i, (e, a) in enumerate(items, 1): add(f"cat-{s}-{i}", 600, 600, e, a)
add("spotlight", 720, 1080, "New arrivals: shopping bags and gifts", "وصل حديثاً: حقائب تسوق وهدايا", mirror=True, grav="south")
for i, (e, a) in enumerate([("Gaming", "الألعاب الإلكترونية"), ("Baby", "مستلزمات الرضع"), ("Pet supplies", "مستلزمات الحيوانات الأليفة"), ("Stationery", "القرطاسية"), ("Fitness", "اللياقة"), ("Coffee", "القهوة"), ("Garden", "الحديقة"), ("Travel", "السفر")], 1): add(f"carousel-{i}", 480, 480, e, a)
add("app-phone", 900, 1100, "Phone with the shopping app", "هاتف يعرض تطبيق التسوق")
files = []; sheet = []
def fit(im, w, h, grav):
    c = {"center": (0.5, 0.5), "south": (0.5, 1.0)}[grav]
    return ImageOps.fit(im.convert("RGB"), (w, h), Image.LANCZOS, centering=c)
for name, a in A.items():
    src = picks[name]
    im = Image.open(src)
    if os.path.abspath(src) != os.path.abspath(f"{SRC}/{name}.png"): shutil.copy(src, f"{SRC}/{name}.png")
    out = fit(im, a["w"], a["h"], a["grav"])
    variants = [("en", out), ("ar", ImageOps.mirror(out))] if a["mirror"] else [(None, out)]
    for loc, img in variants:
        fn = name + (f"-{loc}" if loc else "") + ".webp"
        img.save(f"{OUT}/{fn}", "WEBP", quality=82, method=6)
        files.append({"key": a["key"], "variant": a["variant"], "locale": loc, "path": fn, "width": a["w"], "height": a["h"], "alt_en": a["alt_en"], "alt_ar": a["alt_ar"], "bytes": os.path.getsize(f"{OUT}/{fn}")})
    sheet.append(f"{OUT}/{name}{'-en' if a['mirror'] else ''}.webp")
json.dump({"generator": "local ComfyUI, Z-Image Turbo (docs/page-builder-v2/assets)", "format": "webp q82 sRGB", "notes": "locale null = no text side, use for both locales. -ar files are horizontal mirrors (text side on the right). Desktop banners keep the start half empty; mobile heroes and spotlight keep the top half empty.", "files": files}, open(f"{OUT}/manifest.json", "w"), indent=1, ensure_ascii=False)
subprocess.run(["montage", *sheet, "-tile", "10x", "-geometry", "240x240+6+6", "-background", "#F3F4F8", "contact-sheet.png"], check=True)
print(len(files), "files", round(sum(f["bytes"] for f in files) / 1e6, 2), "MB")
