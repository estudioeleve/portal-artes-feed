#!/usr/bin/env python3
"""Trava entre robôs para NADA sair 2 vezes no Instagram (Israel, 11/12/2026: "notícias e denúncias sendo publicadas 2 vezes").

Vários robôs rodam ao mesmo tempo em máquinas diferentes. A única coisa que todos veem igual é o GitHub,
e um push só entra se ninguém empurrou antes. Então quem consegue fazer o push da trava é o dono.

uso:
  python3 robo/trava.py pegar <nome> [--minutos N]   -> sai 0 = é seu, pode postar | sai 1 = outro robô já pegou ou já foi postado: NÃO poste
  python3 robo/trava.py soltar <nome>                -> libera (só se a postagem deu erro e não saiu)
  nomes: denuncia-<id>, noticia-<id do lote>, rodada-noticias (a rodada de notícias inteira)
Arquivo: dados/travas.json  {nome: {"quem": sessão, "desde": epoch}}. Padrão: vale 180 min (rodada-noticias: use --minutos 55).
Para denúncia também confere dados/denuncias_postadas.json; para notícia, o robo/repetido.py.
"""
import json, os, subprocess, sys, time, random

B = os.path.dirname(os.path.abspath(__file__)); R = os.path.dirname(B)
ARQ = f'{R}/dados/travas.json'
EU = os.environ.get('CLAUDE_SESSION_ID') or f'robo-{os.getpid()}-{random.randint(1000,9999)}'


def git(*a, ok=False):
    r = subprocess.run(['git', '-C', R, *a], capture_output=True, text=True)
    if not ok and r.returncode != 0:
        raise RuntimeError(r.stderr.strip()[-300:])
    return r


def ler():
    try:
        return json.load(open(ARQ))
    except Exception:
        return {}


def ja_postado(nome):
    if nome.startswith('denuncia-'):
        try:
            feitas = {str(x) for x in json.load(open(f'{R}/dados/denuncias_postadas.json'))}
        except Exception:
            feitas = set()
        return nome.split('-', 1)[1] in feitas
    if nome.startswith('noticia-'):
        r = subprocess.run([sys.executable, f'{B}/repetido.py', nome.split('-', 1)[1]], capture_output=True, text=True)
        return r.returncode == 1
    return False


def pegar(nome, minutos):
    for tent in range(6):
        git('pull', '-q', '--rebase', '--autostash', 'origin', 'main', ok=True)
        if ja_postado(nome):
            print('JA POSTADO:', nome, '- não poste'); return 1
        t = ler(); agora = time.time()
        # limpa travas vencidas
        t = {k: v for k, v in t.items() if agora - v.get('desde', 0) < v.get('min', 180) * 60}
        if nome in t and t[nome].get('quem') != EU:
            print('OCUPADO:', nome, 'pego por outro robô há', int((agora - t[nome]['desde']) / 60), 'min - não poste'); return 1
        t[nome] = {'quem': EU, 'desde': agora, 'min': minutos}
        json.dump(t, open(ARQ, 'w'), ensure_ascii=False, indent=1)
        git('add', ARQ)
        git('commit', '-q', '-m', f'trava: {nome}', ok=True)
        if git('push', '-q', 'origin', 'HEAD:main', ok=True).returncode == 0:
            print('PEGUEI:', nome, '- pode postar'); return 0
        # outro robô empurrou antes: desfaz meu commit e confere de novo
        # (nunca usa reset --hard: não pode apagar o trabalho da rodada)
        git('reset', '-q', '--soft', 'HEAD~1', ok=True)
        git('restore', '--staged', ARQ, ok=True)
        git('checkout', 'HEAD', '--', ARQ, ok=True)
        time.sleep(random.uniform(2, 6))
    print('ERRO: não consegui gravar a trava de', nome, '- não poste agora (tente na próxima rodada)'); return 1


def soltar(nome):
    git('pull', '-q', '--rebase', '--autostash', 'origin', 'main', ok=True)
    t = ler(); t.pop(nome, None)
    json.dump(t, open(ARQ, 'w'), ensure_ascii=False, indent=1)
    git('add', ARQ); git('commit', '-q', '-m', f'trava solta: {nome}', ok=True)
    git('push', '-q', 'origin', 'HEAD:main', ok=True)
    print('SOLTEI:', nome); return 0


if __name__ == '__main__':
    a = sys.argv[1:]
    if len(a) >= 2 and a[0] == 'pegar':
        m = int(a[a.index('--minutos') + 1]) if '--minutos' in a else 180
        sys.exit(pegar(a[1], m))
    if len(a) >= 2 and a[0] == 'soltar':
        sys.exit(soltar(a[1]))
    print(__doc__); sys.exit(2)
