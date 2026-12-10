// Arte de denúncia no PADRÃO NORMAL do Portal (mesma moldura do feed e do Reels), com o protocolo no rodapé.
// Israel, 10/12/2026: "voltar ao padrão do portal, com o protocolo direitinho" (sai o cartão branco "DENÚNCIA DO LEITOR").
// uso: node robo/arte_denuncia.js feed  <portal luziense|one> "<editoria>" "<título>" "<protocolo>" <foto (arquivo ou URL)> <saida.jpg> [foco] [zoom]
//      node robo/arte_denuncia.js reels <portal luziense|one> "<editoria>" "<título>" "<protocolo>" <saida.png>   (PNG transparente, vai por cima do vídeo)
// Imprime "linhas: N" (o título tem que dar 3 linhas, como no feed normal).
const {chromium}=require('playwright');const path=require('path');
(async()=>{const [fmt,portal,ed,ti,prot,...r]=process.argv.slice(2);
 const reels=fmt==='reels';const saida=reels?r[0]:r[1];
 const u=new URL('file://'+path.resolve(__dirname,'modelo/'+(reels?'reels.html':'moldura.html')));
 u.searchParams.set('portal',portal==='luz'?'luziense':portal);u.searchParams.set('ed',ed);u.searchParams.set('ti',ti);u.searchParams.set('prot',prot);
 if(!reels){let f=r[0];if(!/^https?:|^file:/.test(f))f='file://'+path.resolve(f);u.searchParams.set('foto',f);if(r[2])u.searchParams.set('foco',r[2]);if(r[3])u.searchParams.set('zoom',r[3]);}
 const b=await chromium.launch();const p=await b.newPage({viewport:{width:1080,height:reels?1920:1350}});
 await p.goto(u.href);await p.evaluate(()=>document.fonts.ready);
 await p.waitForFunction(()=>!document.body.dataset.zoom||document.body.dataset.zoom==='ok',null,{timeout:15000}).catch(()=>{});await p.waitForTimeout(400);
 const linhas=+await p.evaluate(()=>document.body.dataset.linhas);
 await p.locator('#arte').screenshot(reels?{path:saida,omitBackground:true}:{path:saida,type:'jpeg',quality:92});
 console.log('linhas:',linhas,linhas===3?'OK':'<<< REESCREVER O TÍTULO (tem que dar 3 linhas)',saida);await b.close()})();
