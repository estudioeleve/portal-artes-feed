"""Prepara a notícia para o site (WordPress), que busca dados/site.json de 15 em 15 minutos.
uso: python3 robo/site.py <id> [<id> ...]   (itens do dados/lote.json já com titulo, linha_fina, categoria, texto_site)
- copia a foto (sem moldura) para site/AAAA-MM-DD/<id>.jpg, SEMPRE na horizontal 16:9 (1280x720)
  cortada no assunto principal: campo opcional "foco": [x, y] no item (0 a 1); sem ele, ver robo/capa16x9.py
- acrescenta a notícia em dados/site.json (guarda as últimas 400)"""
import json,sys,os,time
from PIL import Image
B=os.path.dirname(os.path.abspath(__file__));R=os.path.dirname(B)
L={o['id']:o for o in json.load(open(f'{R}/dados/lote.json'))}
SF=f'{R}/dados/site.json'
S=json.load(open(SF)) if os.path.exists(SF) else []
ja={s['id'] for s in S}
dia=time.strftime('%Y-%m-%d',time.gmtime(time.time()-3*3600))
CATS={'santa-luzia','grande-bh','belo-horizonte','regiao-metropolitana','contagem','betim','vespasiano','lagoa-santa','ribeirao-das-neves','sabara','pedro-leopoldo','matozinhos','jaboticatubas','venda-nova','comercio','minas-gerais','politica','brasil','mundo','esporte','atletico','cruzeiro','america','entretenimento','saude','educacao','luto'}
for i in sys.argv[1:]:
  o=L[i]
  falta=[k for k in ('titulo','linha_fina','categoria','texto_site') if not o.get(k)]
  if falta: print(i,'FALTA',falta);continue
  if o['categoria'] not in CATS: print(i,'categoria inválida:',o['categoria'],'| use uma de',sorted(CATS));continue
  # 18/12/2026: ids tipo 113500_israel se repetem em outros dias e o site ignorava a matéria nova -> id do site leva a data
  sid=i if i[:6].isdigit() and i[6:7]=='_' and len(i)>13 and i[7:13].isdigit() else dia.replace('-','')[2:]+'_'+i
  if sid in ja or i in ja and any(x['id']==i and x['data'][:10]==dia for x in S): print(i,'já está no site.json');continue
  sys.path.insert(0,B);from repetido import achar
  h=achar(o)
  if h: print(i,'REPETIDO: já saiu em',h['data'],h.get('hora',''),'-',h.get('titulo','')[:80],'-> não vai para o site');continue
  foto=''
  if o.get('foto') and os.path.exists(f"{R}/{o['foto']}"):
    os.makedirs(f'{R}/site/{dia}',exist_ok=True)
    sys.path.insert(0,B);from capa16x9 import cortar
    _fc=o.get('foco');_fc=_fc if isinstance(_fc,(list,tuple)) else None  # foco em texto ('35% 30%') é da arte do Instagram
    fx,fy=(_fc or [None,None])[:2]
    _w,_h=Image.open(f"{R}/{o['foto']}").size
    if _h>_w and not _fc:
      print(i,'FALTA "foco": foto/print EM PÉ. Olhe a foto (Read), ache a cabeça/assunto e ponha "foco": [X, Y] no item (ver REGRAS: FOTO DO SITE SEMPRE NA HORIZONTAL)');continue
    im=cortar(Image.open(f"{R}/{o['foto']}"),fx,fy)
    fn=f'site/{dia}/{i}.jpg';im.save(f'{R}/{fn}',quality=84);foto='https://raw.githubusercontent.com/estudioeleve/portal-artes-feed/main/'+fn
  cred=o.get('credito_site') or ''
  S.append(dict(id=sid,data=time.strftime('%Y-%m-%dT%H:%M:%S-03:00',time.gmtime(time.time()-3*3600)),titulo=o['titulo'],linha_fina=o['linha_fina'],
    categoria=o['categoria'],texto=o['texto_site'],foto=foto,credito_foto=cred,fonte=o.get('fonte_site',''),resumos=o.get('resumos',''),tags=[t.strip() for t in (o.get('tags') or []) if str(t).strip()][:8]))
  if not o.get('tags'): print(i,'AVISO: sem "tags" (palavras-chave). Ponha 3 a 6 no item (ver REGRAS: PALAVRAS-CHAVE)')
  print(i,'ok | foto' if foto else 'ok | SEM FOTO (o site usa só o texto)')
S=S[-400:]
json.dump(S,open(SF,'w'),ensure_ascii=False,indent=1)
