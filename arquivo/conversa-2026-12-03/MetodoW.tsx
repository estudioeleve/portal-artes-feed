import React from 'react';
import {AbsoluteFill, Img, OffthreadVideo, Sequence, staticFile, useCurrentFrame} from 'remotion';
import PAL from './mw_pal.json';
import MAN from './manchetes.json';

// Método ONE News — vídeo do WhatsApp, horizontal (1920x1080), visual limpo e profissional
const FPS = 30;
export const MTW_DUR = 113.6;
const AZ = '#2F6BFF', CL = '#A9C8FF', BR = '#FFFFFF', VM = '#D7262E', FUNDO = '#050B1F';
const cl = (x: number) => Math.max(0, Math.min(1, x));
const seg = (t: number, a: number, b: number) => cl((t - a) / (b - a));
const ease = (x: number) => 1 - Math.pow(1 - x, 3);
const io = (x: number) => (x < 0.5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2);

const Fonts = () => <style>{`
@font-face{font-family:S;src:url(${staticFile('fonts/sora-latin-700-normal.woff2')});font-weight:700}
@font-face{font-family:S;src:url(${staticFile('fonts/sora-latin-600-normal.woff2')});font-weight:600}
@font-face{font-family:J;src:url(${staticFile('fonts/jetbrains-mono-latin-700-normal.woff2')});font-weight:700}`}</style>;

const RED: [number, number] = [22.3, 29.25];
const WALL: [number, number] = [35.95, 44.2];
const DEPTH: [number, number] = [48.2, 56.55];
const PROF: [number, number] = [76.28, 83.2];
const inW = (t: number, w: [number, number]) => t >= w[0] && t < w[1];

const glass: React.CSSProperties = {background: 'linear-gradient(135deg, rgba(255,255,255,.16), rgba(255,255,255,.05))', border: '1px solid rgba(255,255,255,.28)', borderRadius: 22, backdropFilter: 'blur(16px)', boxShadow: '0 20px 50px rgba(0,0,20,.45)'};

// bloco de texto lateral: rótulo pequeno + título, entra deslizando e sai suave
const Bloco: React.FC<{t: number; a: number; b: number; lado: 'e' | 'd'; rot?: string; tit: string; sub?: string; top?: number}> = ({t, a, b, lado, rot, tit, sub, top = 330}) => {
  if (t < a || t > b) return null;
  const k = ease(seg(t, a, a + 0.45)), o = 1 - seg(t, b - 0.3, b);
  const pos: React.CSSProperties = lado === 'e' ? {left: 120} : {right: 120, textAlign: 'right'};
  return <div style={{position: 'absolute', top, width: 640, ...pos, opacity: k * o, transform: `translateX(${(lado === 'e' ? -1 : 1) * (1 - k) * 60}px)`}}>
    {rot ? <div style={{fontFamily: 'J', fontSize: 22, color: CL, letterSpacing: '0.2em', marginBottom: 14}}>{rot}</div> : null}
    <div style={{fontFamily: 'S', fontWeight: 700, fontSize: 64, lineHeight: 1.05, color: BR, letterSpacing: '-0.02em', textShadow: '0 6px 30px rgba(0,0,0,.6)'}}>{tit}</div>
    {sub ? <div style={{fontFamily: 'S', fontWeight: 600, fontSize: 32, color: CL, marginTop: 14}}>{sub}</div> : null}
  </div>;
};

// legenda discreta, palavra por palavra
const Legenda: React.FC<{t: number}> = ({t}) => {
  const P = PAL as [number, number, string][];
  const i = P.findIndex(p => p[0] <= t && t < p[1] + 0.35); if (i < 0) return null;
  const g0 = Math.floor(i / 5) * 5; const g = P.slice(g0, g0 + 5);
  if (t > g[g.length - 1][1] + 0.5) return null;
  return <div style={{position: 'absolute', left: 300, right: 300, bottom: 70, textAlign: 'center', fontFamily: 'S', fontWeight: 600, fontSize: 42, color: BR, textShadow: '0 3px 14px rgba(0,0,0,.9)'}}>
    {g.map((p, k) => <span key={k} style={{color: t >= p[0] ? BR : 'rgba(255,255,255,.4)'}}>{p[2]} </span>)}
  </div>;
};

