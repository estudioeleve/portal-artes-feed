import React from 'react';
import {AbsoluteFill, Img, OffthreadVideo, Sequence, staticFile, useCurrentFrame} from 'remotion';

// Edição especial: comentário de Alexandre Nery (Portal Luziense)
const FPS = 30;
const AZ = '#022078', AZ2 = '#0B2FA8', CL = '#7FB0FF', VM = '#E01B1B', VD = '#13A35A';
const clamp = (x: number) => Math.max(0, Math.min(1, x));
const seg = (t: number, a: number, b: number) => clamp((t - a) / (b - a));
const ease = (x: number) => 1 - Math.pow(1 - x, 3);
const back = (x: number) => {const c = 1.6; return 1 + (c + 1) * Math.pow(x - 1, 3) + c * Math.pow(x - 1, 2);};
const ML = 100, MR = 170;
export const BASE = 151.67, CARD = 3.2, FIM = 4.6;
export const NERI_DUR = BASE + CARD + FIM;
const vis = (t: number, a: number, b: number, i = 0.4, o = 0.3) => ease(seg(t, a, a + i)) * (1 - ease(seg(t, b - o, b)));

const Fontes = () => <style>{`
@font-face{font-family:M;src:url(${staticFile('fonts/montserrat-latin-900-normal.woff2')});font-weight:900}
@font-face{font-family:M;src:url(${staticFile('fonts/montserrat-latin-800-normal.woff2')});font-weight:800}`}</style>;

type T = {a: number; b: number; chip: string; tit: string};
type N = {a: number; b: number; nome: string; cargo: string};
type R = {a: number; b: number; txt: string; ponto?: boolean};
const Tarja: React.FC<{c: T; t: number}> = ({c, t}) => {
  const lt = t - c.a;
  const w = ease(seg(lt, 0.1, 0.45)) * (1 - ease(seg(t, c.b - 0.3, c.b))), w2 = ease(seg(lt, 0.25, 0.65)) * (1 - ease(seg(t, c.b - 0.35, c.b - 0.05)));
  const n = Math.floor(Math.max(0, lt - 0.3) * 42);
  return <div style={{position: 'absolute', left: ML, right: MR, top: 1270}}>
    <div style={{display: 'flex', clipPath: `inset(0 ${100 - w * 100}% 0 0)`}}>
      <div style={{background: CL, color: AZ, fontFamily: 'M', fontWeight: 900, fontSize: 28, letterSpacing: '0.08em', padding: '8px 18px'}}>{c.chip}</div>
      <div style={{background: AZ, color: '#fff', fontFamily: 'M', fontWeight: 900, fontSize: 28, letterSpacing: '-0.01em', padding: '8px 16px'}}>Portal <span style={{color: CL, fontWeight: 800}}>luziense</span></div>
    </div>
    <div style={{background: '#fff', padding: '20px 26px 22px', borderLeft: `12px solid ${AZ2}`, boxShadow: '0 18px 40px rgba(0,0,0,.35)', clipPath: `inset(0 ${100 - w2 * 100}% 0 0)`}}>
      <div style={{fontFamily: 'M', fontWeight: 800, fontSize: 40, lineHeight: 1.15, color: AZ, letterSpacing: '-0.015em', minHeight: 92}}>{c.tit.slice(0, n)}</div>
    </div>
  </div>;
};

const Nome: React.FC<{c: N; t: number}> = ({c, t}) => {
  const w = vis(t, c.a, c.b);
  if (w <= 0) return null;
  return <div style={{position: 'absolute', left: ML, top: 1085, clipPath: `inset(0 ${100 - w * 100}% 0 0)`}}>
    <div style={{background: AZ, color: '#fff', fontFamily: 'M', fontWeight: 900, fontSize: 38, padding: '10px 22px 8px', letterSpacing: '-0.01em'}}>{c.nome}</div>
    <div style={{display: 'inline-block', background: '#fff', color: AZ, fontFamily: 'M', fontWeight: 800, fontSize: 26, padding: '6px 22px'}}>{c.cargo}</div>
  </div>;
};

