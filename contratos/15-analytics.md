# Contrato 15 — Analytics

Pré-requisitos: [00](00-convencoes.md), [04](04-contas-sociais.md), [06](06-publicacoes.md).
Headers de organização e workspace, permissão `analytics.view`.

## `GET /analytics?from=&to=&brand_id=&provider=`

Padrão: últimos 30 dias; máximo de um ano.

```json
{"data": {
  "period": {"from": "...", "to": "..."},
  "accounts": [{"account_id": "...", "provider": "bluesky", "username": "a.bsky.social", "followers": 14,
                "followers_growth": 4, "series": [{"day": "2026-12-29", "followers": 10}]}],
  "totals": {"likes": 3, "replies": 1, "reposts": 0, "quotes": 0, "bookmarks": null, "engagement": 4},
  "posts_published": 1, "posts_measured": 1,
  "top_posts": [{"post_id": "...", "provider": "bluesky", "username": "...", "text": "...", "url": "...",
                 "published_at": "...", "likes": 3, "replies": 1, "reposts": 0, "quotes": 0, "bookmarks": null, "engagement": 4}],
  "best_hours": null,
  "unavailable": ["reach", "impressions", "views", "clicks"]
}}
```

- **`null` é "indisponível", nunca 0.** As métricas de `unavailable` devem aparecer como "a rede não informa".
- `engagement` = curtidas + respostas + reposts + citações. Não calcule taxa de engajamento.
- `best_hours` só vem com 5 publicações medidas ou mais: `[{"hour": 8, "posts": 3, "average_engagement": 4.3}]`.
- Os dados são coletados a cada 6 horas; diga isso na tela.

## `GET /analytics/export` → CSV (mesmos filtros)

Baixe pelo navegador com a sessão.

## Mudança no contrato 08

No `/dashboard`, `metrics.engagement` e `metrics.followers_growth` passam a ter valor quando houver coleta.