// ele no canto, em janela de vidro, durante as telas cheias
const Mini: React.FC<{t: number; a: number}> = ({t, a}) => {
  const k = ease(seg(t, a, a + 0.4));
  return <div style={{position: 'absolute', right: 80, bottom: 150, width: 420, height: 236, borderRadius: 20, overflow: 'hidden', border: '2px solid rgba(255,255,255,.5)', boxShadow: '0 20px 50px rgba(0,0,0,.6)', opacity: k, transform: `scale(${0.9 + 0.1 * k})`}}>
    <Sequence from={Math.round(a * FPS)} layout="none"><OffthreadVideo src={staticFile('mt/base_w.mp4')} muted startFrom={Math.round(a * FPS)} style={{width: 420, height: 236}} /></Sequence>
  </div>;
};


// cartão de vidro simples
const Card: React.FC<{t: number; a: number; b: number; s: React.CSSProperties; rot: string; big: string; small?: string; cor?: string}> = ({t, a, b, s, rot, big, small, cor = BR}) => {
  if (t < a || t > b) return null;
  const k = ease(seg(t, a, a + 0.45)), o = 1 - seg(t, b - 0.3, b);
  return <div style={{...glass, position: 'absolute', width: 470, padding: '28px 36px', opacity: k * o, transform: `translateY(${(1 - k) * 50}px)`, ...s}}>
    <div style={{fontFamily: 'J', fontSize: 20, color: CL, letterSpacing: '0.18em'}}>{rot}</div>
    {small ? <div style={{fontFamily: 'S', fontWeight: 600, fontSize: 30, color: BR, marginTop: 10}}>{small}</div> : null}
    <div style={{fontFamily: 'S', fontWeight: 700, fontSize: 84, color: cor, lineHeight: 1.05, letterSpacing: '-0.03em', whiteSpace: 'nowrap', marginTop: 4}}>{big}</div>
  </div>;
};

// lista de vidro com itens que entram na hora da fala
const Lista: React.FC<{t: number; a: number; b: number; itens: [number, string][]; marca?: 'ok' | 'x' | 'on'; lado?: 'e' | 'd'; top?: number}> = ({t, a, b, itens, marca = 'on', lado = 'd', top = 220}) => {
  if (t < a || t > b) return null; const o = 1 - seg(t, b - 0.3, b);
  const pos: React.CSSProperties = lado === 'd' ? {right: 80} : {left: 120};
  return <div style={{position: 'absolute', top, width: 520, opacity: o, ...pos}}>
    {itens.map(([ia, txt], k) => {
      if (t < ia) return null; const p = ease(seg(t, ia, ia + 0.35)); const ativo = t < (itens[k + 1]?.[0] ?? 999);
      const ic = marca === 'ok' ? <div style={{fontFamily: 'S', fontWeight: 700, fontSize: 34, color: '#4ADE80'}}>✓</div> : marca === 'x' ? <div style={{fontFamily: 'S', fontWeight: 700, fontSize: 34, color: '#FF6B6B'}}>✕</div> : <div style={{width: 12, height: 12, borderRadius: 99, background: '#4ADE80', boxShadow: '0 0 12px #4ADE80'}} />;
      return <div key={k} style={{...glass, display: 'flex', alignItems: 'center', gap: 22, padding: '18px 26px', marginBottom: 14, borderRadius: 18, opacity: p, transform: `translateX(${(lado === 'd' ? 1 : -1) * (1 - p) * 60}px)`, border: ativo ? `1.5px solid ${CL}` : glass.border}}>
        <div style={{fontFamily: 'J', fontSize: 22, color: CL, width: 40}}>{String(k + 1).padStart(2, '0')}</div>
        <div style={{fontFamily: 'S', fontWeight: 700, fontSize: 34, color: BR, flex: 1}}>{txt}</div>{ic}
      </div>;
    })}
  </div>;
};

