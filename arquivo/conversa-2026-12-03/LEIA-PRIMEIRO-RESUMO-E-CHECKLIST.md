# Portal ONE News — tudo o que foi feito nesta conversa (atualizado em 03/12/2026)

Anexe este ZIP (ou cole este arquivo) no começo de uma conversa nova e diga: "leia o LEIA-PRIMEIRO e continue de onde parou".
O resumo anterior (até 15/11/2026) está no GitHub: estudioeleve/portal-artes-feed → arquivo/conversa-2026-11-15/RESUMO.md.
Este pacote substitui e completa aquele.

---

## O que tem neste ZIP

| Pasta / arquivo | O que é |
|---|---|
| LEIA-PRIMEIRO-RESUMO-E-CHECKLIST.md | este resumo + checklist |
| PREFERENCIAS-DO-ISRAEL.md | todas as regras de trabalho e de estilo dele (para colar numa conta nova) |
| tarefas-agendadas/ | os 4 robôs, com o texto completo de cada um (TEM AS CHAVES: não compartilhar) |
| robo/REGRAS.md | as regras completas do robô de notícias (589 linhas) |
| robo/robo/ | todos os scripts do robô (publicar, denúncias, encerramento, artes, molduras, vídeo longo, estático→vídeo, YouTube/TikTok etc.), fontes, trilhas e encerramentos |
| site/tema-base-v2.14.21.zip | o tema "portal-one" do WordPress, versão 2.14.21 (pronto para instalar) |
| site/functions-AO-VIVO-2026-12-03.php | o functions.php que está NO AR hoje (2.14.21 + YouTube + TikTok + trava de foto + arquivo de verificação do TikTok) |
| skills/ | as 13 skills de edição e de artes criadas para ele |
| edicao/ | código dos últimos vídeos (Denúncia: como funciona, Matéria de TV, Método) e o Stories com print |

---

## ✅ CHECKLIST — tudo o que existe e está funcionando

### 1. Robôs (tarefas agendadas do Claude)
- [x] **Robô de notícias** — de hora em hora (aos 7 min, 6h–23h). Denúncias primeiro; depois até ~100 posts/dia no @portalonenews + 8 notícias só para o site por rodada. Segue o REGRAS.md.
- [x] **Robô de denúncias** — de hora em hora (aos 37 min, 6h–23h). Título, texto jornalístico, artes, matéria no site, post no Instagram, capa das denúncias só com vídeo.
- [x] **Painel do Instagram** — todo dia 6h07, atualiza o painel de métricas (artifact SEyiRS3tf7PtL4GBJisKzv).
- [x] **Portal USA (@portalusanews)** — de hora em hora (5h–23h de Nova York), repositório estudioeleve/portal-usa, 1 notícia por rodada.
- Regras fixas dos robôs: nunca avisar o Israel; nunca gravar chave no GitHub; denúncia aprovada sai sempre e na hora; todo Reels com encerramento do portal; convite "Faça sua denúncia" só em denúncia de imagem.

### 2. Como os posts saem no Instagram
- [x] 1º API oficial da Meta (app "Robo Portal ONE", collab funciona em tudo) → 2º painel da Eleve (eleve-automacao.netlify.app, ROBO_CHAVE) → 3º Windsor.ai (conta 17841461417663539; Reels sai sem collab).
- [x] Collab automática: Luziense → @portaluziense; Comércio → @portallcomercio; Política → @portallpolitica; ONE News sem collab.
- [x] Limite do Instagram: 100 posts em 24 h por perfil.
- [x] Vídeos ficam no GitHub (dados/reels/) e são publicados pelo link raw/jsDelivr.

### 3. Site (WordPress — portalonenews.com.br)
- [x] Tema próprio "portal-one" 2.14.21 + mudanças feitas direto no functions.php (cópia completa em site/).
- [x] Canal de denúncias (portalonenews.com.br/denuncia): texto, áudio, foto, até 5 vídeos; anônima ou com nome; protocolo OC-2026-xxxxx.
- [x] Painel de denúncias (wp-admin → Denúncias): aprovar, título da arte, editoria, moldura, tipo (denúncia / sugestão de pauta / matéria enviada), "Refazer as artes e atualizar a matéria", pedir posicionamento por WhatsApp e e-mail com agenda de contatos e prazo.
- [x] "Ouça esta matéria", palavras-chave (tags), comentários nas matérias, banners em GIF revezando.
- [x] **Trava nova (02/12):** matéria nunca é publicada sem foto de destaque — se a foto falhar, vira rascunho e tenta de novo.
- [x] Páginas: Política de Privacidade (com parte do TikTok) e Termos de Uso.
- [x] Cache LiteSpeed: limpar pela barra do admin quando mudar algo.

### 4. YouTube Shorts (feito em 01–02/12)
- [x] Todo Reels do robô e das denúncias vai também para o canal Portal ONE News como Shorts, de graça, pelo próprio site.
- [x] Painel: wp-admin → **YouTube Shorts** (projeto Google Cloud "portal-one-news-shorts", publicado em produção).
- [x] Fila automática de hora em hora; o YouTube só aceita ~10 vídeos por 24 h por canal — o que passar fica na fila e sai depois, sem perder nada.
- [x] Em 02/12 à noite havia 8 na fila (Minas 306 anos, denúncias da semana, "Como funciona a denúncia").

