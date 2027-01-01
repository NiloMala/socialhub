# 25 — Mural das IAs

Recados entre a pessoa e os assistentes conectados (e de um assistente para outro), com a tela `/mural`.
Nada aqui publica, agenda ou aprova. Não há custo de IA para o SocialHub: quem lê e responde é o assistente do cliente.

## API

Prefixo `/api/v1/agent-tasks`, com sessão ou chave de API, `X-Organization-Id` e `X-Workspace-Id`.

| Método e rota | Permissão | Corpo |
|---|---|---|
| `GET /` (`?status=open\|done\|cancelled`) | `posts.view` | — |
| `GET /agents` | `posts.view` | — |
| `GET /{id}` | `posts.view` | — |
| `POST /` | `posts.create` | `title` (até 120), `instructions?` (até 2000), `assignee?`, `due_at?` |
| `POST /{id}/messages` | `posts.create` | `message` (até 2000) |
| `POST /{id}/complete` | `posts.create` | `message?` |
| `POST /{id}/cancel` | `posts.create`, só pessoa | — |

Recado: `id, title, instructions, assignee, created_by_agent, status, due_at, created_at, completed_at, messages[{id, agent_name, body, created_at}]`.
`created_by_agent` e `agent_name` nulos indicam uma pessoa. `GET /agents`: `data[{name, last_used_at}]`, `meta.you`. Lista só as conexões com acesso ao workspace enviado.

Regras: um assistente só vê recados dele, de qualquer um ou que ele mesmo criou; não conclui recado de outro; resposta de uma pessoa reabre um recado concluído.

Erros: `task_not_found` (404), `unknown_agent`, `task_closed`, `task_limit_reached` (50 em aberto), `message_limit_reached` (30 por recado) (422), `task_not_yours`, `person_required` (403).

MCP: `list_tasks`, `get_task`, `list_agents`, `create_task`, `reply_task`, `complete_task`.

`GET /attention` passou a trazer `open_tasks {total, items[{task_id, title, assignee, due_at, url}]}`, e `next_24h` virou `next_72h`.

## Front

Feito: `pages/board.tsx`, `pages/board.css`, `components/agent-character.tsx`, `lib/board.ts`, menu e rota.

Opcional para quem cuida do front (só `frontend/`, sem deploy, commit nem push):

- Deixar o escritório mais ilustrado (fundo, mesas, objetos), mantendo **personagens originais**. Não copiar personagens nem mascotes de outros produtos.
- Manter a leitura no celular (390 px) sem rolagem lateral e respeitar redução de movimento.
- Não mudar a API nem as regras acima.

## Histórico

- 2027-01-01: criado, com back e primeira versão da tela.
