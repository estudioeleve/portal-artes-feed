#!/usr/bin/env python3
"""Molduras 2026 do Portal ONE News (padrão Canva de 21/12/2026).

Uso:
  python3 gerar.py noticia feed|reels <editoria> "<titulo>" foto.jpg saida.png [--foco x,y]
  python3 gerar.py leitor  feed|reels <tipo> "<titulo>" foto.jpg saida.png --bairro "X" --nome "Y" --protocolo OC-2026-00000 [--foco x,y]

editorias: santa_luzia belo_horizonte regiao_metropolitana brasil comercio economia educacao entretenimento esporte gastro
           minas_gerais mundo na_estrada policia politica publicidade saude urgente
tipos (leitor): sugestao_leitor sugestao_pauta denuncia_anonima denuncia direito_resposta

Regras fixas (modelo do Papai Noel, 21/12/2026): Montserrat Bold 48,6 px, entrelinha 52,5 px,
alinhado à esquerda, 48 px de margem dentro do quadro, centralizado na altura do quadro,
linhas preenchendo a largura (quebra natural), até 82 caracteres e 3 linhas, nunca reduzir a fonte.
Molduras (fundo, quadro, selo da editoria, logo) = PNGs exportados do Canva do Israel.
Para Reels de vídeo: gere com --sem-foto (PNG transparente) e sobreponha no vídeo.
"""
import argparse, base64, os, sys, html
from pathlib import Path

AQUI = Path(__file__).resolve().parent
EDITORIAS = "santa_luzia belo_horizonte regiao_metropolitana coluna_eva brasil comercio economia educacao entretenimento esporte gastro minas_gerais mundo na_estrada policia politica publicidade saude urgente".split()
LEITOR = {
    'sugestao_leitor': ('SUGESTÃO DO LEITOR', 'SUGESTÃO DE', '#62e8ff'),
    'sugestao_pauta': ('SUGESTÃO DE PAUTA', 'PAUTA ENVIADA POR', '#c5afff'),
    'denuncia_anonima': ('DENÚNCIA', 'ORIGEM', '#ff9778'),
    'denuncia': ('DENÚNCIA', 'DENÚNCIA DE', '#ff9778'),
    'direito_resposta': ('DIREITO DE RESPOSTA', 'RESPOSTA DE', '#60f0cb'),
}
GEO = {
    # formato: (W,H, titulo:(left,top,width,font,lh,align), tag:(l,t), bairro:(l,t,w), label:(l,t), nome:(l,t), prot:(l,t,w))
    # ti = (left, top, width, altura, fonte, entrelinha): caixa do quadro da moldura com a MESMA margem (42 px) na esquerda e na direita,
    # texto centralizado na altura do quadro, alinhado à esquerda (padrão do modelo do Papai Noel)
    ('noticia', 'feed'): dict(W=1080, H=1350, ti=(102, 909, 875, 266, 48.6, 52.5)),
    ('noticia', 'reels'): dict(W=1080, H=1920, ti=(125, 1269, 807, 266, 48.6, 52.5)),
    ('leitor', 'feed'): dict(W=1080, H=1350, ti=(102, 909, 875, 266, 48.6, 52.5),
                             tag=(195, 891), bairro=(799, 892.8, 174), label=(119, 1207), nome=(119, 1233), prot=(679, 1233, 300)),
    ('leitor', 'reels'): dict(W=1080, H=1920, ti=(125, 1269, 807, 266, 48.6, 52.5),
                              tag=(218, 1251), bairro=(754, 1252.8, 174), label=(142, 1567), nome=(142, 1593), prot=(634, 1593, 300)),
}


def b64(p):
    return base64.b64encode(Path(p).read_bytes()).decode()


