import React from 'react';
import {AbsoluteFill, Img, OffthreadVideo, Sequence, staticFile, useCurrentFrame} from 'remotion';
import PAL from './den_pal.json';

// "Como funciona a denúncia do Portal ONE News" — Israel no estúdio + tela das denúncias. Sem cortes.
const FPS = 30;
export const DC_VID = 103.3;
export const DC_FIM = 4.6;
export const DC_DUR = DC_VID + 3.2 + DC_FIM;
const TELA: [number, number] = [37.35, 66.75];
const NV = '#0C1E4A', AZ = '#1A449D', CL = '#7FB0FF', DO = '#F5B04A', BR = '#FFFFFF';
const cl = (x: number) => Math.max(0, Math.min(1, x));
const seg = (t: number, a: number, b: number) => cl((t - a) / (b - a));
const ease = (x: number) => 1 - Math.pow(1 - x, 3);
const io = (x: number) => (x < 0.5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2);
const naTela = (t: number) => t >= TELA[0] && t < TELA[1];

const Fonts = () => <style>{`
@font-face{font-family:M;src:url(${staticFile('fonts/montserrat-latin-900-normal.woff2')});font-weight:900}
@font-face{font-family:M;src:url(${staticFile('fonts/montserrat-latin-800-normal.woff2')});font-weight:800}
@font-face{font-family:S;src:url(${staticFile('fonts/sora-latin-600-normal.woff2')});font-weight:600}
@font-face{font-family:S;src:url(${staticFile('fonts/sora-latin-700-normal.woff2')});font-weight:700}
@font-face{font-family:J;src:url(${staticFile('fonts/jetbrains-mono-latin-700-normal.woff2')});font-weight:700}`}</style>;

// zoom no rosto: lento no começo e "punch" na frase principal
const zoom = (t: number) => {
  if (t < 10) return 1 + 0.04 * io(seg(t, 0, 9.8));
  if (t < 10.6) return 1.04 - 0.04 * io(seg(t, 10, 10.6));
  if (t >= 66.75 && t < 73.3) return 1 + 0.05 * ease(seg(t, 66.75, 67.2)) - 0.05 * io(seg(t, 72.9, 73.3));
  if (t >= 97.1 && t < DC_VID) return 1 + 0.04 * io(seg(t, 97.1, 103));
  return 1;
};

