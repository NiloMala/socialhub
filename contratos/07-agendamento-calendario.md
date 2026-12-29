# Contrato 07 — Publicação, agendamento, calendário e histórico

Pré-requisito: [06](06-publicacoes.md). Base: `/api/v1`. **[org]** **[workspace]**.

## 1. Endpoints

| Método | Rota | Permissão | Sucesso |
|--------|------|-----------|---------|
| POST | `/posts/{id}/publish` | `posts.publish` | `200` `ApiData<Post>` |
| POST | `/posts/{id}/schedule` | `posts.publish` | `200` `ApiData<Post>` |
| POST | `/posts/{id}/cancel` | `posts.publish` | `200` `ApiData<Post>` |
| POST | `/posts/{id}/retry` | `posts.publish` | `200` `ApiData<Post>` |
| GET | `/calendar?from=&to=` | `posts.view` | `200` `ApiData<Post[]>` |
| POST | `/posts/import` | `posts.publish` | `201` `{ data: { created: number } }` |

- `schedule`: `{ "scheduled_at": "2027-01-10T15:00:00Z" }`, no futuro e até 1 ano. Também reagenda.
- `publish` e `schedule` aceitam `draft`, `approved`, `scheduled`, `cancelled`, `failed`.
- `cancel` vale para `scheduled` e `queued`.
- `retry` reenvia só os destinos que falharam (`failed`, `partially_published`).
- `calendar`: intervalo de até 62 dias, posts agendados ou publicados nele.

## 2. O envio é assíncrono

`publish` devolve o post em `queued`. **Atualize a cada 3 segundos** enquanto o status for `queued` ou `processing` (e pare depois de 2 minutos, mostrando "Ainda processando").

Cada destino tem seu estado: uma falha não impede os outros. Falha temporária volta para `queued` com `error_code` preenchido e novas tentativas automáticas (até 5, com intervalos crescentes). Mostre "Nova tentativa automática agendada".

O texto de `error_message` pode ser exibido.

## 3. Importação CSV

`multipart/form-data`: `file` (até 512 KB, 1 a 100 linhas) e `account_ids[]`. Colunas `scheduled_at` e `text`. Data sem fuso (`2027-01-10 15:00`) usa o fuso da organização. É tudo ou nada: erros vêm em `fields["line.3"]`.

## 4. Telas

| Rota | Conteúdo |
|------|----------|
| `/calendario` | Visões mês, semana, dia, lista e kanban (por status), filtros por marca e conta |
| no post | Publicar agora, agendar (no fuso do usuário), cancelar, tentar de novo, histórico (`/events`), link para o post publicado |
| `/publicacoes` | "Importar CSV", com modelo para baixar |

- Arrastar no calendário reagenda, só para posts `scheduled`; peça confirmação.
- Confirme antes de "Publicar agora".
- Habilite **Calendário** no menu.

## 5. Ainda não disponível

Horários recomendados, datas comemorativas, recorrência e sugestão de calendário por IA: não implemente.

## 6. Critérios de aceite

- [ ] Publicar e agendar numa conta real.
- [ ] Status atualiza sozinho.
- [ ] Cancelar, reagendar e tentar de novo.
- [ ] Importar CSV com erros por linha.

## Histórico

- 2026-12-29 — Versão inicial.
