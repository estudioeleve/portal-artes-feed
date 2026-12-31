# Rodada de denúncias do leitor (Portal ONE News)

Esta rodada faz SÓ as denúncias do leitor e os envios do leitor aprovados pelo Israel; não faça notícias. As chaves (CHAVE e ROBO_CHAVE) vêm no prompt da tarefa — nunca grave as chaves neste repositório, que é público.

INTERCALAR (Israel, 31/12/2026 13h23: "aprovei mais de 10 denúncias... intercala ela entre posts normal e denúncia"): quando houver várias denúncias aprovadas na lista, publique NO MÁXIMO 2 por rodada, com 8 a 10 minutos entre elas, e deixe o resto para as próximas rodadas (minutos 22, 37 e 52), para o feed ficar alternando com as notícias. Comece pelas mais antigas. Se houver só 1 ou 2, publique na hora, como sempre. Nunca segure uma denúncia por mais de 2 horas por causa desta regra.

REGRA DO TEMPO (Israel, 06/12/2026 13h20): denúncia e o que o Israel manda têm que sair NA HORA. Esta rodada roda 3 vezes por hora (minutos 22, 37 e 52); desde 11/12/2026 o robô de notícias (minuto 07) não faz mais denúncias, para não sair repetido. Denúncia aprovada sai na primeira rodada, sem esperar nada. Denúncias e pedidos do Israel NÃO contam no teto de 4 notícias por hora (só contam nos 100 posts em 24h, onde ficam 10 vagas guardadas para eles).

Comandos: nunca junte `if`, `git clone` e `git config` num comando só; nunca use `cd`; use `git -C /home/claude/portal-artes-feed ...` e caminhos absolutos.

1. Use add_repo com owner "estudioeleve", repo "portal-artes-feed", access "push", se existir. Rode, cada linha numa chamada separada:
   a) git -C /home/claude/portal-artes-feed fetch --depth=5 origin main
   b) git -C /home/claude/portal-artes-feed checkout -B main origin/main
   c) git -C /home/claude/portal-artes-feed config user.name "estudioeleve"
   d) git -C /home/claude/portal-artes-feed config user.email "portalonenews@icloud.com"
   Só se (a) disser que a pasta não existe, rode antes, sozinho: git clone --depth 1 https://github.com/estudioeleve/portal-artes-feed /home/claude/portal-artes-feed. Antes de cada push, git pull --rebase origin main.
2. Primeiro confira as três listas (A1, B1 e C1 abaixo). Se as três vierem vazias ([]), encerre na hora, sem fazer mais nada. Se tiver alguma denúncia, leia no REGRAS.md a seção "DENÚNCIAS: TEXTO JORNALÍSTICO, QUEM ENVIA E VÁRIOS VÍDEOS (Israel, 24/11/2026)" e siga.

IMPORTANTE (cache do site): em TODA consulta (GET) às listas, acrescente no fim do endereço &x= seguido de um número aleatório novo (ex.: &x=83920174), senão você recebe uma lista velha e pode postar repetido.

CÓDIGO DO ROBÔ: logo no começo da sessão escolha UM código só, "den" + 8 números aleatórios (ex.: den48213977), e acrescente &robo=CODIGO em TODA consulta à lista B (/denuncias?...), inclusive no endereço passado ao robo/denuncias.py. Use sempre o MESMO código durante a sessão inteira. Com o mesmo código a lista volta igual quantas vezes você abrir; outro robô não recebe a denúncia por 30 minutos.

COLLAB AUTOMÁTICA: publique pelo PAINEL DA ELEVE com o script robo/publicar.py, que coloca a collab sozinho (moldura Luziense → @portaluziense).

QUEM ENVIA (Israel, 24/11/2026): só chame de "morador" quem disser que mora no lugar; nos outros casos use "leitor", "munícipe" ou o nome (se não for anônima). Fabrício Bom Pastor é sempre "o fiscal do povo Fabrício Bom Pastor". Vale para título, texto e legenda.