// títulos no espaço acima da cabeça (nunca sobre o rosto)
const TIT: {a: number; b: number; rot: string; l: [string, string]; d?: number}[] = [
  {a: 0.15, b: 4.95, rot: 'PERGUNTA DE LEITOR', l: ['QUERO DENUNCIAR SEM', 'SER IDENTIFICADO'], d: 1},
  {a: 5.1, b: 9.9, rot: 'A DÚVIDA DE MUITA GENTE', l: ['VOCÊS CONSEGUEM VER', 'QUEM MANDOU?'], d: 1},
  {a: 17.7, b: 23.4, rot: 'ANTES DE IR AO AR', l: ['TODA DENÚNCIA PASSA', 'POR APURAÇÃO RIGOROSA'], d: 1},
  {a: 23.45, b: 31.5, rot: 'O OUTRO LADO É OUVIDO', l: ['E-MAIL E WHATSAPP', 'PARA O RESPONSÁVEL'], d: 1},
  {a: 31.7, b: 37.3, rot: 'NA PRÁTICA', l: ['VEJA A NOSSA TELA', 'DE DENÚNCIAS'], d: 1},
  {a: 66.75, b: 73.2, rot: 'DENÚNCIA ANÔNIMA', l: ['NÓS NÃO VAMOS SABER', 'QUEM VOCÊ É'], d: 1},
  {a: 73.25, b: 81.2, rot: 'SEM NOME NO APLICATIVO', l: ['NÃO TEM COMO DESCOBRIR', 'DE ONDE VEIO'], d: 1},
  {a: 83.4, b: 88.6, rot: 'INFORMAÇÃO VERDADEIRA', l: ['APURAMOS E A DENÚNCIA', 'VAI PRO AR NA HORA'], d: 1},
  {a: 88.65, b: 96.95, rot: 'INFORMAÇÃO FALSA', l: ['NÃO É VERDADE?', 'VAI PARA A LIXEIRA'], d: 1},
  {a: 97.1, b: DC_VID, rot: 'PORTALONENEWS.COM.BR/DENUNCIA', l: ['MANDE A SUA DENÚNCIA', 'E TENHA VOZ'], d: 1},
];
const Titulo: React.FC<{t: number}> = ({t}) => {
  const x = TIT.find(v => t >= v.a && t < v.b); if (!x) return null;
  const k = ease(seg(t, x.a, x.a + 0.35)), o = 1 - seg(t, x.b - 0.25, x.b);
  return <div style={{position: 'absolute', top: 222, left: 120, right: 180, display: 'flex', flexDirection: 'column', alignItems: 'center', opacity: o}}>
    <div style={{fontFamily: 'M', fontWeight: 800, fontSize: 24, letterSpacing: '0.06em', color: CL, textTransform: 'uppercase', marginBottom: 8, textShadow: '0 2px 10px rgba(0,0,0,.9)', opacity: k}}>{x.rot}</div>
    <div style={{background: BR, borderLeft: `10px solid ${AZ}`, padding: '12px 26px 12px 22px', clipPath: `inset(0 ${(1 - k) * 100}% 0 0)`, boxShadow: '0 10px 30px rgba(0,0,0,.45)'}}>
      {x.l.map((s, i) => <div key={i} style={{fontFamily: 'M', fontWeight: 800, fontSize: 44, lineHeight: 1.12, letterSpacing: '-0.015em', color: NV, whiteSpace: 'nowrap', textAlign: 'center'}}>{s}</div>)}
    </div>
  </div>;
};

// crédito do repórter (tarja de TV), acima da legenda, longe do rosto
const CRED: [number, number][] = [[10.1, 16.6], [83.4, 88.6]];
const Credito: React.FC<{t: number}> = ({t}) => {
  const c = CRED.find(([a, b]) => t >= a && t < b); if (!c) return null;
  const k = ease(seg(t, c[0], c[0] + 0.4)), o = 1 - seg(t, c[1] - 0.3, c[1]);
  return <div style={{position: 'absolute', left: 120, top: 1268, opacity: o}}>
    <div style={{background: NV, display: 'inline-block', padding: '6px 16px', fontFamily: 'M', fontWeight: 800, fontSize: 22, letterSpacing: '0.08em', color: CL, clipPath: `inset(0 ${(1 - k) * 100}% 0 0)`}}>PORTAL ONE NEWS</div>
    <div style={{background: BR, borderLeft: `10px solid ${AZ}`, padding: '10px 22px', clipPath: `inset(0 ${(1 - k) * 100}% 0 0)`, boxShadow: '0 10px 30px rgba(0,0,0,.45)'}}>
      <div style={{fontFamily: 'M', fontWeight: 900, fontSize: 40, color: NV, lineHeight: 1.05}}>ISRAEL FERNANDES</div>
      <div style={{fontFamily: 'M', fontWeight: 800, fontSize: 24, color: AZ, marginTop: 4}}>Jornalista</div>
    </div>
  </div>;
};

// legenda karaokê, pequena e baixa (abaixo do logo do microfone)
const Legenda: React.FC<{t: number}> = ({t}) => {
  if (naTela(t)) return null;
  const P = PAL as [number, number, string][];
  const grupos: [number, number][] = []; let g0 = 0;
  for (let i = 0; i < P.length; i++) {
    const fim = /[.,?!]$/.test(P[i][2]) || i - g0 >= 3 || i === P.length - 1 || P[i + 1][0] - P[i][1] > 0.45;
    if (fim) {grupos.push([g0, i]); g0 = i + 1;}
  }
  const gi = grupos.find(([a, b]) => t >= P[a][0] - 0.05 && t < Math.min(P[b][1] + 0.3, (P[b + 1]?.[0] ?? 999) - 0.05));
  if (!gi) return null;
  const g = P.slice(gi[0], gi[1] + 1);
  return <div style={{position: 'absolute', left: 140, right: 200, top: 1452, textAlign: 'center', fontFamily: 'S', fontWeight: 700, fontSize: 44, lineHeight: 1.2, color: BR, textShadow: '0 3px 14px rgba(0,0,0,.95), 0 0 4px rgba(0,0,0,.8)'}}>
    {g.map((p, k) => <span key={k} style={{color: t >= p[0] && t < p[1] + 0.05 ? DO : BR}}>{p[2]} </span>)}
  </div>;
};

