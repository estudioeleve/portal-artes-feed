#!/usr/bin/env python3
"""PLANTÃO — notícia quente em tempo real (Israel, 17/12/2026: "9h02 e cadê a notícia da greve?").

Lê as listas de notícias recém-publicadas (sitemaps de notícias) de O Tempo e Estado de Minas,
pega só o que saiu nas últimas N minutos (padrão 150), filtra assuntos quentes e da nossa região
e tira o que já postamos hoje (historico.json). O robô de notícias roda isto ANTES de tudo e posta
esses itens PRIMEIRO, fora da cota por hora.

uso: python3 robo/plantao.py [minutos]
"""
import sys, re, json, os, unicodedata, subprocess, datetime as dt
from difflib import SequenceMatcher

MIN = int(sys.argv[1]) if len(sys.argv) > 1 else 150
AQUI = os.path.dirname(os.path.abspath(__file__))
FONTES = [('O Tempo', 'https://www.otempo.com.br/sitemap-news.xml'),
          ('Estado de Minas', 'https://www.em.com.br/sitemap-news.xml')]

def norm(s):
    s = unicodedata.normalize('NFD', s.lower())
    return ''.join(c for c in s if unicodedata.category(c) != 'Mn')

# assuntos quentes (peso 2) e lugares nossos (peso 3); precisa somar 2+
QUENTE = ['greve', 'paralisac', 'paralisa', 'onibus', 'motorista', 'rodoviario', 'metro', 'estacao',
          'move', 'garagem', 'interdit', 'bloqueio', 'bloqueia', 'congestionamento', 'transito',
          'anel rodoviario', 'br-381', 'br-040', 'mg-010', 'mg-020', 'linha verde', 'acidente', 'engavetamento',
          'temporal', 'chuva', 'alagamento', 'enchente', 'deslizamento', 'defesa civil', 'alerta',
          'apagao', 'sem luz', 'falta de agua', 'sem agua', 'copasa', 'cemig', 'incendio', 'tiroteio',
          'assassin', 'homicidio', 'morre', 'morto', 'baleado', 'operacao', 'tarifa', 'passagem']
NOSSO = ['santa luzia', 'vespasiano', 'lagoa santa', 'sao benedito', 'jaboticatubas', 'taquaracu',
         'sabara', 'ribeirao das neves', 'confins', 'pedro leopoldo', 'venda nova', 'vetor norte',
         'belo horizonte', ' bh', 'grande bh', 'rmbh', 'pampulha', 'barreiro', 'contagem', 'betim']
FORA = ['nba', 'futebol', 'cruzeiro', 'atletico', 'galo', 'bbb', 'novela', 'horoscopo', 'loteria',
        'mega-sena', 'shakira', 'receita de']

def baixar(u):
    try:
        return subprocess.run(['curl', '-s', '-m', '25', u], capture_output=True, text=True).stdout
    except Exception:
        return ''

def historico_hoje():
    try:
        h = json.load(open(os.path.join(AQUI, '..', 'dados', 'historico.json')))
    except Exception:
        return [], set()
    L = h if isinstance(h, list) else h.get('itens', [])
    ini = (dt.datetime.now(dt.timezone.utc) - dt.timedelta(hours=27)).strftime('%Y-%m-%d')
    tit, links = [], set()
    for x in L:
        if not isinstance(x, dict) or str(x.get('data', ''))[:10] < ini:
            continue
        if x.get('titulo'): tit.append(norm(x['titulo']))
        if x.get('titulo_orig'): tit.append(norm(x['titulo_orig']))
        if x.get('link'): links.add(x['link'])
    return tit, links

def main():
    agora = dt.datetime.now(dt.timezone.utc)
    tit, links = historico_hoje()
    out = []
    for nome, u in FONTES:
        xml = baixar(u)
        for bloco in re.findall(r'<url>(.*?)</url>', xml, re.S):
            loc = re.search(r'<loc>(.*?)</loc>', bloco)
            dat = re.search(r'<news:publication_date>(.*?)</news:publication_date>', bloco)
            t = re.search(r'<news:title>(?:<!\[CDATA\[)?(.*?)(?:\]\]>)?</news:title>', bloco, re.S)
            if not (loc and dat and t):
                continue
            try:
                quando = dt.datetime.fromisoformat(dat.group(1).strip())
            except Exception:
                continue
            idade = (agora - quando).total_seconds() / 60
            if idade < 0 or idade > MIN:
                continue
            link, titulo = loc.group(1).strip(), t.group(1).strip()
            if '/sao-paulo/' in link or '/sports/' in link: continue
            nt = norm(titulo + ' ' + link.replace('-', ' '))
            if any(f in nt for f in FORA):
                continue
            pts = sum(2 for q in QUENTE if q in nt) + sum(3 for n in NOSSO if n in nt)
            sl = 'santa luzia' in nt
            if pts < 4 and not sl:
                continue
            if link in links:
                continue
            ntit = norm(titulo)
            if any(SequenceMatcher(None, ntit, x).ratio() > 0.72 for x in tit):
                continue
            out.append(dict(fonte=nome, minutos=int(idade), pontos=pts + (10 if sl else 0), titulo=titulo, link=link))
    out.sort(key=lambda x: (-x['pontos'], x['minutos']))
    if not out:
        print('PLANTÃO: nada quente novo nos últimos', MIN, 'min')
    for x in out[:12]:
        print(f"PLANTÃO [{x['minutos']} min | {x['fonte']} | pts {x['pontos']}] {x['titulo']} -> {x['link']}")

main()