def montar_html(kind, fmt, chave, titulo, foto, foco, bairro, nome, protocolo):
    g = GEO[(kind, fmt)]
    W, H = g['W'], g['H']
    if kind == 'noticia':
        over = AQUI / fmt / f'{chave}.png'
    else:
        over = AQUI / f'leitor_{fmt}' / f'{chave}.png'
    font = b64(AQUI / 'fonts' / 'montserrat-bold.woff2')
    fx, fy = foco
    foto_css = ''
    if foto:
        ext = 'png' if str(foto).lower().endswith('png') else 'jpeg'
        foto_css = f"background:url(data:image/{ext};base64,{b64(foto)}) {fx}% {fy}%/cover no-repeat;"
    l, t, w, hh, fs, lh = g['ti']
    partes = [f"<div class='bg' style='{foto_css}'></div>", f"<img class='ov' src='data:image/png;base64,{b64(over)}'>",
              f"<div class='ti' style='left:{l}px;top:{t}px;width:{w}px;height:{hh}px;font-size:{fs}px;line-height:{lh}px;text-align:left;justify-content:center'><div id='tt'>{html.escape(titulo)}</div></div>"]
    if kind == 'leitor':
        tag, lab, cor = LEITOR[chave]
        if chave == 'denuncia_anonima':
            nome = nome or 'Denúncia anônima'
        tl, tt = g['tag']; bl, bt, bw = g['bairro']; ll, lt = g['label']; nl, nt = g['nome']; pl, pt, pw = g['prot']
        partes += [
            f"<div class='tx' style='left:{tl}px;top:{tt}px;font-size:30px;line-height:36px'>{html.escape(tag)}</div>",
            f"<div class='tx' id='bairro' style='left:{bl}px;top:{bt}px;width:{bw}px;font-size:27px;line-height:32.4px;text-align:center;white-space:nowrap'>{html.escape(bairro or '')}</div>",
            f"<div class='tx' style='left:{ll}px;top:{lt}px;font-size:20px;line-height:24px;color:{cor}'>{html.escape(lab)}</div>",
            f"<div class='tx' style='left:{nl}px;top:{nt}px;width:490px;font-size:30px;line-height:36px;white-space:nowrap'>{html.escape(nome or '')}</div>",
            f"<div class='tx' style='left:{pl}px;top:{pt}px;width:{pw}px;font-size:30px;line-height:36px;text-align:right'>{html.escape(protocolo or '')}</div>",
        ]
    return f"""<!doctype html><html><head><meta charset='utf-8'><style>
@font-face{{font-family:MontB;src:url(data:font/woff2;base64,{font}) format('woff2');font-weight:700}}
*{{margin:0;padding:0;box-sizing:border-box}}
html,body{{width:{W}px;height:{H}px;overflow:hidden;background:{'#24395a' if foto else 'transparent'}}}
.bg,.ov{{position:absolute;left:0;top:0;width:{W}px;height:{H}px}}
.ti{{position:absolute;display:flex;flex-direction:column;justify-content:center;color:#fff;font-family:MontB;font-weight:700;letter-spacing:0}}
.ti #tt{{width:100%}}
.tx{{position:absolute;color:#fff;font-family:MontB;font-weight:700}}
</style></head><body>{''.join(partes)}</body></html>"""


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('kind', choices=['noticia', 'leitor'])
    ap.add_argument('fmt', choices=['feed', 'reels'])
    ap.add_argument('chave')
    ap.add_argument('titulo')
    ap.add_argument('foto')
    ap.add_argument('saida')
    ap.add_argument('--foco', default='50,50')
    ap.add_argument('--bairro', default='')
    ap.add_argument('--nome', default='')
    ap.add_argument('--protocolo', default='')
    ap.add_argument('--sem-foto', action='store_true')
    a = ap.parse_args()
    if len(a.titulo) > 82:
        sys.exit(f'ERRO: título com {len(a.titulo)} caracteres (máximo 82). Reescreva.')
    if a.kind == 'noticia' and a.chave not in EDITORIAS:
        sys.exit('ERRO: editoria inválida: ' + a.chave)
    if a.kind == 'leitor' and a.chave not in LEITOR:
        sys.exit('ERRO: tipo inválido: ' + a.chave)
    foco = [float(x) for x in a.foco.split(',')]
    foto = None if a.sem_foto else a.foto
    doc = montar_html(a.kind, a.fmt, a.chave, a.titulo, foto, foco, a.bairro, a.nome, a.protocolo)
    from playwright.sync_api import sync_playwright
    g = GEO[(a.kind, a.fmt)]
    with sync_playwright() as p:
        b = p.chromium.launch()
        pg = b.new_page(viewport={'width': g['W'], 'height': g['H']})
        pg.set_content(doc)
        pg.evaluate('document.fonts.ready')
        lh = g['ti'][5]
        linhas = pg.evaluate(f"Math.round(document.getElementById('tt').getBoundingClientRect().height/{lh})")
        if linhas > 3:
            b.close()
            sys.exit(f'ERRO: título ficou com {linhas} linhas (máximo 3). Reescreva mais curto.')
        if a.kind == 'leitor':
            # bairro: se passar da pílula, reduz só o bairro
            pg.evaluate("""()=>{const e=document.getElementById('bairro');let s=27;while(e.scrollWidth>e.clientWidth&&s>15){s--;e.style.fontSize=s+'px'}}""")
        pg.screenshot(path=a.saida, omit_background=bool(a.sem_foto))
        b.close()
    print('ok', a.saida, f'{linhas} linhas', f'{len(a.titulo)} caracteres')


if __name__ == '__main__':
    main()
