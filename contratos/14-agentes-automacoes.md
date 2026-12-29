# Contrato 14 — Agentes e automações

Pré-requisitos: [00](00-convencoes.md), [02](02-workspaces-marcas.md), [06](06-publicacoes.md), [09](09-estudio-ia.md).
Só sessão, headers de organização e workspace, permissão `automations.manage`.

No produto, "agente" e "automação" são a mesma coisa: instruções que rodam por horário ou manualmente.
**Nunca agenda nem publica.** Deixe isso escrito na tela.

| `autonomy` | Rótulo | O que faz |
|---|---|---|
| `suggest` | Só sugerir | Gera ideias (aparecem no histórico da IA) |
| `draft` | Criar rascunhos | Gera e salva rascunhos |
| `approval` | Enviar para aprovação | Rascunhos válidos vão para aprovação |

## Rotas

- `GET /automations` · `POST /automations` · `PATCH /automations/{id}` · `DELETE /automations/{id}`
- `POST /automations/{id}/run` → `202` (`409 automation_running`)
- `GET /automations/{id}/runs` → últimas 50

Campos: `name`, `brand_id`, `instructions` (até 2000), `autonomy`, `account_ids[]` (obrigatório na prática para `draft` e `approval`),
`quantity` (1–5), `days[]` (0 = domingo), `time` (`HH:MM`, fuso da organização), `active`.
Resposta inclui `next_run_at` (UTC ou `null`). Limite de 20 por workspace (`automation_limit`).

Rodada: `id, status (queued|running|succeeded|failed), result {generation_id, post_ids[]}, error, created_at, finished_at`.
A execução é assíncrona: consulte as rodadas de tempos em tempos enquanto houver `queued` ou `running`.
Cada rodada consome a cota de IA. Notificações: `automation.completed`, `automation.failed`.

## Telas

Menu AUTOMAÇÃO: lista com próxima execução e liga/desliga, formulário e histórico. Pode oferecer
modelos que só preenchem o formulário (estrategista = `suggest`; conteúdo da semana = `approval`).
