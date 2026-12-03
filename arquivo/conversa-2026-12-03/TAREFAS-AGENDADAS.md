# Tarefas agendadas (robôs) — como estavam em 03/12/2026

⚠️ Os arquivos desta pasta têm as CHAVES dos robôs (CHAVE das denúncias e ROBO_CHAVE do painel da Eleve).
Não publique, não mande para ninguém e nunca coloque no GitHub (o repositório é público).

| Arquivo | Nome da tarefa | Quando roda (horário de Brasília) | Modelo |
|---|---|---|---|
| 1-robo-noticias.txt | Robô de notícias do Portal ONE News (diário) | todo dia, aos 7 min de cada hora, das 6h às 23h (`CRON_TZ=America/Sao_Paulo 7 6-23 * * *`) | Opus |
| 2-robo-denuncias.txt | Denúncias do leitor — Portal ONE News (na hora) | aos 37 min de cada hora, das 6h às 23h (`CRON_TZ=America/Sao_Paulo 37 6-23 * * *`) | Opus |
| 3-painel-instagram.txt | Atualizar painel Instagram — Portal ONE News | todo dia às 6h07 (`CRON_TZ=America/Sao_Paulo 7 6 * * *`) | Sonnet |
| 4-portal-usa.txt | Portal USA - rodada de notícias | aos 13 min de cada hora, das 5h às 23h de Nova York (`CRON_TZ=America/New_York 13 5-23 * * *`) | Opus |

Conectores ligados nas tarefas: Windsor.ai, Canva, Claude Docs, Supabase, HubPost, Claude Code Remote.
Todas com aprovação automática ("Automatically approve") e sem notificação (push e e-mail desligados).

Para recriar numa conta nova: peça ao Claude "crie estas tarefas agendadas" e anexe estes arquivos.
Antes disso, na conta nova, é preciso:
1. Conectar o GitHub (repositórios estudioeleve/portal-artes-feed e estudioeleve/portal-usa, com permissão de escrita).
2. Conectar o Windsor.ai (Instagram 17841461417663539), Canva, Gmail etc.
3. Recriar no ambiente de nuvem o segredo de rede da Meta (graph.facebook.com) — é a chave do app "Robo Portal ONE"
   (usuário do sistema RoboPortalONE no Business da Meta). Essa chave NÃO está aqui: gere uma nova no Meta Business
   e cole você mesmo nos "Segredos de rede" do ambiente.
