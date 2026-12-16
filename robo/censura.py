"""Tratamento de foto e vídeo de denúncia antes de publicar (Israel, 06/12/2026).

Regras:
  - PLACAS de veículos sempre tapadas (foto e vídeo).
  - PALAVRÃO no áudio sempre coberto por um bipe (vídeo).
  - PESSOAS cometendo algo (infração, briga, crime, xingamento): rosto preservado (--rostos).
  - Quando o Israel pedir para desfocar a imagem toda: --tudo (desfoque médio, dá para entender a cena
    sem reconhecer ninguém). --voz deixa as vozes mais graves para não reconhecer quem fala.

Uso:
  python3 robo/censura.py foto  ENTRADA.jpg SAIDA.jpg  [--rostos] [--tudo] [--caixa x,y,w,h ...]
  python3 robo/censura.py video ENTRADA.mp4 SAIDA.mp4  [--rostos] [--tudo] [--voz] [--sem-bipe] [--caixa x,y,w,h ...]
Depois de rodar, ABRA a saída (Read numa foto / em quadros do vídeo) e confira se toda placa e todo rosto
pedido ficaram tapados. Se sobrou algo, rode de novo com --caixa x,y,w,h (em pixels da imagem original) para
tapar na mão. A última linha diz "OK ..." com o que foi tapado.

Instala sozinho na primeira vez: ultralytics, easyocr, faster-whisper (pip, sem custo).
"""
import sys, os, re, json, subprocess, argparse, tempfile, shutil

def instalar():
    falta = []
    for mod, pkg in (('ultralytics', 'ultralytics'), ('easyocr', 'easyocr'), ('faster_whisper', 'faster-whisper'), ('cv2', 'opencv-python-headless')):
        try: __import__(mod)
        except Exception: falta.append(pkg)
    if falta:
        subprocess.run([sys.executable, '-m', 'pip', 'install', '-q', '--break-system-packages'] + falta, check=False)

instalar()
import cv2, numpy as np

VEIC = {2, 3, 5, 7}  # carro, moto, ônibus, caminhão (COCO)
PALAVROES = r'(porra|caralho|car[aá]i|merda|puta|puto|putaria|foda|fod[ae]r|fud[ae]r|fodid[oa]|fudid[oa]|cacete|buceta|boceta|cu|arrombad[oa]|desgraçad[oa]|vagabund[oa]|viad[oa]|bosta|pau no cu|filh[oa] da puta|fdp|vsf|pqp|krl|piranha|corno|otári[oa])'
RX = re.compile(r'^' + PALAVROES + r'$', re.I)

_yolo = None; _ocr = None
def yolo():
    global _yolo
    if _yolo is None:
        from ultralytics import YOLO
        _yolo = YOLO('yolov8s.pt')
    return _yolo
def ocr():
    global _ocr
    if _ocr is None:
        import easyocr
        _ocr = easyocr.Reader(['pt', 'en'], gpu=False, verbose=False)
    return _ocr

def detectar(img, rostos, placas=True, imgsz=1280, usar_ocr=True, faixa_placa=False):
    """Devolve caixas (x0,y0,x1,y1) a tapar: placas e, se pedido, cabeças.
    faixa_placa (16/12/2026): tapa também a faixa de baixo de cada veículo, onde fica a placa,
    mesmo quando o OCR não acha o texto (carro andando, cortado na borda, placa de lado)."""
    H, W = img.shape[:2]
    r = yolo()(img, verbose=False, conf=0.25, imgsz=imgsz)[0]
    veic, pess = [], []
    for b, c in zip(r.boxes.xyxy.cpu().numpy(), r.boxes.cls.cpu().numpy()):
        if int(c) in VEIC: veic.append(b)
        elif int(c) == 0: pess.append(b)
    out = []
    if placas and faixa_placa:
        for vx0, vy0, vx1, vy1 in veic:
            w, h = vx1 - vx0, vy1 - vy0
            out.append((vx0 + 0.12 * w, vy0 + 0.55 * h, vx1 - 0.12 * w, vy1 + 0.04 * h))
    if placas and veic and usar_ocr:
        esc = 1.0
        if max(H, W) > 1600: esc = 1600 / max(H, W)
        peq = cv2.resize(img, (int(W * esc), int(H * esc))) if esc < 1 else img
        hz, _ = ocr().detect(peq, min_size=8, text_threshold=0.5, low_text=0.3)
        for t in (hz[0] if hz else []):
            x0, x1, y0, y1 = [v / esc for v in t]
            w, h = x1 - x0, y1 - y0
            if h <= 0 or not (1.2 <= w / h <= 7.5): continue
            cx, cy = (x0 + x1) / 2, (y0 + y1) / 2
            for vx0, vy0, vx1, vy1 in veic:
                if vx0 <= cx <= vx1 and vy0 + 0.25 * (vy1 - vy0) <= cy <= vy1 and w < 0.6 * (vx1 - vx0):
                    out.append((x0 - 0.3 * w, y0 - 0.5 * h, x1 + 0.3 * w, y1 + 0.5 * h)); break
    if rostos:
        for x0, y0, x1, y1 in pess:
            h, w = y1 - y0, x1 - x0
            cx = (x0 + x1) / 2; hh = max(0.22 * h, 0.5 * w if h < 1.6 * w else 0.22 * h)
            ww = max(0.75 * w, hh * 0.8)
            out.append((cx - ww / 2, y0 - 0.03 * h, cx + ww / 2, y0 + hh))
    return [(max(0, int(a)), max(0, int(b)), min(W, int(c)), min(H, int(d))) for a, b, c, d in out]