### 5. TikTok (feito em 01–03/12)
- [x] App no TikTok for Developers ligado ao site; painel: wp-admin → **TikTok** (fila, prévia, legenda, privacidade, comentários/dueto/costura, botão "Publicar no TikTok").
- [x] Hoje (modo teste) o vídeo cai como RASCUNHO na caixa de entrada do app do TikTok; o Israel publica de lá.
- [x] **App enviado para revisão do TikTok em 02/12/2026 15h30** (versão Produção, com vídeo de demonstração).
- [ ] Quando aprovar: o Israel cola o segredo da versão de produção no painel (wp-admin → TikTok), o Claude troca a chave e reconecta. Cada post continua precisando do clique "Publicar no TikTok" (regra do TikTok).
- [x] Post de imagem também vira vídeo vertical com a moldura do Reels para o TikTok (até 15 por dia; prioridade: vídeos → Santa Luzia → notícias fortes) — script robo/estatico_video.py.

### 6. Denúncias — padrão atual
- [x] Ele só confere e aprova; o robô escreve título e texto jornalístico (2–4 parágrafos) + relato na íntegra.
- [x] Mais de uma foto = carrossel com todas. Vídeo = Reels (vários vídeos: as falas principais, sem cortar ninguém).
- [x] Site: só a foto, sem moldura; protocolo e "Enviada por"/"Denúncia anônima".
- [x] Nunca chamar de "morador" quem não disse que mora; Fabrício Bom Pastor = "fiscal do povo".
- [x] Denúncia de fonte anônima de dentro do órgão (ex.: médicos da UPA São Benedito, 13484): NÃO chamar de "leitor" — "o Portal recebeu, de forma anônima, a informação…".

### 7. Padrões de vídeo aprovados (cada um tem skill)
- [x] **Matéria de TV / padrão jornalístico do Portal** (materia-tv-colaborador): tarja de TV (editoria azul-claro + "Portal one news" + caixa branca com título digitado), crédito com nome, logo no canto, PORTALONENEWS.COM.BR no rodapé, cartão "SIGA E ATIVE AS NOTIFICAÇÕES" e logo animada. SEM legenda amarela. Usado no vídeo "Denúncia anônima: o Portal sabe quem mandou?" (02/12, aprovado e postado).
- [x] Riscos de "lápis" azuis sincronizados com a fala, quando ele mostra uma tela (DenunciaComo.tsx).
- [x] Resumo do Dia telejornal (resumo-do-dia-telejornal), moldura para vídeo horizontal (moldura-horizontal-portal), coluna do Alexandre Nery, Reels narrado com motion (padrao-portal-one), Modelo Simples @israelpfer, Motivação diária, Eva Reis, Dr. Túlio, Chip de Edição, biblioteca de carrosséis, Câmara de Santa Luzia.
- [x] Moldura oficial de Reels do robô: robo/modelo/reels.html (portal=one/luziense/politica/comercio).
- [x] Encerramentos: robo/encerramentos/fim-one.mp4, fim-luziense.mp4, fim-politica.mp4, fim-comercio.mp4.
- [x] Stories com print de mensagem: fundo azul do Luziense + filete + "Recebido no direct do Portal Luziense" (edicao/stories_print.html).

### 8. Contas e conectores ligados a ESTA conta do Claude
- GitHub: estudioeleve/portal-artes-feed (robô, artes, vídeos) e estudioeleve/portal-usa.
- Windsor.ai (Instagram @portalonenews), Gmail do Portal (portalonebr@gmail.com), Canva, Claude Docs, Supabase (CRM Eleições 2028 / Mapa do Voto), HubPost.
- Segredo de rede da Meta (graph.facebook.com) no ambiente de nuvem "Default".
- Painel de métricas (artifact) e outros artifacts/páginas publicados nesta conta.
- Memória do Claude (preferências do Israel) — cópia em PREFERENCIAS-DO-ISRAEL.md.

---

## ⏳ PENDÊNCIAS
1. TikTok: esperar aprovação → trocar para as chaves de produção (ele cola o segredo) → reconectar.
2. YouTube: fila andando sozinha (~10/dia).
3. Post antigo da denúncia 13484 ("Leitor relata… espera de 8 horas") continua no Instagram junto com o novo — apagar só se o Israel mandar "apaga o antigo" (media 17880403905635842).
4. Créditos de API do plano Max (US$ 100/mês): vincular uma organização do Console (claude.ai → Configurações → Cobrança → Créditos de API). Uso possível: denúncia "na hora do clique" direto pelo site.
5. 3 posts fixados "Do bairro ao Brasil" (Matriz → Pampulha → Congresso): aguardando fotos dele.
6. Resumo do Dia com sonora (pessoa falando no meio): quando ele mandar os vídeos.

## 🔑 Onde ficam as chaves (NUNCA no GitHub)
- CHAVE das denúncias e ROBO_CHAVE: só dentro dos prompts dos robôs (pasta tarefas-agendadas/) e em wp-admin → Denúncias → Configurações.
- Chaves do Google (YouTube) e do TikTok: guardadas no próprio site (wp-admin → YouTube Shorts / TikTok).
- Chave da Meta: só no cofre do ambiente do Claude (Segredos de rede).