const Rotulo: React.FC<{c: R; t: number}> = ({c, t}) => {
  const w = vis(t, c.a, c.b, 0.3, 0.25);
  if (w <= 0) return null;
  const pis = Math.floor(t * 2) % 2 === 0;
  return <div style={{position: 'absolute', left: ML, top: 205, clipPath: `inset(0 ${100 - w * 100}% 0 0)`, display: 'flex', alignItems: 'center', gap: 12, background: 'rgba(2,12,48,.8)', padding: '10px 18px', fontFamily: 'M', fontWeight: 800, fontSize: 26, color: '#fff', letterSpacing: '0.05em'}}>
    {c.ponto ? <div style={{width: 16, height: 16, borderRadius: 8, background: VM, opacity: pis ? 1 : 0.35}} /> : null}{c.txt}
  </div>;
};

// card de número / destaque (acima da tarja)
const Dado: React.FC<{t: number; a: number; b: number; big: string; txt: string; top?: number; cor?: string}> = ({t, a, b, big, txt, top = 1040, cor = AZ}) => {
  const w = vis(t, a, b, 0.45, 0.35);
  if (w <= 0) return null;
  return <div style={{position: 'absolute', left: ML, top, clipPath: `inset(0 ${100 - w * 100}% 0 0)`, display: 'flex', alignItems: 'stretch', boxShadow: '0 18px 40px rgba(0,0,0,.35)'}}>
    <div style={{background: cor, color: '#fff', fontFamily: 'M', fontWeight: 900, fontSize: 60, padding: '14px 24px 10px', letterSpacing: '-0.03em', display: 'flex', alignItems: 'center'}}>{big}</div>
    <div style={{background: '#fff', color: AZ, fontFamily: 'M', fontWeight: 800, fontSize: 27, padding: '14px 22px', width: 360, lineHeight: 1.2, display: 'flex', alignItems: 'center'}}>{txt}</div>
  </div>;
};

// palavras-chave que entram uma a uma (fala do sargento)
const Pilula: React.FC<{t: number; a: number; b: number; txt: string; top: number}> = ({t, a, b, txt, top}) => {
  const w = vis(t, a, b, 0.35, 0.3);
  if (w <= 0) return null;
  const s = back(clamp(seg(t, a, a + 0.4)));
  return <div style={{position: 'absolute', left: ML, top, transform: `scale(${0.85 + 0.15 * s})`, transformOrigin: 'left center', opacity: w, display: 'flex', alignItems: 'center', gap: 14, background: 'rgba(2,20,90,.88)', borderLeft: `8px solid ${CL}`, padding: '12px 22px', fontFamily: 'M', fontWeight: 900, fontSize: 32, color: '#fff', letterSpacing: '-0.01em', boxShadow: '0 12px 30px rgba(0,0,0,.35)'}}>{txt}</div>;
};

const Check: React.FC<{ok: boolean; s: number}> = ({ok, s}) => <div style={{width: 46, height: 46, borderRadius: 23, background: ok ? VD : VM, display: 'flex', alignItems: 'center', justifyContent: 'center', transform: `scale(${s})`, flexShrink: 0}}>
  <svg width="26" height="26" viewBox="0 0 24 24">{ok ? <path d="M4 12.5l5 5L20 6.5" stroke="#fff" strokeWidth="3.6" fill="none" strokeLinecap="round" strokeLinejoin="round" /> : <path d="M6 6l12 12M18 6L6 18" stroke="#fff" strokeWidth="3.6" strokeLinecap="round" />}</svg>
</div>;

const Fim: React.FC<{lt: number}> = ({lt}) => {
  const a = ease(seg(lt, 0.1, 0.5)), b = ease(seg(lt, 0.4, 0.9)), c = ease(seg(lt, 0.9, 1.3));
  return <AbsoluteFill style={{alignItems: 'center', justifyContent: 'center'}}>
    <Img src={staticFile('luz_logo_c.png')} style={{width: 620, opacity: a}} />
    <div style={{marginTop: 50, fontFamily: 'M', fontWeight: 800, fontSize: 40, color: '#fff', letterSpacing: '0.04em', opacity: b}}>portalonenews.com.br</div>
    <div style={{marginTop: 34, background: '#fff', color: AZ, fontFamily: 'M', fontWeight: 900, fontSize: 40, padding: '14px 30px', clipPath: `inset(0 ${100 - c * 100}% 0 0)`}}>SIGA E ATIVE AS NOTIFICAÇÕES</div>
  </AbsoluteFill>;
};


