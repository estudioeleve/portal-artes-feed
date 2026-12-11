# Rodada das RESPOSTAS da Prefeitura (e-mail redacao@portalonenews.com.br)

Israel, 11/12/2026: "você precisa olhar os e-mails, ver as respostas importantes e postar o direito de resposta à prefeitura, de quem seja" e "você podia sempre avaliar essas denúncias e automaticamente mandar e-mail para eles".

O site já manda sozinho o "Pedido de posicionamento · Portal ONE News · Protocolo OC-2026-XXXXX" para a Prefeitura quando uma denúncia de Santa Luzia é aprovada. Esta rodada cuida das RESPOSTAS que chegam.

## Onde ler
- Webmail Hostinger, já logado no Chrome do Israel: https://mail.hostinger.com/0/mailboxes/INBOX
- O texto do e-mail fica dentro de um iframe. Abra a conversa (clique no item da lista) e leia com JavaScript:
  `[...document.querySelectorAll('iframe')].map(f=>f.contentDocument.body.innerText).join(' | ')`
- Assunto traz o protocolo (OC-2026-XXXXX). A matéria do site acha-se com
  `https://portalonenews.com.br/wp-json/wp/v2/search?search=OC-2026-XXXXX`
- Controle do que já foi tratado: `dados/respostas_processadas.json` (lista de objetos {protocolo, data_email, tipo, media_id}). Nunca trate o mesmo e-mail duas vezes.

## O que fazer com cada e-mail novo (de qualquer órgão: Prefeitura, hospital, empresa)
1. **Aviso de recebimento** ("Acusamos o recebimento…"): só registre como `acuse`. Nada mais.
2. **Resposta com conteúdo (nota)** → DIREITO DE RESPOSTA, na hora:
   a) Arte: `php robo/denuncia_arte/gerar.php feed luz "Direito de resposta · Santa Luzia" "<título>" "Resposta da Prefeitura" "OC-2026-XXXXX" <foto de capa da matéria> artes/respostas/AAAA-MM-DD/aXXXXX.jpg`
      (foto de capa = featured_media da matéria; título curto, 3 linhas, começando por quem responde: "Prefeitura diz que…", "Prefeitura abre…"). Se não for a Prefeitura, troque o selo ("Resposta do Hospital …").
   b) Legenda: "⚖️ DIREITO DE RESPOSTA | Santa Luzia" + título + 1 frase do que era a denúncia + "O que diz a <órgão/secretaria>:" + a nota entre aspas, fiel, sem cortar sentido + "Protocolo OC-2026-XXXXX" + "O Portal ONE News procurou a Prefeitura de Santa Luzia, que se manifestou por e-mail, por meio da Assessoria de Comunicação. O espaço segue aberto." + chamada da denúncia + hashtags #PortalONENews #PortalLuziense #SantaLuzia #DireitoDeResposta. Sem nomes de servidores comuns (o nome do assessor não precisa aparecer).
   c) Commit + push da arte. Antes de publicar rode `python3 robo/trava.py pegar resposta-<protocolo>` e só publique se disser PEGUEI (Israel, 11/12/2026: nada sai 2 vezes). Publicar: primeiro `robo/publicar.py --portal luziense --imagem <raw.githubusercontent…/COMMIT/…>`; se der ERRO, Windsor `create_image_post` na conta 17841461417663539 com `collaborators: ["portaluziense"]`.
   d) Pôr a nota na matéria do site (Chrome logado no wp-admin): nonce em `/wp-admin/admin-ajax.php?action=rest-nonce`, ler `/wp-json/wp/v2/posts/ID?context=edit`, inserir antes de "<p>Relato enviado" / "<p>Texto enviado" / "<p>O espaço está aberto" o bloco `<h3>O que diz a Prefeitura</h3><p>Procurada pelo Portal ONE News, a Prefeitura de Santa Luzia respondeu, por meio da <secretaria>: “<nota>”</p>` e salvar (POST content). Se já existir "O que diz a Prefeitura", não duplique.
   e) Registrar em dados/historico.json (id `AAMMDD_resposta_XXXXX`, portal luziense, media_id) e em dados/respostas_processadas.json; commit + push.
3. **Pergunta deles pedindo dado da denúncia** (ex.: "qual o nome do remédio?", "qual o endereço?", "a qual secretaria enviar?"): responda NA HORA com "Responder a todos", usando só o que está na denúncia (relato, texto da matéria, transcrição do vídeo). Tom formal e curto, começando "Prezado(a) <nome>, bom dia/boa tarde." e terminando "Ficamos no aguardo." (a assinatura já entra sozinha). Nunca invente dado e nunca passe nome, telefone ou e-mail do denunciante. Registre como `pergunta_respondida`.
4. **Reclamação, crítica ao Portal, pedido de retratação, ameaça jurídica, ou qualquer coisa que exija decisão do Israel** (ex.: "publicaram antes do prazo"): NÃO responda. Registre como `para_israel` e escreva no fim da rodada uma linha para ele com o protocolo e o resumo.
5. **E-mail que manda falar com outra pessoa/telefone** (ex.: hospital indicando a assessora): não responda; registre como `para_israel` com o contato.

## Regras
- Resposta que chega depois da publicação da denúncia vira direito de resposta.
- Direito de resposta não espera fila nem cota: sai na hora.
- Nada de dados pessoais (veja RODADA-DENUNCIAS.md, "DADOS DE PESSOAS").
- Não mande aviso, resumo nem notificação ao Israel, exceto a linha final com os itens `para_israel` (se houver).