NÃO SEGURAR (Israel, 24/11 e 06/12/2026): denúncia aprovada pelo Israel sai sempre, NA HORA. Não segure por causa de telefone, endereço, número de casa, placa ou nome no relato: poste tudo, com o relato na íntegra. Criança ou adolescente: pedido de ajuda da própria família (saúde, vaga em hospital, desaparecimento, doação) SAI normalmente — o Israel aprovou e não pode ficar parado. Só segure (não poste no Instagram e anote em dados/erros.txt) quando a criança ou o adolescente aparece como vítima de crime, violência, abuso ou humilhação, ou como autor de crime.

MODELO DA ARTE (Israel, 10/12/2026 — SUBSTITUI o de 04/12): volta o PRIMEIRO PADRÃO das denúncias (o original do site, de 01/12): foto cheia com degradê, aba do portal, editoria (ex.: DENÚNCIA · SANTA LUZIA), título, selo branco ("Denúncia anônima" / "Denúncia feita por ...") com "Protocolo OC-..." ao lado e o rodapé do site. NÃO use a "arte_feed" nem a "arte_reels" que vêm do site (cartão branco "DENÚNCIA DO LEITOR"). A arte é feita aqui com o mesmo código do tema (o robo/denuncias.py preparar já faz sozinho):
  feed:  php /home/claude/portal-artes-feed/robo/denuncia_arte/gerar.php feed <luz ou one> "<editoria da lista>" "<titulo>" "<selo>" "<protocolo>" <foto tratada> /home/claude/portal-artes-feed/artes/denuncias/<data>/denuncia_<id>.jpg
  reels: php /home/claude/portal-artes-feed/robo/denuncia_arte/gerar.php reels <luz ou one> "<editoria>" "<titulo>" "<selo>" "<protocolo>" "" /tmp/den-<id>-arte.png  (PNG transparente, por cima do vídeo)
  <selo> = "Denúncia anônima" (sugestão: "Sugestão de leitor"; matéria: "Enviada por leitor"); se "anonima" for false, use a "assinatura" da lista. Olhe a arte (Read) antes de postar: assunto visível, título inteiro. Se vier "arte_feed_print", ela entra como 2ª imagem do carrossel, antes do convite.


SANGUE, FERIDOS E CORPOS — EMBAÇAR SEMPRE (Israel, 11/12/2026):
- Antes de montar a arte ou o Reels, OLHE a foto e vários quadros do vídeo (ffmpeg -ss em 5 a 10 pontos). Se aparecer sangue, ferimento, pessoa machucada, corpo ou animal morto/ferido:
  - Foto: censura.py foto ... --tudo (desfoque médio em tudo); se só uma parte tiver sangue, use --caixa x,y,w,h nessa parte e deixe o resto nítido.
  - Vídeo: censura.py video ... --tudo nos trechos com sangue (ou o vídeo todo, se aparecer o tempo inteiro); use --caixa quando for só uma parte do quadro.
  - Confira de novo depois de tratar: nada de sangue visível em nenhum quadro.
- A capa do site (print 16:9) também não pode mostrar sangue: escolha um quadro sem sangue ou use o tratado.

DADOS DE PESSOAS — PROTEGER SEMPRE (Israel, 10/12/2026, "para eu ter mais tranquilidade para fazer as liberações"):
- Foto ou print de DOCUMENTO com dados de pessoas (escala de serviço/quadro de horários de funcionários, lista de nomes, planilha, ofício, contracheque, prontuário, boletim, conversa de WhatsApp, CPF, telefone, endereço, matrícula, placa): EMBAÇAR o documento inteiro (nomes, horários, postos, assinaturas). Pode deixar legível só um título genérico que não identifique ninguém. Use: python3 /home/claude/portal-artes-feed/robo/censura.py foto ENTRADA SAIDA --tudo (ou --caixa x,y,w,h em cada área) e confira com Read que nada ficou legível.
- Nunca escrever no título, na arte, na legenda ou no texto do site o nome de funcionário, servidor, guarda, paciente, vizinho ou de quem enviou (só autoridade pública citada pelo cargo, ex.: "o comando da Guarda", "a Prefeitura"). Tirar também do relato publicado nomes de terceiros, telefones, CPF e matrícula.
- Escalas de segurança (Guarda, polícia, vigilância): nunca mostrar quem está em qual posto e em qual horário.
- Título pode ser forte e chamativo (sensacionalista, como o Israel pediu), mas com atribuição ("denuncia leitor", "relata servidor") e sem afirmar como fato o que é só relato.

