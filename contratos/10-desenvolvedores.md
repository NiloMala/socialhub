# Contrato 10 — Chaves de API, webhooks e MCP

Pré-requisitos: [00](00-convencoes.md) e [03](03-equipe-convites-sessoes.md).

Telas do menu "Desenvolvedores". Todas as rotas abaixo usam a sessão, `X-Organization-Id` e a
permissão `developers.manage` (proprietário e administrador). Esconda o menu de quem não a tem.

## Chaves de API

### `GET /api-keys`

```json
{"data": [{"id": "01...", "name": "n8n", "prefix": "shk_Ab12Cd", "scopes": ["posts.view"],
           "created_at": "...", "last_used_at": null, "expires_at": null, "revoked_at": null}],
 "scopes": ["workspaces.view", "brands.view", "posts.view"]}
```

`scopes` da raiz são os que o usuário atual pode conceder.

### `POST /api-keys`

`{"name": "n8n", "scopes": ["posts.view"], "expires_in_days": 90}` (`expires_in_days` de 1 a 730, opcional).

`201` devolve a chave com `token`. **É a única vez que ele aparece**: mostre com botão de copiar,
avise o usuário e não guarde no navegador.

### `DELETE /api-keys/{id}` → `204`

Revoga na hora. Peça confirmação.

## Webhooks

### `GET /webhooks`

```json
{"data": [{"id": "01...", "url": "https://...", "events": ["post.published"], "active": true, "created_at": "..."}],
 "events": ["account.connected", "account.disconnected", "post.created", "post.approved",
            "post.scheduled", "post.published", "post.failed",
            "campaign.created", "creator.assigned", "conversion.received"]}
```

### `POST /webhooks` · `PATCH /webhooks/{id}` · `DELETE /webhooks/{id}`

`url` (HTTPS público, porta 443 ou 8443), `events`, e `active` na edição. A criação devolve
`secret` uma única vez. Máximo de 10 (`webhook_limit`).

### Entregas

- `POST /webhooks/{id}/test` → `202` (evento `webhook.test`).
- `GET /webhooks/{id}/deliveries` → últimas 100: `id, event, status, attempts, response_code, error, created_at, next_attempt_at, delivered_at`.
- `status`: `pending`, `sending`, `delivered`, `failed`.
- `POST /webhook-deliveries/{id}/resend` → `202`.

### Como o destino confere a assinatura (mostrar na tela de ajuda)

Header `X-SocialHub-Signature: t=<unix>,v1=<hex>`, onde `v1 = HMAC-SHA256(secret, t + "." + corpo)`.
Recuse se `t` tiver mais de 5 minutos. `X-SocialHub-Delivery` é o mesmo nas novas tentativas
da mesma entrega, para o destino ignorar repetições.

## API REST e MCP (telas informativas)

- Documentação: `GET /api/v1/openapi.json`. Autenticação `Authorization: Bearer shk_...`.
- Exemplo: `curl -H "Authorization: Bearer $CHAVE" https://SEU_DOMINIO/api/v1/workspaces`
- MCP (Streamable HTTP): `https://SEU_DOMINIO/mcp`, com o mesmo header. A chave precisa do escopo de cada ferramenta usada.
- Monte o domínio a partir do endereço atual da página. Não invente ferramentas nem exemplos além destes.

## Critérios de aceite

- [ ] Token e segredo exibidos só na criação, nunca persistidos no navegador.
- [ ] Escopos oferecidos vêm do campo `scopes`.
- [ ] Revogar e excluir pedem confirmação.
- [ ] Histórico de entregas com reenvio.
## Tela "Integrações" (Muse) — 2026-12-29

Usa as rotas de chaves existentes; chaves cujo nome começa com "Muse" aparecem nesta tela. Por decisão do dono do produto, o token nasce com `posts.publish` (o agente publica sozinho nas contas conectadas); o usuário pode desmarcar.
