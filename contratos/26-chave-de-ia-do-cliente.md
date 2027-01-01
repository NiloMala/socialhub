# 26 — Chave de IA do cliente

O Estúdio IA passa a usar a chave que a própria organização contrata. A chave da plataforma, se existir no `.env`, vale só para quem não cadastrou a sua.

## API

Só sessão (chave de API não entra), com `X-Organization-Id` e permissão `developers.manage`.

| Método e rota | Corpo | Resposta |
|---|---|---|
| `GET /api/v1/ai/keys` | — | `data[{provider, connected, hint, updated_at}]` para `claude` e `muse` |
| `PUT /api/v1/ai/keys/{provider}` | `api_key` | a mesma lista (10 tentativas por minuto) |
| `DELETE /api/v1/ai/keys/{provider}` | — | 204 |

A chave é guardada criptografada e nunca é devolvida; `hint` são os 4 últimos caracteres.

Erros: `invalid_ai_key` (422, recusada pela Anthropic), `ai_key_unchecked` (503). A chave do Claude é conferida ao salvar; a do Muse só no primeiro uso.

`GET /api/v1/ai/status`: cada item de `providers` traz `own_key`. Com chave própria, a geração não consome a cota do plano nem registra custo da plataforma.

## Front

Feito: `components/ai-keys.tsx` no Estúdio IA.

## Histórico

- 2027-01-01: criado.
