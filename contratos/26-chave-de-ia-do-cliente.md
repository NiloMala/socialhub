# 26 — Chave de IA do cliente

O Estúdio IA passa a usar a chave que a própria organização contrata. A chave da plataforma, se existir no `.env`, vale só para quem não cadastrou a sua.

## API

Só sessão (chave de API não entra), com `X-Organization-Id` e permissão `developers.manage`.

| Método e rota | Corpo | Resposta |
|---|---|---|
| `GET /api/v1/ai/keys` | — | `data[{provider, connected, hint, updated_at}]` para `claude`, `muse`, `gpt` e `gemini` |
| `PUT /api/v1/ai/keys/{provider}` | `api_key` | a mesma lista (10 tentativas por minuto) |
| `DELETE /api/v1/ai/keys/{provider}` | — | 204 |

A chave é guardada criptografada e nunca é devolvida; `hint` são os 4 últimos caracteres.

Erros: `invalid_ai_key` (422, recusada pelo fornecedor), `ai_key_unchecked` (503). As chaves do Claude, do GPT e do Gemini são conferidas ao salvar; a do Muse só no primeiro uso. GPT e Gemini geram só textos.

`POST /api/v1/ai/generations` aceita os mesmos quatro valores em `provider`.

`GET /api/v1/ai/status`: cada item de `providers` traz `own_key`. Com chave própria, a geração não consome a cota do plano nem registra custo da plataforma.

## Front

Feito: `components/ai-keys.tsx` no Estúdio IA.

## Histórico

- 2027-01-01: criado.
- 2026-12-31: provedores `gpt` e `gemini`; o front escolhe a IA numa lista.
