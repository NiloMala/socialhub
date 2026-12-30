# Contrato 11 — Planos, assinatura e administração global

Pré-requisitos: [00](00-convencoes.md) e [03](03-equipe-convites-sessoes.md).

**Atualizado pelo [contrato 17](17-planos-pagamento.md), que trata de pagamento.** Antes dele não havia pagamento. Não crie checkout, cartão, botão "assinar" ou "comprar créditos".
A assinatura é atribuída pelo administrador da plataforma. Não mostre preços que a API não devolva.

## Planos públicos — `GET /plans` (sem autenticação)

```json
{"data": [{"id": "01...", "slug": "starter", "name": "Starter", "description": null,
           "price_cents": 9900, "currency": "BRL", "public": true, "position": 2,
           "limits": {"workspaces": null, "brands": 3, "social_accounts": null, "members": null,
                      "posts_per_month": null, "storage_mb": null, "ai_generations": null, "api_keys": null}}]}
```

Pode vir vazio: mostre "Planos em breve". `price_cents: null` = "Sob consulta".
Limite `null` = o plano não define limite: não escreva "ilimitado", apenas omita a linha.

## Assinatura da organização — `GET /billing` (`organization.view`)

```json
{"data": {
  "plan": {"slug": "free", "name": "Free", "limits": {}},
  "subscription": null,
  "usage": {"workspaces": {"used": 1, "limit": null}, "brands": {"used": 2, "limit": 3},
            "social_accounts": {}, "members": {}, "posts_per_month": {}, "storage_mb": {}, "api_keys": {}}
}}
```

`subscription` quando existe: `status` (`trialing`, `active`, `past_due`, `canceled`), `blocked`,
`trial_ends_at`, `current_period_end`, `grace_ends_at`. O consumo de IA vem do `/ai/status`.
Com `blocked: true`, mostre um aviso fixo: os dados continuam visíveis, mas criar e publicar ficam bloqueados.

## Erros novos em qualquer tela de criação

| Código | HTTP | Ação |
|---|---|---|
| `plan_limit_reached` | 422 | Mostrar a mensagem e link para Assinatura |
| `subscription_inactive` | 402 | Idem |

## Administração global

Só para `is_platform_admin: true` no `/me`; para os demais a API responde `404`.
Sem headers de organização.

| Rota | Conteúdo |
|---|---|
| `GET /admin/overview` | `organizations, users, subscriptions{status: n}, mrr_cents, social_accounts_connected, publications_published_month, publications_failed_month, success_rate (0–1), ai_cost_usd_month, storage_bytes, queue_pending, queue_failed, webhooks_failed_month` |
| `GET /admin/organizations?search=&page=` | `id, name, created_at, plan{id,slug,name}, subscription, members, social_accounts, storage_mb, ai_cost_usd_month` |
| `PUT /admin/organizations/{id}/subscription` | `plan_id`, `status`, `trial_ends_at` (obrigatório em `trialing`), `current_period_end`, `grace_ends_at` |
| `GET /admin/plans` | todos os planos |
| `PATCH /admin/plans/{id}` | `name, description, price_cents, currency, public, limits{}` |
| `GET /admin/audit-logs?organization_id=&page=` | `id, action, organization_id, user_id, subject_type, subject_id, created_at` |

`mrr_cents` é a soma dos preços das assinaturas ativas, não dinheiro recebido: rotule assim.
`null` em métricas = "indisponível".

## Critérios de aceite

- [ ] Nenhuma tela de pagamento.
- [ ] Bloqueio e limites tratados nas telas de criação.
- [ ] Área de administração invisível para quem não é administrador.