const VM2 = '#E53935';
const conta = (t: number, a: number, d: number, alvo: number) => Math.round(alvo * ease(seg(t, a, a + d)));

// ===== EDIÇÃO ESPECIAL ALEXANDRE NERY =====
// selo fixo da coluna (canto superior esquerdo, longe do rosto)
const Selo: React.FC<{t: number}> = ({t}) => {
  const w = ease(seg(t, 3.0, 3.5));
  return <div style={{position: 'absolute', left: ML, top: 200, display: 'flex', alignItems: 'stretch', clipPath: `inset(0 ${100 - w * 100}% 0 0)`, boxShadow: '0 10px 26px rgba(0,0,0,.35)'}}>
    <div style={{background: CL, color: AZ, fontFamily: 'M', fontWeight: 900, fontSize: 22, letterSpacing: '0.12em', padding: '9px 14px'}}>COLUNA</div>
    <div style={{background: 'rgba(2,20,90,.92)', color: '#fff', fontFamily: 'M', fontWeight: 900, fontSize: 24, letterSpacing: '0.02em', padding: '8px 16px'}}>ALEXANDRE NERY</div>
  </div>;
};

// painel de números: transparência azul sobre a imagem de fundo, vidro, número contando
type P = {a: number; b: number; kicker: string; fonte: string; corpo: (t: number) => React.ReactNode};
const Painel: React.FC<{p: P; t: number}> = ({p, t}) => {
  const v = vis(t, p.a, p.b, 0.45, 0.35);
  if (v <= 0) return null;
  const k = ease(seg(t, p.a + 0.15, p.a + 0.6)), f = ease(seg(t, p.a + 0.7, p.a + 1.1));
  return <AbsoluteFill style={{opacity: v}}>
    <AbsoluteFill style={{backdropFilter: 'blur(6px)', background: 'linear-gradient(180deg, rgba(2,16,70,.58) 0%, rgba(2,12,48,.72) 100%)'}} />
    <div style={{position: 'absolute', left: ML, right: MR, top: 520, transform: `translateY(${(1 - v) * 40}px)`}}>
      <div style={{display: 'inline-flex', alignItems: 'center', gap: 12, clipPath: `inset(0 ${100 - k * 100}% 0 0)`}}>
        <div style={{width: 14, height: 14, borderRadius: 7, background: VM2}} />
        <div style={{fontFamily: 'M', fontWeight: 800, fontSize: 28, color: CL, letterSpacing: '0.14em'}}>{p.kicker}</div>
      </div>
      <div style={{marginTop: 26, background: 'rgba(4,18,70,.55)', border: '2px solid rgba(127,176,255,.35)', borderRadius: 28, padding: '40px 40px 36px', boxShadow: '0 30px 60px rgba(0,0,0,.35)'}}>
        {p.corpo(t)}
      </div>
      <div style={{marginTop: 26, opacity: f, display: 'inline-block', background: 'rgba(0,0,0,.35)', border: '1.5px solid rgba(255,255,255,.18)', borderRadius: 14, padding: '12px 20px', fontFamily: 'M', fontWeight: 800, fontSize: 22, color: '#dfe7ff'}}>
        <span style={{color: '#F5B82E'}}>FONTE</span> · {p.fonte}</div>
    </div>
  </AbsoluteFill>;
};
const Big: React.FC<{txt: string; cor?: string; size?: number}> = ({txt, cor = '#fff', size = 190}) => <div style={{fontFamily: 'M', fontWeight: 900, fontSize: size, lineHeight: 0.95, color: cor, letterSpacing: '-0.05em'}}>{txt}</div>;
const Leg: React.FC<{txt: string; v?: number}> = ({txt, v = 1}) => <div style={{fontFamily: 'M', fontWeight: 800, fontSize: 38, color: '#fff', lineHeight: 1.15, marginTop: 14, opacity: v, transform: `translateY(${(1 - v) * 16}px)`}}>{txt}</div>;
const Seta: React.FC<{sobe: boolean; v: number}> = ({sobe, v}) => <svg width="64" height="64" viewBox="0 0 24 24" style={{opacity: v, transform: `translateY(${(1 - v) * (sobe ? 14 : -14)}px)`}}>
  <path d={sobe ? 'M12 3l8 9h-5v9H9v-9H4z' : 'M12 21l-8-9h5V3h6v9h5z'} fill={sobe ? VM2 : '#2ECC71'} /></svg>;

