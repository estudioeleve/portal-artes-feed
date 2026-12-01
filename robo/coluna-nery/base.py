import subprocess as sp,json,sys
U='/mnt/user-data/uploads/'
S={'al':U+'28FCAB4F-831B-4D93-95A8-94598BE44E80.mp4','ci':U+'4753edd2-copy_D2FE8221-B1C7-40D3-AA1C-D82E34761E74.mov','vo':U+'faa52af6-copy_A9EE9395-1821-4A87-8E7B-A72ED5ADD0CF.mov','pl':U+'b7107024-copy_EEE39064-55E2-4981-9949-9554DBBD3AAC.mov',
   'gu':U+'a96ccb86-copy_C8DBB7DE-6709-4A75-83FE-B19376753B6E.mov','f_vol':'/tmp/an/volpi.jpg','f_cam':U+'15827c6c-image.jpg','f_gir':U+'02178888-image.jpg'}
TOT=151.67
F=30
# (ini, fim, fonte, de, z0, z1, cx, cy, blur)
CUT=[
 (5.6,15.3,'f_gir',0,1.0,1.08,.5,.35,1),
 (15.3,18.4,'gu',0.4,1.0,1.05,.5,.5,0),
 (18.4,21.9,'f_cam',0,1.0,1.08,.6,.4,0),
 (21.9,31.0,'f_cam',0,1.05,1.12,.5,.4,1),
 (33.0,38.5,'pl',3.0,1.0,1.06,.25,.5,0),
 (43.0,48.6,'f_vol',0,1.0,1.08,.5,.3,0),
 (56.9,59.6,'vo',0.0,1.0,1.04,.5,.5,0),
 (59.6,64.5,'ci',10.0,1.0,1.04,.5,.5,0),
 (64.5,69.5,'pl',5.6,1.0,1.06,.75,.5,0),
 (79.3,86.6,'pl',1.0,1.0,1.06,.5,.5,1),
 (86.6,97.0,'ci',16.0,1.0,1.05,.5,.5,0),
 (105.6,111.0,'f_gir',0,1.0,1.08,.5,.45,0),
 (111.0,116.5,'pl',0.0,1.1,1.16,.5,.6,0),
 (117.0,127.0,'gu',12.0,1.0,1.05,.5,.5,0),
]
segs=[];t=0.0
for c in CUT:
  if c[0]>t+0.01: segs.append((t,c[0],'al',t,1,1,.5,.5,0))
  segs.append(c);t=c[1]
if t<TOT: segs.append((t,TOT,'al',t,1,1,.5,.5,0))
fl=[]
for i,(a,b,src,de,z0,z1,cx,cy,bl) in enumerate(segs):
  n=round(b*F)-round(a*F);D=n/F
  img=src.startswith('f_')
  inp=(['-loop','1','-framerate','30','-i',S[src]] if img else ['-ss',f'{de:.3f}','-i',S[src]])
  vf=['fps=30','setpts=PTS-STARTPTS'] if not img else []
  # cobrir 1080x1920 e zoom lento
  vf.append(f"scale=w='if(gt(iw/ih,1080/1920),-2,1080)':h='if(gt(iw/ih,1080/1920),1920,-2)'")
  vf.append(f"scale=w='trunc(iw*({z0}+({z1}-{z0})*t/{D:.3f})/2)*2':h=-2:eval=frame")
  vf.append(f"crop=1080:1920:'(iw-1080)*{cx}':'(ih-1920)*{cy}'")
  if bl: vf.append('gblur=sigma=10')
  vf.append('format=yuv420p')
  out=f'v/{i:02d}.mp4'
  sp.run(['ffmpeg','-v','error','-y',*inp,'-vf',','.join(vf),'-frames:v',str(n),'-an','-r','30','-c:v','libx264','-preset','veryfast','-crf','18',out],check=True)
  fl.append(out);print(i,src,a,b,n)
open('v/l.txt','w').write(''.join(f"file '{f.split('/')[1]}'\n" for f in fl))
sp.run(['ffmpeg','-v','error','-y','-f','concat','-safe','0','-i','v/l.txt','-c','copy','/tmp/rj/public/neri_base.mp4'],check=True)