// colagem vermelha: quando eu passei por isso
const Colagem: React.FC<{t: number}> = ({t}) => {
  const lt = t - RED[0]; const ent = ease(seg(lt, 0, 0.4)), sai = seg(t, RED[1] - 0.35, RED[1]);
  const papel = (k: number, s: React.CSSProperties, txt: string, a: number, rot: number, fs: number, bg: string, fg: string) => {
    if (t < a) return null; const p = ease(seg(t, a, a + 0.3));
    return <div key={k} style={{position: 'absolute', ...s, background: bg, color: fg, fontFamily: 'S', fontWeight: 700, fontSize: fs, letterSpacing: '-0.02em', padding: '12px 26px', transform: `rotate(${rot}deg) translateY(${(1 - p) * 30}px)`, opacity: p, boxShadow: '8px 10px 0 rgba(0,0,0,.45)'}}>{txt}</div>;
  };
  return <AbsoluteFill style={{opacity: ent * (1 - sai)}}>
    <Sequence from={Math.round(RED[0] * FPS)} layout="none"><OffthreadVideo src={staticFile('mt/base_w.mp4')} muted startFrom={Math.round(RED[0] * FPS)} style={{width: '100%', height: '100%', filter: 'grayscale(1) contrast(1.25)', transform: `scale(${1.04 + lt * 0.006})`}} /></Sequence>
    <AbsoluteFill style={{background: VM, mixBlendMode: 'multiply', opacity: 0.85}} />
    <AbsoluteFill style={{background: 'linear-gradient(90deg, rgba(10,0,0,.75) 0%, rgba(10,0,0,0) 45%)'}} />
    {papel(1, {left: 120, top: 250}, 'EU PASSEI POR ISSO', RED[0] + 0.15, -3, 76, '#111', BR)}
    {papel(2, {left: 140, top: 420}, '2 funcionárias + eu', 23.92, 2, 54, '#F3EEE6', '#111')}
    {papel(3, {left: 120, top: 560}, 'R$ 5.000 por mês', 26.18, -2, 72, '#F3EEE6', VM)}
    {papel(4, {left: 150, top: 720}, 'e não dava conta', 28.4, 1.5, 54, '#111', BR)}
  </AbsoluteFill>;
};

// parede de manchetes + vertigo com os números do Portal
const NUM: [number, number, string, string][] = [[37.0, 400, '+', 'notícias por dia'], [39.4, 140, '+', 'mil seguidores'], [41.1, 70, '', 'milhões de visualizações']];
const Parede: React.FC<{t: number}> = ({t}) => {
  const lt = t - WALL[0]; const k = io(seg(lt, 0, WALL[1] - WALL[0]));
  const fundo = 1 + 0.8 * k;
  let i = 0; NUM.forEach((n, j) => { if (t >= n[0]) i = j; });
  const [a, v, pre, txt] = NUM[i]; const lk = seg(t, a, a + 1.0); const n = Math.round(v * io(lk));
  const centro = 1.15 - 0.15 * ease(seg(t, a, a + 1.8));
  const k2 = ease(seg(t, a, a + 0.3));
  return <AbsoluteFill style={{background: '#020616', overflow: 'hidden'}}>
    <AbsoluteFill style={{transform: `scale(${fundo})`}}>
      {Array.from({length: 11}).map((_, r) => {
        const tx = (MAN as string[]).slice((r * 5) % 55, (r * 5) % 55 + 5).join('     ·     ');
        return <div key={r} style={{position: 'absolute', top: 30 + r * 98, left: -600, whiteSpace: 'nowrap', fontFamily: 'S', fontWeight: 600, fontSize: 38, color: r % 4 === 1 ? CL : 'rgba(255,255,255,.55)', transform: `translateX(${(r % 2 ? 1 : -1) * lt * 110 - (r * 211) % 500}px)`}}>{tx}     ·     {tx}</div>;
      })}
    </AbsoluteFill>
    <AbsoluteFill style={{background: 'radial-gradient(40% 44% at 50% 50%, rgba(2,6,22,.95) 0%, rgba(2,6,22,.75) 55%, rgba(2,6,22,.25) 100%)'}} />
    <div style={{position: 'absolute', left: 0, right: 0, top: 290, textAlign: 'center', transform: `scale(${centro})`, opacity: t < NUM[0][0] ? ease(seg(lt, 0, 0.4)) : k2}}>
      <div style={{fontFamily: 'J', fontSize: 24, color: CL, letterSpacing: '0.25em'}}>PORTAL ONE NEWS</div>
      <div style={{fontFamily: 'S', fontWeight: 700, fontSize: 230, color: BR, lineHeight: 1, letterSpacing: '-0.05em'}}>{pre}{n}</div>
      <div style={{fontFamily: 'S', fontWeight: 700, fontSize: 52, color: BR}}>{txt}</div>
    </div>
    {t > 42.6 ? <div style={{position: 'absolute', left: 0, right: 0, top: 760, display: 'flex', justifyContent: 'center', opacity: ease(seg(t, 42.6, 43.0))}}>
      <div style={{...glass, borderRadius: 999, padding: '14px 34px', fontFamily: 'S', fontWeight: 700, fontSize: 38, color: CL}}>sem tráfego pago</div></div> : null}
  </AbsoluteFill>;
};