const Barra: React.FC<{t: number; at: number; rot: string; val: number; max: number; cor: string}> = ({t, at, rot, val, max, cor}) => {
  const g = ease(seg(t, at, at + 0.9));
  return <div style={{display: 'flex', alignItems: 'center', gap: 22, marginTop: 22, opacity: ease(seg(t, at - 0.1, at + 0.2))}}>
    <div style={{width: 200, fontFamily: 'M', fontWeight: 800, fontSize: 30, color: '#cfd9ff'}}>{rot}</div>
    <div style={{flex: 1, height: 74, background: 'rgba(255,255,255,.08)', borderRadius: 14, overflow: 'hidden'}}>
      <div style={{width: `${(val / max) * 100 * g}%`, height: '100%', background: cor, borderRadius: 14}} />
    </div>
    <div style={{width: 120, textAlign: 'right', fontFamily: 'M', fontWeight: 900, fontSize: 64, color: '#fff'}}>{Math.round(val * g)}</div>
  </div>;
};

const SEJUSP = 'Sejusp-MG, dados abertos (out/2026)';
const AUD = 'Audiência pública na Câmara de Santa Luzia (30/11/2026)';
const PAINEIS: P[] = [
  {a: 5.6, b: 15.3, kicker: 'SANTA LUZIA · HOMICÍDIOS', fonte: SEJUSP, corpo: (t) => <>
    <div style={{display: 'flex', alignItems: 'center', gap: 18}}><Seta sobe v={ease(seg(t, 6.2, 6.6))} /><Big txt={`+${conta(t, 6.3, 1.3, 25)}%`} cor={VM2} /></div>
    <Leg txt="ano passado x este ano" v={ease(seg(t, 7.2, 7.6))} />
    <div style={{display: 'flex', alignItems: 'center', gap: 14, marginTop: 30, paddingTop: 26, borderTop: '2px solid rgba(255,255,255,.14)', opacity: ease(seg(t, 11.8, 12.2))}}>
      <Seta sobe={false} v={ease(seg(t, 11.9, 12.3))} /><div style={{fontFamily: 'M', fontWeight: 800, fontSize: 36, color: '#fff'}}>Em Minas Gerais, o contrário</div></div>
  </>},
  {a: 21.9, b: 33.7, kicker: 'SANTA LUZIA · JANEIRO A OUTUBRO', fonte: SEJUSP, corpo: (t) => <>
    <div style={{fontFamily: 'M', fontWeight: 900, fontSize: 64, color: '#fff', letterSpacing: '-0.03em'}}>HOMICÍDIOS</div>
    <Barra t={t} at={24.0} rot="2024" val={32} max={40} cor="#5b6680" />
    <Barra t={t} at={28.3} rot="Este ano" val={40} max={40} cor={VM2} />
    <div style={{display: 'flex', alignItems: 'center', gap: 14, marginTop: 34, paddingTop: 24, borderTop: '2px solid rgba(255,255,255,.14)', opacity: ease(seg(t, 30.6, 31.0))}}>
      <Seta sobe={false} v={ease(seg(t, 30.7, 31.1))} /><div style={{fontFamily: 'M', fontWeight: 800, fontSize: 38, color: '#fff'}}>Minas Gerais: <span style={{color: '#2ECC71'}}>−{conta(t, 32.2, 0.8, 20)}%</span></div></div>
  </>},
  {a: 61.4, b: 70.5, kicker: 'GUARDA CIVIL MUNICIPAL', fonte: AUD, corpo: (t) => <>
    <div style={{fontFamily: 'M', fontWeight: 800, fontSize: 34, color: '#cfd9ff'}}>Salário-base</div>
    <Big txt={`R$ ${(conta(t, 64.1, 1.2, 3045)).toLocaleString('pt-BR')}`} size={150} />
    <div style={{marginTop: 30, paddingTop: 24, borderTop: '2px solid rgba(255,255,255,.14)', opacity: ease(seg(t, 68.9, 69.3))}}>
      <div style={{fontFamily: 'M', fontWeight: 800, fontSize: 36, color: '#fff'}}>Reajuste previsto para 2027: <span style={{color: VM2}}>nenhum</span></div></div>
  </>},
  {a: 79.3, b: 86.6, kicker: 'CONVÊNIO COM A POLÍCIA MILITAR', fonte: 'Portal da Transparência de Santa Luzia', corpo: (t) => <>
    <Big txt={`R$ ${conta(t, 80.3, 1.2, 305)} mil`} size={128} />
    <Leg txt="pagos à PM desde o ano passado" v={ease(seg(t, 82.6, 83.0))} />
    <div style={{marginTop: 30, paddingTop: 24, borderTop: '2px solid rgba(255,255,255,.14)', opacity: ease(seg(t, 85.8, 86.1)), fontFamily: 'M', fontWeight: 800, fontSize: 32, color: CL}}>Gestor do convênio: o secretário de Segurança</div>
  </>},
  {a: 102.6, b: 107.0, kicker: 'COMBUSTÍVEL DA GUARDA', fonte: AUD, corpo: (t) => <>
    <Big txt={`${conta(t, 103.0, 1.0, 80)} litros`} size={140} />
    <Leg txt="limite por regional" v={ease(seg(t, 104.0, 104.4))} />
  </>},
];
const emPainel = (t: number) => PAINEIS.some((p) => t > p.a - 0.1 && t < p.b + 0.1);

