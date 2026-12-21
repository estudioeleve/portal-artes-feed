#!/usr/bin/env python3
"""Coluna da Eva Reis no Portal ONE News (Israel, 21/12/2026).
A moldura é a do Canva do Israel "Coluna Eva Reis" (DAHeYYfpEa8), guardada em robo/colunas/eva/reels.png (sem o título).
O título vai no mesmo padrão de fonte das molduras 2026 do Portal: Montserrat Bold 48,6 px, entrelinha 52,5 px, branco,
alinhado à esquerda, até 82 caracteres e 3 linhas, dentro do quadro (nunca diminuir a fonte; se não couber, reescrever).
Uso: python3 robo/coluna_eva.py video_da_eva.mp4 "Título do episódio" saida.mp4
Depois: python3 robo/encerramento.py saida.mp4 final.mp4 --portal one   (encerramento do Portal ONE News)"""
import sys, os, subprocess, base64
from playwright.sync_api import sync_playwright
AQUI = os.path.dirname(os.path.abspath(__file__))
ent, titulo, saida = sys.argv[1], sys.argv[2], sys.argv[3]
if len(titulo) > 82: sys.exit(f'ERRO: título com {len(titulo)} caracteres (máximo 82). Reescreva.')
fonte = base64.b64encode(open(f'{AQUI}/molduras2026/fonts/montserrat-bold.woff2', 'rb').read()).decode()
ov = base64.b64encode(open(f'{AQUI}/colunas/eva/reels.png', 'rb').read()).decode()
html = f"""<html><head><style>@font-face{{font-family:M;src:url(data:font/woff2;base64,{fonte})}}*{{margin:0}}
body{{width:1080px;height:1920px;background:transparent}}#ov{{position:absolute;left:0;top:0}}
#ti{{position:absolute;left:123px;top:1300px;width:820px;height:220px;display:flex;align-items:center}}
#tt{{font:700 48.6px/52.5px M;color:#fff;text-align:left;width:100%}}</style></head>
<body><img id=ov src="data:image/png;base64,{ov}"><div id=ti><div id=tt></div></div></body></html>"""
png = '/tmp/coluna_eva_overlay.png'
with sync_playwright() as p:
    b = p.chromium.launch(); pg = b.new_page(viewport={'width': 1080, 'height': 1920}); pg.set_content(html)
    pg.evaluate('t=>document.getElementById("tt").textContent=t', titulo); pg.evaluate('document.fonts.ready')
    linhas = round(pg.evaluate('document.getElementById("tt").getBoundingClientRect().height') / 52.5)
    if linhas > 3: sys.exit(f'ERRO: título com {linhas} linhas (máximo 3). Reescreva mais curto.')
    pg.screenshot(path=png, omit_background=True); b.close()
vf = '[0:v]scale=1080:1920:force_original_aspect_ratio=increase,crop=1080:1920,setsar=1[v];[v][1:v]overlay=0:0,format=yuv420p'
subprocess.run(['ffmpeg', '-loglevel', 'error', '-y', '-i', ent, '-i', png, '-filter_complex', vf, '-c:v', 'libx264', '-preset', 'slow', '-crf', '16',
                '-profile:v', 'high', '-c:a', 'aac', '-b:a', '256k', '-movflags', '+faststart', saida], check=True)
print('ok', saida, f'{linhas} linhas', f'{len(titulo)} caracteres')