// telas reais em camadas 3D + o que vem no método
const Camadas: React.FC<{t: number}> = ({t}) => {
  const lt = t - DEPTH[0]; const ent = ease(seg(lt, 0, 0.45)); const bal = Math.sin(lt * 0.8) * 5;
  const tela = (src: string, s: React.CSSProperties, d: number, w: number, ry: number) => {
    const p = ease(seg(lt, d, d + 0.7));
    return <Img src={staticFile(src)} style={{position: 'absolute', width: w, borderRadius: 18, boxShadow: '0 40px 80px rgba(0,0,0,.55)', border: '1px solid rgba(255,255,255,.35)', transform: `perspective(1600px) rotateY(${ry + bal}deg) rotateX(5deg) translateY(${(1 - p) * 120}px)`, opacity: p, ...s}} />;
  };
  const chips: [number, string][] = [[50.6, 'Identidade visual'], [52.0, 'Logo, feed e Reels'], [53.9, 'Site profissional'], [55.7, 'Com o seu domínio']];
  return <AbsoluteFill style={{background: '#050B1F'}}><AbsoluteFill style={{background: 'radial-gradient(70% 70% at 70% 50%, #10297A 0%, #050B1F 70%)', opacity: ent}}>
    {tela('mt/site_desk.png', {left: 820, top: 160}, 0.1, 960, -16)}
    {tela('mt/site_mob.png', {left: 760, top: 320}, 0.45, 260, -12)}
    {tela('mt/a5.jpg', {left: 1440, top: 500}, 0.8, 300, -10)}
    <Bloco t={t} a={DEPTH[0] + 0.1} b={DEPTH[1]} lado="e" rot="MÉTODO ONE NEWS" tit="eu monto isso pra você" top={230} />
    <div style={{position: 'absolute', left: 120, top: 470, width: 600}}>
      {chips.map(([a, txt], k) => t < a ? null : <div key={k} style={{...glass, display: 'inline-block', borderRadius: 999, padding: '14px 28px', margin: '0 12px 14px 0', fontFamily: 'S', fontWeight: 700, fontSize: 32, color: BR, opacity: ease(seg(t, a, a + 0.3)), transform: `translateY(${(1 - ease(seg(t, a, a + 0.3))) * 20}px)`}}>{txt}</div>)}
    </div>
  </AbsoluteFill></AbsoluteFill>;
};