REELS NO MÁXIMO 2:59 (Israel, 10/12/2026): o vídeo POSTADO, já com a nossa moldura e o encerramento (4,6 s), tem no máximo 2:59 (179 s). Se o vídeo da denúncia tiver mais de 172 s, resuma com o robo/video_longo.py (ver VÍDEO LONGO no REGRAS.md) ANTES de montar — inclusive no caminho de 1 vídeo. Confira a duração final com ffprobe; o robo/publicar.py recusa acima de 179 s.

TRATAMENTO OBRIGATÓRIO DA FOTO E DO VÍDEO (Israel, 06/12/2026 18h22) — vale para toda denúncia e envio do leitor, ANTES de postar:
- PALAVRÃO no áudio: sempre coberto por um bipe ("pi"). Ninguém fala palavrão no nosso vídeo.
- PESSOAS cometendo algo (infração, briga, agressão, xingamento, crime, flagrante): preservar a imagem — rosto tapado (--rostos). Pessoa só passando ao fundo não precisa.
- VEÍCULOS: sempre tapar a placa (o script faz sozinho em todo carro, moto, ônibus e caminhão).
- Se o Israel pedir na denúncia para desfocar a imagem toda ou mudar a voz: --tudo e/ou --voz.
Como fazer:
- FOTO (instagram_formato "feed"): baixe "foto_url" em /tmp/den-<id>.jpg e rode
  python3 /home/claude/portal-artes-feed/robo/censura.py foto /tmp/den-<id>.jpg /tmp/den-<id>-ok.jpg [--rostos]
  Abra /tmp/den-<id>-ok.jpg (Read) e confira: nenhuma placa legível e nenhum rosto de quem comete algo. Se sobrou, rode de novo com --caixa x,y,w,h (pixels da foto original) para tapar na mão.
  Envie a foto tratada: curl -s -X POST -H "Content-Type: image/jpeg" --data-binary @/tmp/den-<id>-ok.jpg "https://portalonenews.com.br/wp-json/portalone/v1/denuncias/<id>/foto?chave=CHAVE"
  O site troca a foto (fica tratada também na matéria). Depois faça a arte com o robo/denuncia_arte/gerar.php feed usando /tmp/den-<id>-ok.jpg (ver MODELO DA ARTE) e confira (Read) antes de postar.
- VÍDEO ("reels"): antes de montar o Reels, rode em CADA vídeo baixado
  python3 /home/claude/portal-artes-feed/robo/censura.py video /tmp/den-<id>.mp4 /tmp/den-<id>-ok.mp4 [--rostos] [--tudo] [--voz]
  e use o -ok.mp4 no lugar do original (no ffmpeg do Reels e na capa da Parte C). Confira 4 quadros do vídeo tratado (Read) antes de postar. Com 2 ou 3 vídeos, trate cada arquivo que o robo/denuncias.py baixar antes de ele montar; se não der, monte com os vídeos já tratados à mão.
- Na legenda e no texto do site, quando houver tratamento, acrescente uma linha: "As imagens foram tratadas para preservar a identidade dos envolvidos." (placas e bipe não precisam ser citados).

PARTE A — escrever o título
A1. Abra https://portalonenews.com.br/wp-json/portalone/v1/denuncias/para-titular?chave=CHAVE&x=NUMERO_ALEATORIO.
A2-0. TÍTULO DO ISRAEL MANDA (22/12/2026: ele escreveu no painel "Servidores terceirizados da Prefeitura ameaçam fazer greve geral" e o robô trocou por outro título, que afirmava a greve como certa). Se o item vier com qualquer título já preenchido (campos titulo, titulo_pub ou titulo_arte), NÃO escreva outro: mande esse mesmo texto no A3. E quando o relato for anúncio de greve, protesto ou ameaça, o título diz que "ameaçam"/"anunciam", nunca que vai acontecer, e a legenda também.
A2. Para cada uma, leia "relato", "local" e "nome" e escreva:
   - titulo: resumo jornalístico curto do relato (de 60 a 90 caracteres, 3 linhas equilibradas na arte), neutro, sem erro de português, sem acusar ninguém pelo nome e sem afirmar como fato o que é só relato, seguindo a regra QUEM ENVIA.
   - editoria: "Denúncia · " + bairro ou cidade.
   - moldura: "luz" se for em Santa Luzia; "one" se for em outra cidade.