// logo do Portal no topo (só nas partes em que ele fala)
const Topo: React.FC<{t: number}> = ({t}) => {
  if (naTela(t)) return null;
  const k = ease(seg(t, 0, 0.5)) * (t > TELA[1] ? ease(seg(t, TELA[1], TELA[1] + 0.4)) : 1) * (1 - seg(t, TELA[0] - 0.2, TELA[0]));
  return <div style={{position: 'absolute', top: 138, left: 0, right: 0, display: 'flex', justifyContent: 'center', opacity: k}}>
    <Img src={staticFile('logo/full.png')} style={{height: 54, filter: 'drop-shadow(0 3px 10px rgba(0,0,0,.7))'}} />
  </div>;
};

// círculo "a lápis" na tela das denúncias, no momento da fala
const CIR: {a: number; b: number; x: number; y: number; rx: number; ry: number; s: number}[] = [
  {a: 40.6, b: 43.6, x: 392, y: 1060, rx: 100, ry: 56, s: 1},
  {a: 44.3, b: 47.0, x: 262, y: 698, rx: 92, ry: 66, s: 2},
  {a: 48.42, b: 49.6, x: 470, y: 688, rx: 340, ry: 150, s: 3},
  {a: 49.68, b: 53.3, x: 470, y: 1430, rx: 340, ry: 200, s: 4},
  {a: 53.84, b: 56.5, x: 942, y: 612, rx: 118, ry: 440, s: 5},
  {a: 56.62, b: 60.9, x: 232, y: 242, rx: 104, ry: 44, s: 6},
  {a: 61.0, b: 63.1, x: 552, y: 245, rx: 108, ry: 44, s: 7},
  {a: 63.16, b: 64.4, x: 318, y: 486, rx: 175, ry: 50, s: 8},
  {a: 64.42, b: 66.6, x: 272, y: 1078, rx: 112, ry: 132, s: 9},
];
const rnd = (n: number) => {const x = Math.sin(n * 127.1) * 43758.5453; return x - Math.floor(x);};
const Lapis: React.FC<{t: number}> = ({t}) => {
  const c = CIR.find(v => t >= v.a && t < v.b); if (!c) return null;
  const N = 60, voltas = 1.12, pts: string[] = [];
  const a0 = -2.2 + rnd(c.s) * 0.6;
  for (let i = 0; i <= N; i++) {
    const u = i / N, ang = a0 + u * voltas * 2 * Math.PI;
    const w = 1 + 0.035 * Math.sin(u * 9 + c.s) + 0.02 * Math.sin(u * 23 + c.s * 3) + (u > 0.9 ? (u - 0.9) * 0.5 : 0);
    pts.push(`${(c.x + Math.cos(ang) * c.rx * w).toFixed(1)},${(c.y + Math.sin(ang) * c.ry * w).toFixed(1)}`);
  }
  const d = 'M' + pts.join(' L');
  const L = 2 * Math.PI * Math.sqrt((c.rx * c.rx + c.ry * c.ry) / 2) * voltas * 1.05;
  const k = io(seg(t, c.a, c.a + 0.55)), o = 1 - seg(t, c.b - 0.3, c.b);
  return <svg width={1080} height={1920} style={{position: 'absolute', inset: 0, opacity: o}}>
    <path d={d} fill="none" stroke="#1F5BFF" strokeWidth={8} strokeLinecap="round" strokeLinejoin="round" strokeDasharray={L} strokeDashoffset={L * (1 - k)} style={{filter: 'drop-shadow(0 2px 3px rgba(0,0,0,.25))'}} />
  </svg>;
};

