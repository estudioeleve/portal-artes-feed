# FILA DO ISRAEL — `dados/pendentes.json` (Israel, 22/12/2026: "antes era tão tranquilo")

O que aconteceu em 22/12: posts que o Israel aprovou ao meio-dia (direito de resposta da PBH, Reels da Itapecerica, 6 releases do Grupo Balo) foram para `dados/pendentes.json` e a rodada das 13h10 não publicou nenhum. Saíram só às 13h27, à mão. **Isso não pode se repetir.**

## Regra
- `dados/pendentes.json` é a FILA DO ISRAEL. Tudo que está lá já foi APROVADO por ele e tem que sair NA HORA, antes de qualquer outra coisa da rodada (antes do plantão, das denúncias e do radar).
- Os robôs de denúncia (minutos 22, 37 e 52) e o robô de notícias (minuto 07) conferem a fila em TODA rodada. Assim nada espera mais de 15 minutos.
- A fila não conta na cota por hora.

## Como publicar cada item (um de cada vez, na ordem da lista)
1. `python3 robo/trava.py pegar fila-<id> --minutos 120` — só continue se disser PEGUEI (outro robô pode estar publicando o mesmo item).
2. Grave `legenda` em /tmp/leg.txt.
3. Imagem: `ROBO_CHAVE=<chave do prompt> python3 robo/publicar.py --portal <portal> --legenda-arquivo /tmp/leg.txt --imagem <url_arte>`
   (se o item não tiver `url_arte`, use `https://raw.githubusercontent.com/estudioeleve/portal-artes-feed/main/<arte>`).
   Vídeo/Reels (`tipo: "reels"` ou campo `url_video`): troque `--imagem` por `--video <url_video>`. **Não rode encerramento.py nem edite o vídeo**: o vídeo da fila já vem pronto, com moldura e encerramento.
   Collab: o publicar.py coloca sozinho pela moldura (`--portal luziense` → @portaluziense etc.; `one` → sem collab). Se o item tiver `collab` diferente, use `--collab <perfis>`.
4. Saiu `OK <media_id> <link>`: registre `python3 robo/historico.py <id> <media_id>`, TIRE o item de `dados/pendentes.json`, commit + push na hora.
5. Deu ERRO: tente uma vez de novo; se falhar, deixe o item na fila, rode `python3 robo/trava.py soltar fila-<id>` e anote o erro exato em `dados/erros.txt` (data, hora, id). A próxima rodada tenta de novo.
6. Itens da fila podem sair com 1 a 2 minutos entre eles (são pedidos do Israel), não precisam esperar 12 minutos.
7. Se o item tiver o campo `instrucao`, siga o que está nele.

Item de data anterior a hoje continua valendo: publique também (o Israel aprovou e ainda não saiu).
