#!/usr/bin/env python3
"""Transforma um post de imagem (foto + título) em vídeo vertical 1080x1920 para TikTok/Shorts,
com a MESMA moldura de Reels do Portal (robo/modelo/reels.html) e o encerramento do portal no fim.
(Israel, 01/12/2026: "fazer no padrão do tamanho de Reels, para não ficar distorcido, com a mesma moldura")

Uso: python3 robo/estatico_video.py --foto F --portal luziense --ed "SANTA LUZIA" --ti "Título" [--foco 0.5,0.5] --saida S.mp4
- Foto preenche o quadro inteiro (sem distorcer, recorte pelo foco), com zoom lento de 7 s.
- Moldura de Reels por cima (faixa do portal, editoria, título, site).
- Trilha fixa do Portal bem baixa (robo/trilhas/resumo-do-dia.m4a) e o encerramento do portal.
"""
import argparse, os, subprocess, tempfile, urllib.parse

AQUI = os.path.dirname(os.path.abspath(__file__))
DUR = 7.0


def moldura_png(portal, ed, ti, saida):
    from playwright.sync_api import sync_playwright
    q = urllib.parse.urlencode({'portal': portal, 'ed': ed, 'ti': ti})
    url = 'file://' + os.path.join(AQUI, 'modelo', 'reels.html') + '?' + q
    with sync_playwright() as p:
        b = p.chromium.launch()
        pg = b.new_page(viewport={'width': 1080, 'height': 1920})
        pg.goto(url); pg.evaluate('document.fonts.ready'); pg.wait_for_timeout(300)
        linhas = pg.evaluate('document.body.dataset.linhas')
        pg.locator('#arte').screenshot(path=saida, omit_background=True)
        b.close()
    # PADRÃO (Israel, 22/12/2026): título SEMPRE em até 3 linhas, fonte 48,6 px, nunca diminuir. 4 linhas = encurtar o título.
    if linhas and int(linhas) > 3:
        raise SystemExit(f'TITULO COM {linhas} LINHAS: encurte para caber em 3 linhas (padrão do Portal, fonte não diminui)')
    return linhas


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--foto', required=True); ap.add_argument('--portal', default='one')
    ap.add_argument('--ed', required=True); ap.add_argument('--ti', required=True)
    ap.add_argument('--foco', default='0.5,0.5'); ap.add_argument('--saida', required=True)
    a = ap.parse_args()
    fx, fy = [float(x) for x in a.foco.split(',')]
    tmp = tempfile.mkdtemp()
    png = os.path.join(tmp, 'moldura.png')
    linhas = moldura_png({'luz': 'luziense'}.get(a.portal, a.portal), a.ed, a.ti, png)
    corpo = os.path.join(tmp, 'corpo.mp4')
    fr = int(DUR * 30)
    # foto cobre 1080x1920 sem distorcer (escala 1,12x para ter folga do zoom), recorte pelo foco, zoom 1.00 -> 1.07
    zoom = (f"[0:v]scale=1210:2150:force_original_aspect_ratio=increase,"
            f"crop=1210:2150:(iw-1210)*{fx}:(ih-2150)*{fy},setsar=1,"
            f"zoompan=z='1+0.07*on/{fr}':x='(iw-iw/zoom)/2':y='(ih-ih/zoom)/2':d={fr}:s=1080x1920:fps=30[f];"
            f"[f][1:v]overlay=0:0,format=yuv420p[v]")
    trilha = os.path.join(AQUI, 'trilhas', 'resumo-do-dia.m4a')
    cmd = ['ffmpeg', '-y', '-loglevel', 'error', '-loop', '1', '-t', str(DUR), '-i', a.foto, '-i', png]
    if os.path.exists(trilha):
        cmd += ['-i', trilha, '-filter_complex', zoom + f";[2:a]volume=0.25,afade=t=out:st={DUR-1.2}:d=1.2,atrim=0:{DUR}[a]",
                '-map', '[v]', '-map', '[a]', '-c:a', 'aac', '-b:a', '128k']
    else:
        cmd += ['-filter_complex', zoom, '-map', '[v]']
    cmd += ['-t', str(DUR), '-c:v', 'libx264', '-preset', 'fast', '-crf', '17', '-r', '30', corpo]
    subprocess.run(cmd, check=True)
    subprocess.run(['python3', os.path.join(AQUI, 'encerramento.py'), corpo, a.saida, '--portal', a.portal], check=True)
    print('ok', a.saida, 'linhas do título:', linhas)


if __name__ == '__main__':
    main()