const AZ1 = '#022078', AZ2 = '#0B2FA8', ML = 100, MR = 170;
const TJ: {a: number; b: number; chip: string; tit: string}[] = [
  {a: 0.2, b: 37.3, chip: 'DENÚNCIAS', tit: 'Denúncia anônima: o Portal sabe quem mandou?'},
  {a: 17.74, b: 37.3, chip: 'APURAÇÃO', tit: 'Toda denúncia passa por apuração antes de ir ao ar'},
  {a: 23.46, b: 37.3, chip: 'OUTRO LADO', tit: 'Responsáveis são procurados por e‑mail e WhatsApp'},
  {a: 31.74, b: 37.3, chip: 'NA PRÁTICA', tit: 'Veja a tela que recebe as denúncias do Portal'},
  {a: 66.8, b: DC_VID, chip: 'ANONIMATO', tit: 'Denúncia sem nome não tem como ser identificada'},
  {a: 81.3, b: DC_VID, chip: 'APURAÇÃO', tit: 'Informação confirmada vai ao ar; a falsa vai para a lixeira'},
  {a: 97.14, b: DC_VID, chip: 'PARTICIPE', tit: 'Mande sua denúncia: portalonenews.com.br/denuncia'},
];
const Tarja: React.FC<{t: number}> = ({t}) => {
  let c = null as any; for (const x of TJ) if (t >= x.a && t < x.b) c = x; if (!c) return null;
  const lt = t - c.a;
  const w = ease(seg(lt, 0.1, 0.45)), w2 = ease(seg(lt, 0.25, 0.65));
  const n = Math.floor(Math.max(0, lt - 0.3) * 40);
  return <div style={{position: 'absolute', left: ML, right: MR, top: 1270}}>
    <div style={{display: 'flex', clipPath: `inset(0 ${100 - w * 100}% 0 0)`}}>
      <div style={{background: CL, color: AZ1, fontFamily: 'M', fontWeight: 900, fontSize: 28, letterSpacing: '0.08em', padding: '8px 18px'}}>{c.chip}</div>
      <div style={{background: AZ1, color: '#fff', fontFamily: 'M', fontWeight: 900, fontSize: 28, letterSpacing: '-0.01em', padding: '8px 16px'}}>Portal <span style={{color: CL, fontWeight: 800}}>one news</span></div>
    </div>
    <div style={{background: '#fff', padding: '20px 26px 22px', borderLeft: `12px solid ${AZ2}`, boxShadow: '0 18px 40px rgba(0,0,0,.35)', clipPath: `inset(0 ${100 - w2 * 100}% 0 0)`}}>
      <div style={{fontFamily: 'M', fontWeight: 800, fontSize: 40, lineHeight: 1.15, color: AZ1, letterSpacing: '-0.015em', minHeight: 92}}>{c.tit.slice(0, n)}</div>
    </div>
  </div>;
};
const Nome: React.FC<{t: number; a: number; b: number}> = ({t, a, b}) => {
  const w = ease(seg(t, a, a + 0.4)) * (1 - ease(seg(t, b - 0.4, b))); if (w <= 0) return null;
  return <div style={{position: 'absolute', left: ML, top: 1105, clipPath: `inset(0 ${100 - w * 100}% 0 0)`}}>
    <div style={{background: AZ1, color: '#fff', fontFamily: 'M', fontWeight: 900, fontSize: 38, padding: '10px 22px 8px', letterSpacing: '-0.01em'}}>ISRAEL FERNANDES</div>
    <div style={{display: 'inline-block', background: '#fff', color: AZ1, fontFamily: 'M', fontWeight: 800, fontSize: 26, padding: '6px 22px'}}>Jornalista · Portal ONE News</div>
  </div>;
};
const ROT: [number, number, string][] = [[37.5, 48.3, 'TELA DE DENÚNCIAS DO PORTAL ONE NEWS'], [48.4, 56.5, 'COMO A DENÚNCIA CHEGA AO PORTAL']];
const Rotulo: React.FC<{t: number}> = ({t}) => {
  const r = ROT.find(([a, b]) => t >= a && t < b); if (!r) return null;
  const w = ease(seg(t, r[0], r[0] + 0.3)) * (1 - ease(seg(t, r[1] - 0.25, r[1])));
  return <div style={{position: 'absolute', left: ML, top: 205, clipPath: `inset(0 ${100 - w * 100}% 0 0)`, background: 'rgba(2,12,48,.88)', padding: '10px 18px', fontFamily: 'M', fontWeight: 800, fontSize: 26, color: '#fff', letterSpacing: '0.06em'}}>{r[2]}</div>;
};
const FIMC = 3.2;
const Fim: React.FC<{lt: number}> = ({lt}) => {
  const a = ease(seg(lt, 0.1, 0.5)), b = ease(seg(lt, 0.4, 0.9)), c = ease(seg(lt, 0.9, 1.3));
  return <AbsoluteFill style={{alignItems: 'center', justifyContent: 'center', background: 'radial-gradient(circle at 50% 45%, #1A449D, #022078 60%, #010c30)'}}>
    <Img src={staticFile('logo/full.png')} style={{width: 620, opacity: a}} />
    <div style={{marginTop: 50, fontFamily: 'M', fontWeight: 800, fontSize: 40, color: '#fff', letterSpacing: '0.04em', opacity: b}}>portalonenews.com.br</div>
    <div style={{marginTop: 34, background: '#fff', color: AZ1, fontFamily: 'M', fontWeight: 900, fontSize: 40, padding: '14px 30px', clipPath: `inset(0 ${100 - c * 100}% 0 0)`}}>SIGA E ATIVE AS NOTIFICAÇÕES</div>
  </AbsoluteFill>;
};

