import json
BASE="soft matte clay 3D illustration, rounded friendly toy-like shapes, gentle soft studio lighting, subtle soft contact shadow, limited color palette of teal (#06807F) and deep teal (#11535F) with warm yellow (#F8B200) accents and small coral orange (#F36302) details, white and pale grey neutrals, high quality 3D render, minimalist, clean, no text, no letters"
BG="plain solid very light grey background (#F7F8FA)"
SINGLE=f"{BASE}, {BG}, centered single object scene, generous empty margin around the subject"
SCENE=f"{BASE}, {BG}, small cohesive scene of a few objects, generous empty margin"
HERO_L=f"{BASE}, {BG}, wide banner composition, all objects grouped in the right two thirds of the image, the left third is completely empty plain background"
MOB=f"{BASE}, {BG}, square composition, all objects in the bottom half of the image, the top half is completely empty plain background"
S=[101,202,303]
empty={
"no-orders":"an empty open cardboard parcel box with flaps open, nothing inside",
"no-products":"an empty wooden-free rounded teal display shelf with nothing on it, a single blank yellow price tag hanging from the shelf edge",
"no-results":"a big round magnifying glass hovering over an empty shallow rounded tray",
"no-notifications":"a cute sleeping notification bell with closed eyes, small floating Z-shaped puffy clouds replaced by little soft spheres, resting on a small cushion",
"finance-empty":"an open empty teal leather wallet with a single gold coin next to it",
"no-deliveries":"a parked cute delivery scooter with a cardboard box on its rear rack, side view",
"no-bookings":"a small rounded teal travel suitcase with a blank yellow plane ticket shaped card tucked in front, plain card without any writing",
"no-campaigns":"a teal megaphone with small yellow sparkle stars around its mouth",
"no-customers":"two abstract rounded person tokens like board game pawns, one teal and one yellow, faceless, standing side by side",
"error-generic":"an unplugged power cable and plug lying apart from a rounded socket, small gap between them, faceless",
"no-access":"a rounded teal shield with a golden padlock on its front",
"upload":"a puffy white cloud with a bold teal upward arrow coming out of it",
"success":"a round teal badge with a white check mark, colorful confetti pieces floating around it",
}
signin={
"admin":"an abstract control tower made of stacked rounded blocks and toggle switches and dials, small floating rounded tiles, no screens",
"vendor":"a small market shop stall with a teal striped awning, cardboard parcels stacked in front",
"marketer":"a teal megaphone with a floating coral heart and yellow sparkle stars and small share-like connected dots",
"delivery":"a cute delivery scooter riding on a winding road route with teal map location pins along it",
"carrier":"a fleet of three small rounded delivery vans in a row next to a clipboard with checkbox ticks and no writing",
"travel":"a teal travel suitcase, a small white airplane flying above, a palm tree, a few soft clouds",
"pos":"a rounded handheld card payment terminal and a teal shopping bag next to it, blank screen",
"portal":"a small storefront with a teal and white striped awning and a big yellow rising arrow going up beside it",
}
SIGN=f"{BASE}, {BG}, tall portrait composition, objects stacked vertically in the center, generous empty margin"
heroes={
"campaign-sale":"wrapped gift boxes with ribbons and blank hanging price tags, scattered",
"new-arrivals":"fresh new product boxes with green leaves and small sprouts around them",
"ramadan-eid":"elegant crescent moon, glowing traditional arabic lanterns, a bowl of dates, warm golden light, tasteful and festive",
"back-to-school":"a teal school backpack with pencils, crayons, a ruler-free notebook stack, and a round clock-free pencil cup",
"category-landing":"abstract floating rounded shelves and pedestals with simple geometric product shapes like cylinders, spheres, and cubes",
}
jobs=[]
for k,v in empty.items(): jobs.append(dict(name=f"empty-states/{k}",w=1024,h=1024,seeds=S,prompt=f"{v}, {SINGLE}"))
for k,v in signin.items(): jobs.append(dict(name=f"signin/{k}",w=768,h=1024,seeds=S,prompt=f"{v}, {SIGN}"))
for k,v in heroes.items():
    jobs.append(dict(name=f"templates/{k}",w=1536,h=512,seeds=S,prompt=f"{v}, {HERO_L}"))
    jobs.append(dict(name=f"templates/{k}-mobile",w=1024,h=1024,seeds=S,prompt=f"{v}, {MOB}"))
jobs.append(dict(name="storefront/celebrity-stores",w=1536,h=512,seeds=S,prompt=f"an elegant round spotlight stage podium lit by a soft spotlight beam, stylish shopping bags on the stage, deep purple (#460173) velvet accents with gold, {HERO_L}"))
jobs.append(dict(name="storefront/classifieds",w=1536,h=512,seeds=S,prompt=f"a small house model, a small toy car, a set of keys, and teal map pin tags, {HERO_L}"))
json.dump({"jobs":jobs},open('jobs_all.json','w'),indent=1)
print(len(jobs), sum(len(j['seeds']) for j in jobs))
