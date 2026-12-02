"""Finalize picks: normalize bg to #F7F8FA, save source PNG, export AVIF/WebP. picks.json = {"group/name": "path/to/seed.png"}"""
import json,os,subprocess,sys
import numpy as np
from PIL import Image
R='/var/www/marketplace'
SRC=f'{R}/docs/design-refactor/assets/source'
BE=f'{R}/backend/public/images/redesign'; FE=f'{R}/frontend/public/images/redesign'
TARGET=np.array([0xF7,0xF8,0xFA],float)
def normalize(im):
    a=np.asarray(im.convert('RGB')).astype(float)
    b=np.concatenate([a[:8].reshape(-1,3),a[-8:].reshape(-1,3),a[:,:8].reshape(-1,3),a[:,-8:].reshape(-1,3)])
    med=np.median(b,0); gain=np.clip(TARGET/np.maximum(med,1),0.9,1.15)
    return Image.fromarray(np.clip(a*gain,0,255).astype('uint8'))
def save(im,dirs,stem):
    for d in dirs:
        os.makedirs(d,exist_ok=True)
        im.save(f'{d}/{stem}.webp','WEBP',quality=80,method=6)
        tmp=f'{d}/{stem}.tmp.png'; im.save(tmp)
        subprocess.run(['convert',tmp,'-quality','55',f'{d}/{stem}.avif'],check=True); os.remove(tmp)
picks=json.load(open(sys.argv[1]))
for key,path in picks.items():
    g,name=key.split('/')
    im=normalize(Image.open(path)); os.makedirs(f'{SRC}/{g}',exist_ok=True); im.save(f'{SRC}/{g}/{name}.png',optimize=True)
    if g=='empty-states':
        s=im.resize((480,480),Image.LANCZOS); save(s,[f'{BE}/{g}',f'{FE}/{g}'],name)
    elif g=='signin':
        save(im.resize((600,800),Image.LANCZOS),[f'{BE}/{g}'],name)
    else:
        if name.endswith('-mobile'):
            save(im.resize((768,768),Image.LANCZOS),[f'{FE}/{g}'],name); print('ok',key,flush=True); continue
        for suf,img in (('ltr',im),('rtl',im.transpose(Image.FLIP_LEFT_RIGHT))):
            save(img,[f'{FE}/{g}'],f'{name}-{suf}')
            save(img.resize((768,256),Image.LANCZOS),[f'{FE}/{g}'],f'{name}-{suf}-768')
    print('ok',key,flush=True)