// parede do perfil: o Portal no ar agora
const Perfil: React.FC<{t: number}> = ({t}) => {
  const lt = t - PROF[0]; const ent = ease(seg(lt, 0, 0.35));
  return <AbsoluteFill style={{background: FUNDO}}><AbsoluteFill style={{opacity: ent}}>
    <div style={{position: 'absolute', left: 120, top: 160, width: 640}}>
      <div style={{display: 'flex', alignItems: 'center', gap: 26}}>
        <div style={{width: 120, height: 120, borderRadius: 999, background: '#0B1E66', border: `4px solid ${CL}`, display: 'flex', alignItems: 'center', justifyContent: 'center'}}><Img src={staticFile('logo/full.png')} style={{width: 92}} /></div>
        <div style={{fontFamily: 'S', fontWeight: 700, color: BR}}><div style={{fontSize: 40}}>portalonenews</div><div style={{fontSize: 26, color: CL, fontFamily: 'J', marginTop: 6}}>+140 MIL SEGUIDORES</div></div>
      </div>
      <div style={{fontFamily: 'J', fontSize: 22, color: CL, letterSpacing: '0.2em', marginTop: 70}}>O MAIOR TESTE</div>
      <div style={{fontFamily: 'S', fontWeight: 700, fontSize: 66, lineHeight: 1.05, color: BR, marginTop: 12, letterSpacing: '-0.02em'}}>{t < 80.06 ? 'o Portal ONE News no ar agora' : 'vai lá agora e veja'}</div>
    </div>
    <div style={{position: 'absolute', left: 860, right: 120, top: 0, bottom: 0, overflow: 'hidden', maskImage: 'linear-gradient(180deg, transparent, #000 15%, #000 85%, transparent)'}}>
      <div style={{display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 8, transform: `translateY(${-lt * 150}px)`}}>
        {Array.from({length: 45}).map((_, k) => <Img key={k} src={staticFile(`mt/a${k % 12}.jpg`)} style={{width: '100%', aspectRatio: '4/5', objectFit: 'cover', borderRadius: 6}} />)}
      </div>
    </div>
  </AbsoluteFill></AbsoluteFill>;
};

// chamada final: a mensagem para colocar no grupo
const MSG = 'Eu quero fazer parte do Método ONE News';
const Cta: React.FC<{t: number}> = ({t}) => {
  if (t < 100.7) return null;
  const k = ease(seg(t, 100.78, 101.2));
  const n = Math.floor(MSG.length * seg(t, 104.1, 108.0));
  const enviada = t > 108.3;
  return <>
    <div style={{position: 'absolute', left: 120, top: 300, width: 680, opacity: k, transform: `translateX(${(1 - k) * -60}px)`}}>
      <div style={{fontFamily: 'J', fontSize: 22, color: CL, letterSpacing: '0.2em', marginBottom: 16}}>COLOCA AQUI EMBAIXO</div>
      <div style={{...glass, padding: '26px 30px', borderRadius: 26, background: enviada ? 'linear-gradient(135deg, rgba(37,211,102,.35), rgba(37,211,102,.15))' : glass.background, transition: 'none'}}>
        <div style={{fontFamily: 'S', fontWeight: 700, fontSize: 44, color: BR, lineHeight: 1.2, minHeight: 106}}>{MSG.slice(0, n)}{!enviada ? <span style={{opacity: Math.sin(t * 10) > 0 ? 1 : 0, color: CL, fontWeight: 600}}>|</span> : null}</div>
        <div style={{textAlign: 'right', fontFamily: 'J', fontSize: 20, color: enviada ? '#7CF0A6' : CL, marginTop: 8}}>{enviada ? 'ENVIADA ✓✓' : 'DIGITANDO...'}</div>
      </div>
    </div>
    <Bloco t={t} a={108.6} b={112.0} lado="d" rot="MÉTODO ONE NEWS" tit="e eu te chamo no Direct" top={360} />
  </>;
};