export const DenunciaComo: React.FC = () => {
  const f = useCurrentFrame(); const t = f / FPS;
  if (t >= DC_VID + FIMC) return <AbsoluteFill style={{background: '#000'}}><Sequence from={Math.round((DC_VID + FIMC) * FPS)} layout="none"><OffthreadVideo src={staticFile('fim-one.mp4')} muted style={{width: 1080, height: 1920}} /></Sequence></AbsoluteFill>;
  if (t >= DC_VID) return <AbsoluteFill><Fonts /><Fim lt={t - DC_VID} /></AbsoluteFill>;
  const tela = naTela(t);
  return <AbsoluteFill style={{background: '#000', overflow: 'hidden'}}>
    <Fonts />
    <OffthreadVideo src={staticFile('den_base.mp4')} muted style={{width: 1080, height: 1920}} />
    {!tela ? <>
      <div style={{position: 'absolute', left: 0, right: 0, top: 0, height: 420, background: 'linear-gradient(rgba(0,0,0,.45),rgba(0,0,0,0))'}} />
      <div style={{position: 'absolute', left: 0, right: 0, top: 1040, bottom: 0, background: 'linear-gradient(rgba(0,0,0,0),rgba(0,0,0,.6) 45%,rgba(0,0,0,.6))'}} />
      <div style={{position: 'absolute', right: MR - 40, top: 200}}><Img src={staticFile('logo/full.png')} style={{width: 210, opacity: 0.95, filter: 'drop-shadow(0 4px 12px rgba(0,0,0,.6))'}} /></div>
      <Nome t={t} a={10.1} b={16.6} />
      <Tarja t={t} />
      <div style={{position: 'absolute', left: ML, top: 1500, fontFamily: 'M', fontWeight: 800, fontSize: 24, color: 'rgba(255,255,255,.8)', letterSpacing: '0.06em'}}>PORTALONENEWS.COM.BR</div>
    </> : <Rotulo t={t} />}
    <Lapis t={t} />
  </AbsoluteFill>;
};
