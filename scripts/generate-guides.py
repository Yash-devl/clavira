# Regenerates resources/js/data/guides.js from the owners' master workbook:
#   python3 scripts/generate-guides.py docs/Jewellery_Master_Classification.xlsx > resources/js/data/guides.js
# Needs openpyxl (pip install openpyxl). Then npm run build and commit public/build.
import openpyxl, json, sys
wb = openpyxl.load_workbook(sys.argv[1], data_only=True)
def rows(name):
    return [tuple(c for c in r) for r in wb[name].iter_rows(values_only=True) if any(c is not None for c in r)]
def section(rs, start_label, ncols, header_skip=1):
    # rows after the title row whose first cell == start_label, skipping header row(s), until a 1-cell title row
    out=[]; on=False; skip=0
    for r in rs:
        vals=[c for c in r if c is not None]
        if not on:
            if r[0]==start_label: on=True; skip=header_skip
            continue
        if skip: skip-=1; continue
        if len(vals)==1 and r[1] is None and ncols>1 and isinstance(r[0],str) and not out==[] and r[0][0].isdigit() is False and len([c for c in r[1:] if c is not None])==0 and start_label!='__none':
            break
        out.append([ (c if c is not None else '') for c in r[:ncols]])
    return out
def r2(x, n=1): return round(x, n)

ring=[]
for r in rows('Ring_Size'):
    if isinstance(r[0], int):
        ring.append({'in': r[0], 'circ': r2(r[1]), 'dia': r2(r[2]), 'us': r[3], 'eu': r[4]})
bang=[]; chain=[]; other=[]; thick=[]; stud=[]
rs=rows('Bangle_Chain_Size'); mode=None
for r in rs:
    a=r[0]
    if a and isinstance(a,str) and a.startswith('Bangle Size Chart'): mode='b'; continue
    if a=='Chain / Necklace Length Guide': mode='c'; continue
    if a=='Bracelet / Anklet / Other Lengths': mode='o'; continue
    if a=='Chain Thickness': mode='t'; continue
    if a=='Earring / Stud Size': mode='s'; continue
    if a in ('Bangle Size','Length (inch)','Item','Class','Size'): continue
    if mode=='b': bang.append({'size':a,'inch':r[2],'mm':r2(r[3]),'circ':r2(r[4]),'fit':r[5]})
    elif mode=='c': chain.append({'len':a,'cm':r[1],'where':r[2]})
    elif mode=='o': other.append([a,r[1]])
    elif mode=='t': thick.append([a,r[1],r[2]])
    elif mode=='s': stud.append([a,r[1]])
gold=[]; colours=[]; others=[]; mode=None
for r in rows('Metal_Purity'):
    a=r[0]
    if a=='Metal' and r[1]=='Purity Label': mode='g'; continue
    if a=='Gold Colours': mode=None; continue
    if a=='Colour': mode='c'; continue
    if a=='Other Precious Metals': mode=None; continue
    if a=='Metal' and r[1]=='Grade': mode='o'; continue
    if mode=='g': gold.append({'label':r[1],'pct':round(r[3]*100,1),'fine':r[4],'mark':r[5],'core':r[6]=='Yes','use':r[7]})
    elif mode=='c': colours.append([a,r[1],r[2]])
    elif mode=='o': others.append([a,r[1],r[2],r[3]])
dm={}; cur=None
for r in rows('Diamond_Master'):
    a=r[0]
    if isinstance(a,str) and a[:2] in [f'{i}.' for i in range(1,10)]:
        cur=a.split('. ',1)[1]; dm[cur]=[]; hdr=True; continue
    if hdr: hdr=False; continue
    dm[cur].append([c if c is not None else '' for c in r[:4]])
bands=[]; mm=[]; mode=None
for r in rows('Diamond_Size'):
    a=r[0]
    if a=='Size Category': mode='b'; continue
    if a=='Diameter (mm)': mode='m'; continue
    if isinstance(a,str) and (a.startswith('Round Brilliant') or a.startswith('Industry')): mode=None; continue
    if mode=='b': bands.append([a,r[1],r[2] or '',r[3] or ''])
    elif mode=='m': mm.append([a,r[1],r[2]])
gems=[]
for r in rows('Gemstones')[3:]:
    gems.append([c if c is not None else '' for c in r[:4]])
settings=[]; finishes=[]; mode=None
for r in rows('Setting_Finish'):
    a=r[0]
    if a=='Setting': mode='s'; continue
    if a=='Finish': mode='f'; continue
    if a in ('Surface Finish','Manufacturing Method','Stone Setting Types'): mode=None if a!='Stone Setting Types' else mode; continue
    if a=='Method': mode=None; continue
    if mode=='s': settings.append([a,r[1] or ''])
    elif mode=='f': finishes.append([a,r[1] or ''])
data=dict(ringSizes=ring,bangleSizes=bang,chainLengths=chain,otherLengths=other,chainThickness=thick,studSizes=stud,
 goldPurity=gold,goldColours=colours,otherMetals=others,diamondOrigin=dm['Diamond Origin / Type'],diamondShapes=dm['Diamond Shapes / Cuts'],
 diamondColour=dm['Colour Grade (GIA scale D–Z + Fancy)'],diamondClarity=dm['Clarity Grade'],diamondCut=dm['Cut / Polish / Symmetry'],
 fluorescence=dm['Fluorescence'],certLabs=dm['Certification Labs'],caratBands=bands,mmToCarat=mm,gemstones=gems,settings=settings,finishes=finishes)
print("// Generated from docs/Jewellery_Master_Classification.xlsx (prepared 10-Dec-2026).\n// Regenerate rather than hand-edit, so the site and the workbook stay in step.\n")
print("const GUIDE_DATA = "+json.dumps(data,ensure_ascii=False,indent=1)+";\n\nexport default GUIDE_DATA;")