const TARJAS_N: T[] = [
  {a: 3.6, b: 21.9, chip: 'SEGURANÇA', tit: 'HOMICÍDIOS SOBEM 25% EM SANTA LUZIA'},
  {a: 33.7, b: 48.6, chip: 'GUARDA MUNICIPAL', tit: 'GUARDA LEVA À CÂMARA O QUE ESTÁ FALTANDO'},
  {a: 49.8, b: 56.9, chip: 'ESTRUTURA', tit: 'FUZIS DOADOS PELO GOVERNO FEDERAL ESTÃO PARADOS'},
  {a: 56.9, b: 61.4, chip: 'PORTARIA', tit: 'COMANDANTE FALA CONTRA PORTARIA DO SECRETÁRIO'},
  {a: 70.5, b: 100.4, chip: 'CONVÊNIO', tit: 'PREFEITURA REPASSA R$ 305 MIL À PM, MOSTRA PORTAL'},
  {a: 107.0, b: 117.0, chip: 'VALORIZAÇÃO', tit: 'FUTURA POLÍCIA MUNICIPAL, GUARDA MERECE RESPEITO'},
  {a: 117.0, b: 151.5, chip: 'OPINIÃO', tit: 'A POPULAÇÃO MERECE MAIS SERIEDADE NA SEGURANÇA'},
];
const NOMES_N: N[] = [
  {a: 3.6, b: 5.5, nome: 'ALEXANDRE NERY', cargo: 'Colunista Portal Luziense'},
  {a: 39.0, b: 42.9, nome: 'ALEXANDRE NERY', cargo: 'Colunista Portal Luziense'},
  {a: 43.2, b: 48.5, nome: 'COMANDANTE VOLPI', cargo: 'Guarda Civil Municipal de Santa Luzia'},
  {a: 57.0, b: 59.5, nome: 'COMANDANTE VOLPI', cargo: 'Guarda Civil Municipal de Santa Luzia'},
  {a: 59.7, b: 61.3, nome: 'CORONEL CINTRA', cargo: 'Secretário de Segurança de Santa Luzia'},
  {a: 86.8, b: 92.0, nome: 'CORONEL CINTRA', cargo: 'Secretário de Segurança de Santa Luzia'},
  {a: 128.0, b: 132.5, nome: 'ALEXANDRE NERY', cargo: 'Colunista Portal Luziense'},
];
const ROTULOS_N: R[] = [
  {a: 15.5, b: 21.0, txt: 'AUDIÊNCIA PÚBLICA · CÂMARA · 30/11', ponto: true},
  {a: 33.8, b: 38.4, txt: 'AUDIÊNCIA PÚBLICA · CÂMARA · 30/11', ponto: true},
  {a: 92.2, b: 97.0, txt: 'NA AUDIÊNCIA, SOBRE A PORTARIA'},
  {a: 111.1, b: 116.4, txt: 'GUARDAS NA AUDIÊNCIA PÚBLICA', ponto: true},
  {a: 117.1, b: 126.9, txt: 'GUARDAS NA AUDIÊNCIA PÚBLICA', ponto: true},
];

