# Contrato 17 — Planos, teste grátis e pagamento (front)

Substitui a regra "não há pagamento" do [contrato 11](11-planos-administracao.md). Leia também o [00](00-convencoes.md).
O pagamento é sempre no site do Mercado Pago: **nunca** crie campo de cartão.

## Regras gerais

- Preços, limites e nomes vêm da API. Não escreva valores fixos no código. Centavos → `R$ 29,90`.
- Com a cobrança desligada, `GET /plans` vem vazio e `billing_enabled` é `false`: mantenha a tela atual, sem preços.
- Não prometa o que não existe: aprovação por link, WhatsApp, white-label, relatório para cliente e IA. A landing lista só as redes que já lista hoje.

## Planos — `GET /plans` (público)

Cada plano: `id, slug (essencial|pro|agencia), name, description, price_cents` (mensal), `annual_price_cents`
(valor **por mês** no anual), `per_brand: true`, `position`, `limits{}`, `features{kit, api_publish, webhooks}`.

- Preços e `social_accounts`, `posts_per_month`, `storage_mb`, `ai_generations` são **por marca**; `members` é total.
  `null` = sem limite (pode escrever "ilimitados" só nos planos `per_brand`).
- `features.kit`: `words` = "Trava de palavras proibidas"; `full` = "Trava completa: palavras, telefones e links".
- `features.api_publish`: `false` = "Agente cria rascunho e envia para aprovação"; `true` = "Agente publica e agenda".
- `features.webhooks: true` = "Webhooks". Não mostre `ai_generations` enquanto a IA não estiver ligada.

## Landing

Seção de planos com seletor **Anual / Mensal** (anual marcado), destaque em `pro`, e:
"Preço por marca. Teste 14 dias grátis, sem cartão. Cancele quando quiser." Botões levam a `/cadastro`.
No anual: "5 a 9 marcas: 10% de desconto. 10 ou mais: 20%." Mostre também o total anual por marca (12 ×).

## Assinatura (`/configuracoes/assinatura`)

`GET /billing` (`organization.view`): `plan`, `subscription` (`status, blocked, cycle, brands, trial_ends_at,
current_period_end, grace_ends_at`), `billing_enabled`, `usage{nome: {used, limit}}`.

| Situação | Mostrar |
|---|---|
| `trialing` | Dias restantes até `trial_ends_at` e botão de assinar |
| `trialing` e `blocked` | "Seu teste terminou. Assine para publicar. Seus dados continuam aqui." |
| `active` | Plano, ciclo, marcas, próxima cobrança ou fim do período, botão cancelar (com confirmação) |
| `past_due` | "Não conseguimos cobrar. Regularize até `grace_ends_at`." |
| `canceled` | "Cancelado. Acesso até `current_period_end`." e botão de assinar |
| `subscription: null` | Tela atual (conta sem cobrança) |

Uso: barra por recurso; aviso a partir de 80%. `limit: null` = só o número usado.

Com `billing.manage`:

1. Escolher plano, ciclo e número de marcas (mínimo: `usage.brands.used`, ou 1).
2. A cada mudança, `GET /billing/quote?plan_id=&cycle=monthly|annual&brands=` → `{amount_cents, discount_percent}`.
   No anual é o valor de 12 meses, pago de uma vez; no mensal, o de cada mês.
3. `POST /billing/checkout` `{plan_id, cycle, brands, payer_email?}` → `{checkout_url}`; redirecione com `window.location`.
   Campo "E-mail da sua conta do Mercado Pago", já preenchido com o e-mail do usuário (só importa no mensal).
   No mensal, avise: "a mensalidade anterior é encerrada quando a nova for confirmada".
4. Na volta (`?pagamento=retorno`), chame `POST /billing/sync` e mostre "Pagamento em confirmação" enquanto
   o status não for `active`, com botão "Atualizar". Não declare pago pelo retorno.
5. Cancelar: `POST /billing/cancel`. Os dois POSTs devolvem o mesmo corpo do `GET /billing`.

## Erros

| `code` | HTTP | Mostrar |
|---|---|---|
| `plan_limit_reached` | 422 | Mensagem da API e link para Assinatura (também ao agendar, publicar, enviar arquivo e conectar conta) |
| `subscription_inactive` | 402 | Idem |
| `plan_feature_unavailable` | 422 | Mensagem da API (criação de token e webhook) |
| `brands_exceed_plan`, `change_not_supported`, `plan_unavailable`, `nothing_to_cancel` | 409/422 | Mensagem da API |
| `payment_unavailable` | 502/503 | Mensagem da API |

Em **Integrações**, se `plan.features.api_publish` for `false`, desmarque e desabilite "publicar".

## Critérios de aceite

- [ ] Sem cobrança ligada, nada muda na landing nem na assinatura.
- [ ] Nenhum preço fixo no código; nenhum campo de cartão.
- [ ] `npm run build` sem erros. Sem deploy e sem `git push`.
