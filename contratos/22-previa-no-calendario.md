# 22 — Prévia da publicação no calendário

Status: **Liberado**

## Pedido

No calendário, clicar numa publicação abre uma **prévia na própria tela**, com imagem e texto, sem ir para a tela de publicação.

## Dados

Nada muda na API. `GET /api/v1/calendar` já devolve, por publicação: `text`, `title`, `status`, `format`, `link`, `scheduled_at`, `published_at`, `media[]` (`kind`, `url`, `thumbnail_url`, `alt_text`) e `targets[]` (`account.provider`, `account.username`, `account.display_name`, `text`, `status`, `external_url`, `error_message`).

Os links de mídia são assinados e valem 30 minutos: se a imagem falhar, recarregar a consulta do calendário.

## Como deve ficar

- Clique (ou Enter) num cartão abre um diálogo, nas visões mês, semana, dia, lista e kanban.
- Mostrar: imagem ou vídeo (com controles) no topo, quando houver; mais de um arquivo, permitir ver todos. Texto completo, com as quebras de linha. Rede e conta de cada destino, data e hora no fuso do usuário, status. Texto próprio do destino, quando for diferente.
- Publicada: link "Ver na rede" (`external_url`). Com falha: a mensagem de erro.
- Botões: **Abrir publicação** (vai para `/publicacoes/{id}`), **Reagendar** (só para agendada e com `posts.publish`, usando o diálogo que já existe) e **Fechar**.
- Arrastar para reagendar continua funcionando. Ctrl+clique e clique com o botão do meio continuam abrindo a publicação em outra aba.
- No celular, o diálogo cabe na tela e rola por dentro.

## Entrega

`npm run build` sem erros. Sem deploy, commit ou push. Avisar quando terminar.