// abertura forte (0 a 3,5 s)
const AberturaN: React.FC<{t: number}> = ({t}) => {
  const a = ease(seg(t, 0.0, 0.3)), b = ease(seg(t, 0.15, 0.55)), sai = 1 - ease(seg(t, 3.2, 3.55));
  const pis = Math.floor(t * 3) % 2 === 0;
  const n = Math.floor(Math.max(0, t - 0.3) * 40);
  const tit = 'HOMICÍDIOS SOBEM 25% EM SANTA LUZIA';
  return <AbsoluteFill style={{opacity: sai}}>
    <div style={{position: 'absolute', left: ML, right: MR, top: 1050}}>
      <div style={{display: 'inline-flex', alignItems: 'center', gap: 12, background: VM2, color: '#fff', fontFamily: 'M', fontWeight: 900, fontSize: 32, letterSpacing: '0.1em', padding: '8px 18px', clipPath: `inset(0 ${100 - a * 100}% 0 0)`}}>
        <div style={{width: 14, height: 14, borderRadius: 7, background: '#fff', opacity: pis ? 1 : 0.3}} />DADO ALARMANTE</div>
      <div style={{background: '#fff', padding: '22px 26px 24px', borderLeft: `12px solid ${AZ2}`, clipPath: `inset(0 ${100 - b * 100}% 0 0)`, boxShadow: '0 18px 40px rgba(0,0,0,.4)'}}>
        <div style={{fontFamily: 'M', fontWeight: 900, fontSize: 62, lineHeight: 1.04, color: AZ, letterSpacing: '-0.025em', minHeight: 129}}>{tit.slice(0, n)}</div>
      </div>
    </div>
  </AbsoluteFill>;
};

export const Neri: React.FC = () => {
  const f = useCurrentFrame(); const t = f / FPS;
  const corpo = t < BASE; const p = emPainel(t);
  return <AbsoluteFill style={{background: '#010c30'}}>
    <Fontes />
    <Sequence durationInFrames={Math.round(BASE * FPS)}>
      <OffthreadVideo src={staticFile('neri_base.mp4')} muted />
      <div style={{position: 'absolute', left: 0, right: 0, top: 0, height: 400, background: 'linear-gradient(rgba(0,0,0,.45),rgba(0,0,0,0))'}} />
      {!p ? <div style={{position: 'absolute', left: 0, right: 0, top: 980, bottom: 0, background: 'linear-gradient(rgba(0,0,0,0),rgba(0,0,0,.55) 45%,rgba(0,0,0,.6))'}} /> : null}
      {PAINEIS.map((pp, k) => <Painel key={k} p={pp} t={t} />)}
      {t < 3.6 ? <AberturaN t={t} /> : null}
      {corpo ? <div style={{position: 'absolute', right: MR - 40, top: 196}}><Img src={staticFile('luz_logo_c.png')} style={{width: 190, opacity: 0.92, filter: 'drop-shadow(0 4px 12px rgba(0,0,0,.6))'}} /></div> : null}
      <Selo t={t} />
      {!p ? ROTULOS_N.map((r, k) => <div key={k} style={{position: 'absolute', left: 0, top: 70, right: 0}}><Rotulo c={r} t={t} /></div>) : null}
      {!p ? NOMES_N.map((r, k) => <Nome key={k} c={r} t={t} />) : null}
      {!p ? TARJAS_N.map((c, k) => (t >= c.a && t < c.b ? <Tarja key={k} c={c} t={t} /> : null)) : null}
      {!p ? <div style={{position: 'absolute', left: ML, top: 1500, fontFamily: 'M', fontWeight: 800, fontSize: 24, color: 'rgba(255,255,255,.8)', letterSpacing: '0.06em'}}>PORTALONENEWS.COM.BR</div> : null}
    </Sequence>
    <Sequence from={Math.round(BASE * FPS)} durationInFrames={Math.round(CARD * FPS)}>
      <OffthreadVideo src={staticFile('drone_sl.mp4')} muted style={{position: 'absolute', width: '100%', height: '100%', objectFit: 'cover'}} />
      <AbsoluteFill style={{background: 'rgba(2,20,90,.62)'}} />
      <Fim lt={t - BASE} />
    </Sequence>
    <Sequence from={Math.round((BASE + CARD) * FPS)}><OffthreadVideo src={staticFile('fim-luziense.mp4')} muted /></Sequence>
  </AbsoluteFill>;
};
