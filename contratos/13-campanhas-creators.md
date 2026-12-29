# Contrato 13 — Campanhas, creators e conversões

Pré-requisitos: [00](00-convencoes.md), [02](02-workspaces-marcas.md), [06](06-publicacoes.md).
Headers de organização e workspace. Ler: `campaigns.view`. Alterar: `campaigns.manage`.
Valores em centavos, datas `YYYY-MM-DD`. Listas sem paginação (até 500).

## Creators

- `GET /creators?search=&status=` — ordenado por receita gerada (ranking), cada um com `results{clicks, conversions, revenue_cents, commissions_cents}`.
- `GET /creators/{id}` · `POST /creators` · `PATCH /creators/{id}` · `DELETE /creators/{id}`

Campos: `name` (obrigatório), `email`, `phone`, `location`, `niches[]`, `handles[{network, handle}]`,
`audience_size`, `status` (`invited`, `active`, `paused`), `commission_type` (`none`, `percent`, `fixed`),
`commission_value`, `notes`.

`commission_value`: em `percent`, centésimos de por cento (`1000` = 10%; máximo 10000); em `fixed`, centavos por venda.

## Campanhas

- `GET /campaigns` · `POST /campaigns` · `PATCH /campaigns/{id}` · `DELETE /campaigns/{id}` (`409 campaign_has_conversions`)
- Campos: `name`, `brand_id`, `type` (`physical_product`, `digital_product`, `service`, `launch`, `affiliate`, `ecommerce`, `event`, `leads`, `branding`), `objective`, `product`, `target_audience`, `budget_cents`, `revenue_goal_cents`, `starts_on`, `ends_on`, `status` (`draft`, `active`, `completed`, `canceled`).

`GET /campaigns/{id}` acrescenta:

```json
{"results": {"clicks": 1, "conversions": 1, "revenue_cents": 20000, "fees_cents": 1000, "commissions_cents": 2000,
             "cost_cents": 3000, "roi": 5.6667, "revenue_goal_progress": null, "posts": 0},
 "creators": [{"creator_id": "...", "name": "Ana", "briefing": null, "fee_cents": 1000, "results": {}}],
 "deliverables": [], "links": [], "post_ids": []}
```

`roi: null` = "indisponível", nunca 0.

## Participantes, publicações, entregas e links

| Rota | Corpo |
|---|---|
| `PUT /campaigns/{id}/creators/{creatorId}` | `briefing`, `fee_cents` |
| `DELETE /campaigns/{id}/creators/{creatorId}` | — |
| `PUT` / `DELETE /campaigns/{id}/posts/{postId}` | — |
| `POST /campaigns/{id}/deliverables` | `creator_id` (participante), `title`, `due_on` |
| `PATCH /deliverables/{id}` | `title`, `due_on`, `url`, `status` (`requested`, `submitted`, `approved`, `rejected`, `published`) |
| `POST /campaigns/{id}/links` | `target_url`, `creator_id`, `coupon` (letras, números, `-`, `_`) |

Cada link tem `code`, `short_url`, `coupon`, `clicks`. Botão de copiar o `short_url`.

## Registrar venda — `POST /conversions`

`external_id` (número do pedido), `amount_cents`, `code` **ou** `coupon`, `occurred_at` opcional.
`201` novo; `200` com `"duplicate": true` se o pedido já existia (mostre como "já registrado").

## Telas

Menu OPERAÇÃO → Campanhas (lista, detalhe com abas resultados/creators/entregas/links/publicações) e Creators (ranking e ficha).
Clique não é venda: mostre separados. O portal do creator ainda não existe: não crie telas para ele.