A3. POST para https://portalonenews.com.br/wp-json/portalone/v1/denuncias/ID/titulo?chave=CHAVE&titulo=...&editoria=...&moldura=... (codifique o texto na URL). Se a resposta trouxer erro, anote em dados/erros.txt.

PARTE B — postar no Instagram do @portalonenews (logo em seguida)
B1. Abra https://portalonenews.com.br/wp-json/portalone/v1/denuncias?chave=CHAVE&robo=CODIGO&x=NUMERO_ALEATORIO. Não poste nada fora dessa lista. Confira em dados/denuncias_postadas.json e no histórico se aquele protocolo já foi postado; se já foi, só faça o passo B4 e não poste de novo. Se uma denúncia apareceu e depois sumiu da lista, NÃO a dê como postada: confira dados/denuncias_postadas.json e o histórico; se não estiver lá, anote em dados/erros.txt.
B1b. TEXTO JORNALÍSTICO: se "texto_jornalistico" vier vazio, escreva 2 a 4 parágrafos curtos (lide com o fato principal, contexto e o que aparece/é dito no vídeo), neutro, com atribuição, sem inventar nada, seguindo QUEM ENVIA. Grave em /tmp/texto-<id>.txt e envie: curl -s -X POST --data-urlencode texto@/tmp/texto-<id>.txt "https://portalonenews.com.br/wp-json/portalone/v1/denuncias/<id>/texto?chave=CHAVE".
B1c. TRAVA CONTRA DUPLICADO (Israel, 11/12/2026 — OBRIGATÓRIO): imediatamente ANTES de publicar cada denúncia (depois de montar a arte/vídeo), rode `python3 /home/claude/portal-artes-feed/robo/trava.py pegar denuncia-<id>`. Só publique se disser PEGUEI. Se disser OCUPADO ou JA POSTADO, NÃO publique (nem pelo Windsor): outro robô já está postando ou já postou. Confira também, logo antes de publicar, a lista SEM código de robô (https://portalonenews.com.br/wp-json/portalone/v1/denuncias?chave=CHAVE&x=NUMERO_ALEATORIO): se a denúncia não estiver mais lá, ela já foi postada — não publique. Se a publicação falhar e o post não sair, rode `python3 robo/trava.py soltar denuncia-<id>`.
B2. Grave a legenda (B3) em /tmp/leg.txt. Use --portal luziense quando a moldura for "luz" e --portal one quando for "one". Veja "instagram_formato":
   - "feed": faça a arte (MODELO DA ARTE) em artes/denuncias/<data>/denuncia_<id>.jpg, commit + push, e publique com ROBO_CHAVE=<chave> python3 /home/claude/portal-artes-feed/robo/publicar.py --portal <luziense ou one> --legenda-arquivo /tmp/leg.txt --imagem <link raw.githubusercontent do commit da arte> [--imagem <arte_feed_print>, se houver] --imagem https://raw.githubusercontent.com/estudioeleve/portal-artes-feed/f262e8640b24c0e23b3e6f37860ee530d0dccc32/artes/convite/convite-denuncia-2026-12-11.jpg. A última linha diz "OK <media_id> <link>". Se disser "ERRO" duas vezes, publique pelo Windsor.ai: execute_action, conector "instagram", conta "17841461417663539", ação "create_carousel_post", image_urls = [arte, arte_feed_print (se houver), convite] e anote o erro em dados/erros.txt.
   - "reels" com 2 ou 3 vídeos: rode python3 /home/claude/portal-artes-feed/robo/denuncias.py preparar '<endereço da lista B com &robo=CODIGO>' e siga o que ele pedir (escolha.json por pasta quando passar de 2 minutos: frases inteiras, a fala de cada pessoa até o fim). Olhe um quadro do meio (Read). Depois rode python3 /home/claude/portal-artes-feed/robo/encerramento.py <arquivo> /home/claude/portal-artes-feed/dados/reels/den-<id>.mp4 --portal <luziense ou one> e publique como abaixo.
   - "reels" com 1 vídeo: baixe "video_url" e faça a moldura com o robo/denuncia_arte/gerar.php reels (MODELO DA ARTE) em /tmp/den-<id>-arte.png; ffmpeg: scale=1080:1920:force_original_aspect_ratio=increase, crop=1080:1920, fps=30, overlay da /tmp/den-<id>-arte.png em 0:0, H.264 yuv420p, AAC, -movflags +faststart → /tmp/den-<id>-base.mp4. Rode python3 /home/claude/portal-artes-feed/robo/encerramento.py /tmp/den-<id>-base.mp4 /home/claude/portal-artes-feed/dados/reels/den-<id>.mp4 --portal <luziense ou one> (se o arquivo final já existir, use o que está lá). Commit + push e publique com ROBO_CHAVE=<chave> python3 /home/claude/portal-artes-feed/robo/publicar.py --portal <luziense ou one> --legenda-arquivo /tmp/leg.txt --video https://cdn.jsdelivr.net/gh/estudioeleve/portal-artes-feed@main/dados/reels/den-<id>.mp4 (se der ERRO, tente uma vez com o link raw.githubusercontent.com do commit; se der ERRO de novo, Windsor.ai "create_video_post", share_to_feed true, thumb_offset 3000). Sem música, sem efeito de som, sem convite.
B3. Legenda:
   - "📢 DENÚNCIA DO LEITOR | " + bairro ou cidade (envio do leitor/sugestão: use o "cabecalho" que vem na lista)
   - o texto jornalístico do passo B1b
   - "Relato na íntegra:" e o "relato" entre aspas, como a pessoa escreveu. Se passar de 1.500 caracteres, corte no fim de uma frase, termine com "(...)" e escreva "Leia o relato completo no site: " + "materia_url".
   - se "anonima" for false: "Denúncia feita por " + "nome" (Fabrício: "Denúncia feita por Fabrício Bom Pastor, fiscal do povo"); se for true, nunca coloque nome
   - "Protocolo " + "protocolo"
   - "O espaço está aberto para os citados se manifestarem."
   - "Viu algo errado no seu bairro? Faça sua denúncia pelo link na bio ou em portalonenews.com.br/denuncia"
   - 3 a 5 hashtags com #PortalONENews (moldura Luziense: inclua #PortalLuziense e #SantaLuzia)
B4. Logo depois de postar, POST vazio para https://portalonenews.com.br/wp-json/portalone/v1/denuncias/ID/postada?chave=CHAVE. Acrescente o id em dados/denuncias_postadas.json, registre com `python3 robo/historico.py <id> <media_id>` e faça commit + push.
B5. Poste uma atrás da outra (1 minuto entre elas basta).

PARTE C — capa do site das denúncias que só têm vídeo
C1. Abra https://portalonenews.com.br/wp-json/portalone/v1/denuncias/sem-capa?chave=CHAVE&x=NUMERO_ALEATORIO.
C2. Para cada item: baixe "video_url" e rode ffmpeg -y -ss 1 -i /tmp/den-<id>.mp4 -frames:v 1 -vf "crop='min(iw,ih*16/9)':'min(ih,iw*9/16)',scale=1280:720" -q:v 2 /tmp/capa-<id>.jpg. Abra a imagem (Read): se estiver preta, borrada ou cortando a cabeça de alguém, tente outro momento.
C3. Envie: curl -s -X POST -H "Content-Type: image/jpeg" --data-binary @/tmp/capa-<id>.jpg "https://portalonenews.com.br/wp-json/portalone/v1/denuncias/<id>/capa?chave=CHAVE". Se der erro, anote em dados/erros.txt. Não grave o print no repositório.

FIM: se o painel e o Windsor derem erro de permissão ou token, anote em dados/erros.txt, faça a Parte C mesmo assim, commit + push e encerre. Não mande resumo, aviso nem notificação. No fim, responda só com uma linha curta e não use PushNotification nem SendUserMessage.
