"""Builds jobs.json for the Page Builder v2 default imagery (commercial product-photo style)."""
import json, sys
PHOTO = ("commercial studio product photography, e-commerce advertising campaign key visual, vivid saturated colours, "
         "crisp softbox lighting, soft realistic shadows, glossy clean look, high detail, sharp focus, generic unbranded products with "
         "completely blank plain surfaces, no labels, no packaging print, no text, no letters, no numbers, no logos, no people")
BG = {
 "teal": "seamless vivid teal (#06807F) studio backdrop with a subtle lighter teal gradient glow",
 "deep": "seamless deep dark teal (#0D3D45 to #11535F) gradient studio backdrop with a soft glow behind the products",
 "yellow": "seamless vivid warm yellow (#F8B200) studio backdrop with a subtle lighter yellow gradient glow",
 "coral": "seamless vivid coral orange (#F36302) studio backdrop with a subtle lighter orange gradient glow",
 "mint": "seamless pale mint teal (#D5EFEC) studio backdrop",
 "cream": "seamless pale warm cream yellow (#FFF1CC) studio backdrop",
 "grey": "plain solid light gray background (#F3F4F8)",
}
WIDE = "very wide banner composition, all products grouped tightly in the right half of the image, the entire left half is completely empty smooth plain backdrop with nothing in it"
HALF = "banner composition, all products grouped in the right half of the image, the left half is completely empty smooth plain backdrop with nothing in it"
TOP = "composition with all products grouped in the bottom half of the image, the entire top half is completely empty smooth plain backdrop with nothing in it"
CENTER = "single centred subject fully visible with generous empty margin on all sides, nothing touching the edges"
J = []
def add(name, w, h, subject, bg, comp, seeds=(101, 202)):
    J.append({"name": name, "w": w, "h": h, "seeds": list(seeds), "prompt": f"{subject}, {BG[bg]}, {comp}, {PHOTO}"})
E = "a modern laptop with a dark switched-off screen, black over-ear wireless headphones, a smartwatch with a dark blank screen, a smartphone lying face down and a white game controller, arranged on yellow and teal cylinder podiums"
F = "a tan leather handbag, a pair of white sneakers, sunglasses, a folded denim jacket and a silk scarf, arranged on coral and cream cylinder podiums and arches"
H = "a teal stand mixer, a stainless steel kettle, a stack of ceramic bowls, a wooden cutting board, a cooking pot and a small green plant, arranged on white and yellow cylinder podiums"
add("hero-1-desktop", 1920, 640, E, "deep", WIDE)
add("hero-2-desktop", 1920, 640, F, "coral", WIDE)
add("hero-3-desktop", 1920, 640, H, "yellow", WIDE)
add("hero-1-mobile", 1088, 1088, E, "deep", TOP)
add("hero-2-mobile", 1088, 1088, F, "coral", TOP)
add("hero-3-mobile", 1088, 1088, H, "yellow", TOP)
add("side-banner", 800, 640, "three elegant glass perfume bottles with gold caps and no labels, a lipstick and a small makeup brush, on a round white podium with soft flower petals", "yellow", HALF)
add("trio-1", 960, 544, "three modern smartphones standing upright showing their plain coloured backs in teal, black and silver, with white wireless earbuds", "teal", HALF)
add("trio-2", 960, 544, "a paper grocery bag full of fresh vegetables, fruits, a baguette and a glass milk bottle, with oranges and tomatoes beside it", "yellow", HALF)
add("trio-3", 960, 544, "a pair of running shoes, a teal dumbbell, a football, a rolled yoga mat and a plain water bottle", "coral", HALF)
add("mosaic-1", 1280, 960, "a modern teal velvet armchair, a brass floor lamp, a round side table with a ceramic vase and a potted plant, on a soft rug", "deep", HALF)
add("mosaic-2", 960, 480, "colourful wooden toys: a toy train, stacking rings, building blocks without letters and a teddy bear", "yellow", HALF)
add("mosaic-3", 960, 480, "an elegant wristwatch with a blank plain dial, a leather wallet, sunglasses and a leather belt", "coral", HALF)
add("quad-1", 800, 800, "a cardboard parcel box with plain tape sitting on a small toy delivery scooter, with two smaller parcels beside it", "teal", CENTER)
add("quad-2", 800, 800, "a plain brown leather wallet, a neat stack of plain blank gold coins and a small cardboard parcel box", "yellow", CENTER)
add("quad-3", 800, 800, "an open cardboard parcel box with a neatly folded sweater inside and a roll of packing tape beside it, one large curved white paper arrow looping around the box", "coral", CENTER)
add("quad-4", 800, 800, "a plain blue and green world globe on a stand with no writing, surrounded by small cardboard parcel boxes and a white toy airplane", "deep", CENTER)
CL = [("black over-ear wireless headphones", "yellow"), ("a pair of white and teal sneakers", "teal"), ("an elegant glass perfume bottle with a gold cap and no label", "coral"),
      ("a modern kitchen blender with fruits beside it", "mint"), ("a smartwatch with a dark blank screen and a silicone strap", "deep"), ("a modern backpack", "cream")]
for i, (s, b) in enumerate(CL, 1):
    add(f"cluster-{i}", 768, 768, s + ", floating slightly tilted hero product shot", b, CENTER)
CAT = {
 "electronics": ["a modern smartphone standing upright showing its plain back", "a slim silver laptop half open seen from behind", "white over-ear wireless headphones", "a compact mirrorless camera with a lens, plain body"],
 "fashion": ["a pair of white leather sneakers", "a tan leather handbag", "a neatly folded stack of plain cotton shirts in teal, white and yellow", "classic sunglasses with dark lenses"],
 "home": ["a modern fabric armchair with wooden legs", "a ceramic table lamp with a linen shade", "a stainless steel cookware set of pots and a pan", "a stack of decorative cushions and a folded knit throw blanket"],
 "beauty": ["a glass perfume bottle with a gold cap and no label", "an open lipstick with two closed lipsticks", "a set of plain white skincare pump bottles and jars with no labels", "a modern hair dryer"],
}
for slug, items in CAT.items():
    for i, s in enumerate(items, 1):
        add(f"cat-{slug}-{i}", 768, 768, s + ", premium e-commerce catalogue image", "grey", CENTER)
add("spotlight", 720, 1088, "a pile of colourful shopping bags without print and wrapped gift boxes with ribbons, with a pair of sneakers and headphones on top, confetti", "teal", TOP)
CAR = [("a white game console controller and a gaming headset", "deep"), ("a baby stroller toy size with a soft plush rabbit and baby bottle", "cream"), ("a pet food bowl, a rope toy and a small pet bed", "mint"),
       ("a stack of plain notebooks, coloured pencils in a cup and a desk lamp", "yellow"), ("a pair of dumbbells, a jump rope and a plain shaker bottle", "coral"), ("an espresso coffee machine with a white cup", "teal"),
       ("a watering can, a potted plant and small garden tools", "mint"), ("a suitcase with a neck pillow and a sun hat", "yellow")]
for i, (s, b) in enumerate(CAR, 1):
    add(f"carousel-{i}", 768, 768, s, b, CENTER)
add("app-phone", 912, 1120, "one single modern bezel-less smartphone floating, tilted at a slight angle, front view, its screen is completely blank plain pure white with nothing displayed, soft shadow below, two small floating yellow and coral spheres as decoration", "teal", CENTER, seeds=(101, 202, 303))
json.dump({"jobs": J}, open(sys.argv[1] if len(sys.argv) > 1 else "jobs.json", "w"), indent=1)
print(len(J), "assets", sum(len(j["seeds"]) for j in J), "images")
