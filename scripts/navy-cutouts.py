# Cut each catalog piece out of its photo onto plain midnight navy (#14213d),
# cropped so the piece fills ~78% of a square. Needs: pip install "rembg[cpu]".
# Usage: python scripts/navy-cutouts.py public/images/navy public/images/catalog/<file>.jpg ...
# Check every result by eye and delete the bad ones; the product page falls back
# to the original photo framed on navy when a file is missing.
import sys, os
from rembg import remove, new_session
from PIL import Image
NAVY=(20,33,61); OUT=1000
out=sys.argv[1]; files=sys.argv[2:]
s=new_session('isnet-general-use'); os.makedirs(out,exist_ok=True)
for f in files:
    im=Image.open(f).convert('RGB')
    a=remove(im,session=s,post_process_mask=True).split()[3]
    l,t,r,b=a.point(lambda v:255 if v>40 else 0).getbbox()
    w,h=r-l,b-t; side=int(max(w,h)/0.78)
    cx,cy=(l+r)//2,(t+b)//2
    box=(cx-side//2,cy-side//2,cx-side//2+side,cy-side//2+side)
    canvas=Image.new('RGB',im.size,NAVY); canvas.paste(im,mask=a)
    # crop with navy padding outside image
    big=Image.new('RGB',(side,side),NAVY); big.paste(canvas.crop((max(box[0],0),max(box[1],0),min(box[2],im.width),min(box[3],im.height))),(max(0,-box[0]),max(0,-box[1])))
    big=big.resize((min(OUT,max(side,600)),)*2,Image.LANCZOS)
    big.save(os.path.join(out,os.path.basename(f)),quality=86,optimize=True,progressive=True)