export const MetodoW: React.FC = () => {
  const t = useCurrentFrame() / FPS;
  return <AbsoluteFill style={{background: FUNDO}}>
    <Fonts />
    <OffthreadVideo src={staticFile('mt/base_w.mp4')} muted style={{width: '100%', height: '100%'}} />
    <AbsoluteFill style={{background: 'linear-gradient(180deg, rgba(5,11,31,0) 70%, rgba(5,11,31,.55) 100%)'}} />
    <Card t={t} a={0.3} b={4.4} s={{left: 120, top: 300}} rot="SEU PORTAL" small="visualizações" big="milhares" />
    <Card t={t} a={2.8} b={4.4} s={{right: 120, top: 380}} rot="CONTRATOS FECHADOS" big="0" cor="#FF8A8A" />
    <Bloco t={t} a={4.5} b={8.2} lado="e" rot="O PROBLEMA" tit="não é o conteúdo, é a estrutura" />
    <Lista t={t} a={8.3} b={12.1} marca="ok" itens={[[8.3, 'Posta'], [9.48, 'Grava'], [10.24, 'Edita'], [10.94, 'Responde comentário']]} />
    <Bloco t={t} a={12.18} b={18.1} lado="e" rot="NA HORA DE VENDER" tit="prefeitura e grandes empresas" />
    <Bloco t={t} a={18.2} b={20.5} lado="d" rot="O QUE ELES ENXERGAM" tit="não um veículo de comunicação" />
    <Bloco t={t} a={20.54} b={22.3} lado="d" rot="O QUE ELES ENXERGAM" tit="só uma página" />
    <Card t={t} a={30.6} b={35.95} s={{left: 120, top: 260}} rot="HOJE · PORTAL ONE NEWS" small="funcionários digitais" big="10" />
    <Card t={t} a={32.9} b={35.95} s={{right: 120, top: 260}} rot="TRABALHANDO" big="24h por dia" />
    <Card t={t} a={34.6} b={35.95} s={{right: 120, top: 520}} rot="CUSTO DE TODOS / MÊS" small="menos de" big="R$ 1.000" cor={CL} />
    <Bloco t={t} a={44.26} b={48.15} lado="e" rot="O SEGREDO" tit="não é postar mais, é ter estrutura de grande portal" />
    <Bloco t={t} a={56.62} b={62.7} lado="e" rot="E UM ROBÔ" tit="que trabalha sozinho" />
    <Lista t={t} a={57.4} b={62.7} itens={[[57.56, 'Escreve notícias'], [58.88, 'Posta sozinho'], [59.74, 'Responde comentários'], [60.92, 'Tudo automático']]} />
    <Bloco t={t} a={62.78} b={69.7} lado="d" rot="O CAMINHO" tit="virar referência e vender para órgãos públicos e grandes empresas" />
    <Lista t={t} a={70.0} b={76.2} lado="e" marca="x" top={300} itens={[[70.04, 'Aparecer em vídeo'], [71.36, 'Entender de programação']]} />
    <Bloco t={t} a={73.78} b={76.2} lado="d" rot="ISRAEL FERNANDES" tit="jornalista, não programador" />
    <Bloco t={t} a={83.26} b={92.9} lado="e" rot="AGORA MESMO" tit="10 funcionários trabalhando o tempo todo" />
    <Lista t={t} a={87.3} b={92.9} itens={[[87.4, 'Respondendo comentários'], [88.52, 'Postando'], [89.02, 'Buscando notícias'], [90.04, 'Editando, até vídeo']]} />
    <Bloco t={t} a={92.94} b={100.7} lado="e" rot="EM 1 DIA" tit="sua página vira um portal de referência" />
    <Cta t={t} />
    <div style={{display: inW(t, RED) ? 'block' : 'none'}}><Colagem t={t} /></div>
    {inW(t, WALL) ? <Parede t={t} /> : null}
    {inW(t, DEPTH) ? <Camadas t={t} /> : null}
    {inW(t, PROF) ? <Perfil t={t} /> : null}
    {t > 112.0 ? <AbsoluteFill style={{background: FUNDO, opacity: ease(seg(t, 112.0, 112.5)), display: 'flex', alignItems: 'center', justifyContent: 'center', flexDirection: 'column'}}>
      <div style={{fontFamily: 'J', fontSize: 26, color: CL, letterSpacing: '0.3em'}}>COLOCA A MENSAGEM AQUI EMBAIXO</div>
      <div style={{fontFamily: 'S', fontWeight: 700, fontSize: 110, color: BR, marginTop: 14, letterSpacing: '-0.03em'}}>Método ONE News</div>
    </AbsoluteFill> : null}
    <Legenda t={t} />
  </AbsoluteFill>;
};