def tapar(img, caixas):
    for x0, y0, x1, y1 in caixas:
        if x1 - x0 < 3 or y1 - y0 < 3: continue
        roi = img[y0:y1, x0:x1]
        k = max(8, min(x1 - x0, y1 - y0) // 3)
        peq = cv2.resize(roi, (max(1, (x1 - x0) // k), max(1, (y1 - y0) // k)), interpolation=cv2.INTER_AREA)
        img[y0:y1, x0:x1] = cv2.GaussianBlur(cv2.resize(peq, (x1 - x0, y1 - y0), interpolation=cv2.INTER_NEAREST), (0, 0), 2)
    return img

def borrar_tudo(img):
    s = 11 * img.shape[1] / 720
    return cv2.GaussianBlur(img, (0, 0), s)

def manuais(lst):
    out = []
    for c in lst or []:
        x, y, w, h = [int(float(v)) for v in c.split(',')]
        out.append((x, y, x + w, y + h))
    return out

def foto(a):
    img = cv2.imread(a.entrada)
    if img is None: sys.exit('ERRO não li a imagem')
    cx = detectar(img, a.rostos) + manuais(a.caixa)
    img = tapar(img, cx)
    if a.tudo: img = borrar_tudo(img)
    cv2.imwrite(a.saida, img, [cv2.IMWRITE_JPEG_QUALITY, 92])
    print(f'OK foto: {len(cx)} área(s) tapada(s){" + imagem toda desfocada" if a.tudo else ""} -> {a.saida}')

def palavroes(wav):
    from faster_whisper import WhisperModel
    m = WhisperModel('small', device='cpu', compute_type='int8')
    import wave
    w0 = wave.open(wav); aud = np.frombuffer(w0.readframes(w0.getnframes()), np.int16).astype(np.float32) / 32768
    segs, _ = m.transcribe(aud, language='pt', word_timestamps=True, vad_filter=False)
    ws = [w for s in segs for w in (s.words or [])]
    achados = []
    for i, w in enumerate(ws):
        t = re.sub(r'[^\wáéíóúâêôãõç]', '', w.word.lower())
        dois = (t + ' ' + re.sub(r'[^\wáéíóúâêôãõç]', '', ws[i + 1].word.lower())) if i + 1 < len(ws) else ''
        if RX.match(t) or (dois and RX.match(dois)):
            fim = ws[i + 1].end if dois and RX.match(dois) and not RX.match(t) else w.end
            achados.append((max(0, w.start - 0.05), fim + 0.05, w.word.strip()))
    return achados

def video(a):
    tmp = tempfile.mkdtemp()
    cap = cv2.VideoCapture(a.entrada)
    fps = cap.get(cv2.CAP_PROP_FPS) or 30
    W = int(cap.get(cv2.CAP_PROP_FRAME_WIDTH)); H = int(cap.get(cv2.CAP_PROP_FRAME_HEIGHT))
    ok, fr = cap.read()
    if not ok: sys.exit('ERRO não li o vídeo')
    H, W = fr.shape[:2]
    vw = cv2.VideoWriter(f'{tmp}/v.mp4', cv2.VideoWriter_fourcc(*'mp4v'), fps, (W, H))
    man = manuais(a.caixa); vivas = []; n = 0; total = 0
    # 16/12/2026: placas escaparam com 2 checagens/s. Agora: veículos/rostos ~4x por segundo
    # (YOLO é rápido), OCR da placa 2x por segundo, faixa da placa em todo veículo e caixas com folga.
    passo = max(1, int(round(fps / 4)))
    passo_ocr = max(1, int(round(fps / 2)))
    def folga(c, f=0.15):
        x0, y0, x1, y1 = c; dx, dy = (x1 - x0) * f, (y1 - y0) * f
        return (max(0, int(x0 - dx)), max(0, int(y0 - dy)), min(W, int(x1 + dx)), min(H, int(y1 + dy)))
    while ok:
        if n % passo == 0:
            novas = [folga(c) for c in detectar(fr, a.rostos, imgsz=640, usar_ocr=(n % passo_ocr == 0), faixa_placa=True)]
            total += len(novas)
            vivas = [(c, n) for c in novas] + [(c, t) for c, t in vivas if n - t <= 3 * passo]
        cx = [c for c, _ in vivas] + man
        fr = tapar(fr, cx)
        if a.tudo: fr = borrar_tudo(fr)
        vw.write(fr); n += 1
        ok, fr = cap.read()
    vw.release()
    # áudio
    tem_audio = subprocess.run(['ffprobe', '-v', 'error', '-select_streams', 'a', '-show_entries', 'stream=index', '-of', 'csv=p=0', a.entrada], capture_output=True, text=True).stdout.strip() != ''
    bipes = []
    if tem_audio:
        subprocess.run(['ffmpeg', '-v', 'error', '-y', '-i', a.entrada, '-ac', '1', '-ar', '16000', f'{tmp}/a.wav'], check=True)
        if not a.sem_bipe: bipes = palavroes(f'{tmp}/a.wav')
        filtros = []
        if a.voz: filtros.append('asetrate=44100*0.84,aresample=44100,atempo=1.1905')
        else: filtros.append('aresample=44100')
        if bipes:
            mute = '+'.join(f'between(t,{s:.2f},{e:.2f})' for s, e, _ in bipes)
            filtros.append(f"volume=enable='{mute}':volume=0")
        af = ','.join(filtros)
        if bipes:
            beep = '+'.join(f'between(t,{s:.2f},{e:.2f})' for s, e, _ in bipes)
            fc = f"[0:a]{af}[voz];sine=f=1000:r=44100,volume=0.35,aformat=channel_layouts=mono,volume=enable='not({beep})':volume=0[b];[voz][b]amix=inputs=2:duration=first:normalize=0[a]"
            subprocess.run(['ffmpeg', '-v', 'error', '-y', '-i', a.entrada, '-filter_complex', fc, '-map', '[a]', '-c:a', 'aac', '-b:a', '160k', f'{tmp}/a.m4a'], check=True)
        else:
            subprocess.run(['ffmpeg', '-v', 'error', '-y', '-i', a.entrada, '-vn', '-af', af, '-c:a', 'aac', '-b:a', '160k', f'{tmp}/a.m4a'], check=True)
        subprocess.run(['ffmpeg', '-v', 'error', '-y', '-i', f'{tmp}/v.mp4', '-i', f'{tmp}/a.m4a', '-map', '0:v', '-map', '1:a', '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '19', '-pix_fmt', 'yuv420p', '-c:a', 'copy', '-shortest', '-movflags', '+faststart', a.saida], check=True)
    else:
        subprocess.run(['ffmpeg', '-v', 'error', '-y', '-i', f'{tmp}/v.mp4', '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '19', '-pix_fmt', 'yuv420p', '-movflags', '+faststart', a.saida], check=True)
    shutil.rmtree(tmp, ignore_errors=True)
    print(f'OK vídeo: {total} área(s) tapada(s) nas checagens | {len(bipes)} palavrão(ões) com bipe: {", ".join(b[2] for b in bipes) or "-"}'
          f'{" | imagem toda desfocada" if a.tudo else ""}{" | voz alterada" if a.voz else ""} -> {a.saida}')

if __name__ == '__main__':
    p = argparse.ArgumentParser()
    p.add_argument('tipo', choices=['foto', 'video'])
    p.add_argument('entrada'); p.add_argument('saida')
    p.add_argument('--rostos', action='store_true')
    p.add_argument('--tudo', action='store_true')
    p.add_argument('--voz', action='store_true')
    p.add_argument('--sem-bipe', action='store_true')
    p.add_argument('--caixa', action='append')
    a = p.parse_args()
    foto(a) if a.tipo == 'foto' else video(a)
