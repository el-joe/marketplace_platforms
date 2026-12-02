import sys,glob,os
from PIL import Image,ImageDraw
files=sorted(sys.argv[3:]) if len(sys.argv)>3 else sorted(glob.glob(sys.argv[1]))
out=sys.argv[2]; cols=int(os.environ.get("COLS",4)) if len(files)>3 else len(files)
th=int(os.environ.get("TH",320))
ims=[]
for f in files:
    im=Image.open(f).convert('RGB'); r=th/max(im.size); ims.append((os.path.basename(f),im.resize((int(im.width*r),int(im.height*r)))))
cw=max(i.width for _,i in ims); ch=max(i.height for _,i in ims)+18
rows=(len(ims)+cols-1)//cols
g=Image.new('RGB',(cols*cw,rows*ch),'white'); d=ImageDraw.Draw(g)
for k,(n,i) in enumerate(ims):
    x,y=(k%cols)*cw,(k//cols)*ch; g.paste(i,(x,y+18)); d.text((x+3,y+3),n[:50],fill='black')
g.save(out)
