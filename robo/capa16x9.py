"""Corta uma foto/print na horizontal 16:9 (1280x720) para o site, mantendo o assunto principal.
uso: python3 robo/capa16x9.py entrada.jpg saida.jpg [--foco X,Y]
  X,Y = ponto do assunto principal na foto, de 0 a 1 (0,0 = canto de cima à esquerda).
  Sem --foco: centro na horizontal; na vertical, 22% do topo em foto em pé (cabeça da pessoa), meio em foto deitada.
Sempre olhe a saída (Read) antes de usar: a cabeça e o assunto não podem ficar cortados."""
import sys
from PIL import Image

def _rostos(im):
    """Acha rostos (OpenCV) e devolve o centro do maior e o topo de todos, em fração da foto."""
    try:
        import cv2, numpy as np, os
        xml = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'modelo', 'haarcascade_frontalface_default.xml')
        cas = cv2.CascadeClassifier(xml)
        g = cv2.cvtColor(np.array(im), cv2.COLOR_RGB2GRAY)
        f = cas.detectMultiScale(g, 1.1, 6, minSize=(max(30, im.width // 25), max(30, im.width // 25)))
        if len(f) == 0: return None
        x, y, w, h = max(f, key=lambda r: r[2] * r[3])
        topo = min(r[1] for r in f)
        return ((x + w / 2) / im.width, (y + h / 2) / im.height, max(0, topo - h * 0.6) / im.height, h / im.height)
    except Exception:
        return None

def cortar(im, fx=None, fy=None, W=1280, H=720):
    """Israel, 21/12/2026: a foto OCUPA O QUADRO INTEIRO (sem margem, sem fundo desfocado) e NUNCA corta cabeça.
    O corte 16:9 é posicionado no rosto principal (detecção automática) com a cabeça inteira dentro;
    sem rosto: no "foco" do item ou no centro (foto em pé: terço de cima)."""
    im = im.convert('RGB'); w, h = im.size
    if w / h > W / H: cw, ch = round(h * W / H), h
    else: cw, ch = w, round(w * H / W)
    r = _rostos(im) if fx is None else None
    if r:
        cx, cy, topo, fh = r
        x = round(cx * w - cw / 2)
        if fh * h > ch * 0.45:                   # rosto grande (close): rosto inteiro no meio do quadro
            y = round(cy * h - ch / 2)
        else:
            y = round(topo * h - ch * 0.08)      # cabeça inteira, com um respiro em cima
            y = min(y, round(cy * h - ch * 0.30))  # rosto no terço de cima do quadro
    else:
        if fx is None: fx = 0.5
        if fy is None: fy = 0.30 if h > w else 0.5
        x = round(fx * w - cw / 2); y = round(fy * h - ch / 2)
    x = min(max(x, 0), w - cw); y = min(max(y, 0), h - ch)
    return im.crop((x, y, x + cw, y + ch)).resize((W, H), Image.LANCZOS)

if __name__ == '__main__':
    a = sys.argv[1:]; fx = fy = None
    if '--foco' in a:
        i = a.index('--foco'); fx, fy = (float(v) for v in a[i + 1].split(',')); del a[i:i + 2]
    cortar(Image.open(a[0]), fx, fy).save(a[1], quality=88)
    print('ok', a[1])
