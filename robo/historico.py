"""Registra um item do lote como publicado.
uso: python3 robo/historico.py <id> <media_id>
     python3 robo/historico.py --resumo   (conta os posts de hoje por bloco)
     python3 robo/historico.py --cota     (limite real: posts nas últimas 24h e quantos pode postar agora)"""
import json,sys,os,time
B=os.path.dirname(os.path.abspath(__file__));R=os.path.dirname(B);HF=f'{R}/dados/historico.json'
H=json.load(open(HF)) if os.path.exists(HF) else []
hoje=time.strftime('%Y-%m-%d',time.gmtime(time.time()-3*3600))
if sys.argv[1]=='--cota':
  # Israel, 27/11/2026: o limite do Instagram é 100 posts em 24 HORAS CORRIDAS (não "por dia"). Conta as últimas 24h e a última hora.
  import calendar
  agora=time.time()
  def ts(h):
    try: return calendar.timegm(time.strptime(h['data']+' '+h['hora'],'%Y-%m-%d %H:%M'))+3*3600
    except Exception: return 0
  ig=[h for h in H if h['media_id'] not in ('NAO_PUBLICADO_leva_teste','SITE')]
  # 30/11/2026: corrigido. Antes contava a ULTIMA HORA (pegava os posts da rodada anterior) e guardava 10: o robo caiu para ~35 posts/dia.
  d24=sum(1 for h in ig if agora-ts(h)<24*3600)
  hh=time.strftime('%Y-%m-%d %H',time.gmtime(agora-3*3600)); dh=sum(1 for h in ig if (h['data']+' '+h['hora'][:2])==hh)
  # Israel 30/11/2026: ir ate o limite de 100 em 24h. Madrugada (0h-4h59) 1 por hora; 5h-23h59 ate 5 por hora. Reserva 3.
  hora=int(time.strftime('%H',time.gmtime(agora-3*3600))); teto=1 if hora<5 else 5
  livre=max(0,100-d24); noticias=max(0,min(teto-dh,livre-3)); reserva=min(3,livre)
  print(f'Ultimas 24h: {d24} posts no Instagram | nesta hora (desde HH:00): {dh} | vagas livres: {livre}')
  print(f'PODE POSTAR NESTA RODADA: {noticias} noticia(s) (teto {teto} por hora) | reserva para denuncias e pedidos do Israel: {reserva}')
  sys.exit()
if sys.argv[1]=='--resumo':
  d=[h for h in H if h['data']==hoje and h['media_id'] not in ('NAO_PUBLICADO_leva_teste','SITE')];from collections import Counter
  so=[h for h in H if h['data']==hoje and h['media_id']=='SITE']
  c=Counter(h['bloco'] for h in d);print('Hoje',hoje,':',len(d),'posts no Instagram',dict(c),'| RMBH',f"{(c['rmbh']/len(d)*100 if d else 0):.0f}%",'| só site:',len(so),dict(Counter(h['bloco'] for h in so)));sys.exit()
L=json.load(open(f'{R}/dados/lote.json'));o=[x for x in L if x['id']==sys.argv[1]][0]
H.append(dict(data=hoje,hora=time.strftime('%H:%M',time.gmtime(time.time()-3*3600)),id=o['id'],bloco=o['bloco'],portal=o['portal'],ed=o['ed'],titulo=o['titulo'],titulo_orig=o.get('titulo_orig',''),link=o['link'],fonte=o.get('fonte',''),arte=o.get('arte',''),media_id=sys.argv[2]))
json.dump(H,open(HF,'w'),ensure_ascii=False,indent=1);print('registrado',o['id'],'| Instagram hoje:',sum(1 for h in H if h['data']==hoje and h['media_id'] not in ('NAO_PUBLICADO_leva_teste','SITE')),'| só site hoje:',sum(1 for h in H if h['data']==hoje and h['media_id']=='SITE'))
