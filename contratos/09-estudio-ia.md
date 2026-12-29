# Contrato 09 — Estúdio IA (textos) e consumo

Pré-requisitos: [00](00-convencoes.md), [02](02-workspaces-marcas.md) e [06](06-publicacoes.md).
Só textos. Imagem e vídeo ainda não existem: mostre como "em breve", sem botões que pareçam funcionar.

Rotas em `/api/v1/ai`, com `X-Organization-Id`; as de gerações também com `X-Workspace-Id`.

## Situação — `GET /ai/status` (`posts.view`)

```json
{"data": {
  "configured": true,
  "kinds": ["caption", "ideas", "script", "rewrite", "hashtags", "translation"],
  "usage": {"period_start": "2026-12-01T00:00:00+00:00", "limit": 200, "used": 3, "remaining": 197,
            "input_tokens": 4200, "output_tokens": 1900}
}}
```

Com `configured: false`, mostre que a IA não está configurada e desative o botão de gerar.
A cota é por organização e por mês (UTC).

## Gerar — `POST /ai/generations` (`posts.create`)

| Campo | Regra |
|---|---|
| `brand_id` | obrigatório; marca do workspace |
| `kind` | `caption`, `ideas`, `script`, `rewrite`, `hashtags`, `translation` |
| `brief` | até 4000; obrigatório exceto em `rewrite` e `translation` |
| `source_text` | até 8000; obrigatório em `rewrite` e `translation` |
| `language` | até 40; obrigatório em `translation` |
| `network` | opcional (`bluesky` aplica o limite de 300 caracteres) |
| `variants` | 1 a 5 (até 10 em `ideas`); padrão 3 |

A resposta leva de alguns segundos a mais de um minuto. Mostre carregamento, bloqueie o duplo
clique e não repita a chamada automaticamente. Timeout do cliente: pelo menos 5 minutos.

`201`:

```json
{"data": {
  "id": "01jg...", "brand_id": "01jf...", "kind": "caption",
  "input": {"kind": "caption", "brief": "Liquidação de verão", "variants": 3},
  "variants": [{"text": "...", "hashtags": ["#verao"], "characters": 142,
                "over_limit": false, "forbidden_words": []}],
  "created_at": "2026-12-29T12:00:00+00:00"
}}
```

`over_limit` e `forbidden_words` devem aparecer como alerta na variação.

| Código | HTTP | Quando |
|---|---|---|
| `ai_not_configured` | 503 | Sem chave ou chave recusada |
| `ai_quota_exceeded` | 422 | Cota do mês esgotada |
| `ai_refused` | 422 | Pedido recusado; peça para reformular |
| `ai_busy` | 503 | Provedor sobrecarregado |
| `ai_failed` | 502 | Falha ou resposta incompleta |

Limite de 10 gerações por minuto por usuário (`429`).

## Histórico — `GET /ai/generations?brand_id=&page=&per_page=` (`posts.view`)

Lista paginada das gerações concluídas, da mais nova para a mais antiga.

## Telas

- Estúdio IA: marca, tipo, pedido, rede e quantidade; variações com copiar e "Criar publicação".
- "Criar publicação" abre o compositor do contrato 06 com o texto e as hashtags preenchidos. Nada é salvo nem publicado sem ação do usuário.
- Consumo do mês e histórico.

## Critérios de aceite

- [ ] Estado "não configurado" tratado.
- [ ] Cada código de erro tem mensagem própria.
- [ ] Texto gerado exibido como texto puro (nunca como HTML).
- [ ] Alertas de limite e palavra proibida visíveis.
- [ ] Sem geração automática ao abrir a tela.
## Muse (Meta) — 2026-12-29

- `GET /ai/status` traz também `providers[{id: claude|muse, configured}]` e `images{configured, formats}`.
- `POST /ai/generations` aceita `provider` opcional (`claude` ou `muse`).
- `POST /ai/images` `{brand_id, prompt, format: square|portrait|story|landscape}` → `201 {data: {id, media}}`. A imagem entra na biblioteca de mídia. Exige `posts.create` e `media.manage`; conta na cota mensal.
