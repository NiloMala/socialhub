# Contrato 20 — Pinterest

Segue [00-convencoes.md](00-convencoes.md) e [05](05-midia-publicacoes.md). Back pronto; falta o front.
O Pinterest fica indisponível (`available: false`) até o servidor ter as chaves.

## Conexão

Igual a LinkedIn, Threads, YouTube e TikTok:

- `GET /api/v1/social-providers` traz `pinterest` com `auth_method: "oauth"`.
- `POST /api/v1/social-accounts/pinterest/start` `{brand_id?, consent: true}` → `{data: {url}}`.
- A volta é `/contas?rede=pinterest&meta=ok&contas=1` ou `&meta=erro`.

Em `pages/accounts.tsx`, a lista de textos por rede (ajuda, botão e erro) **precisa** ganhar `pinterest`:
sem isso a tela quebra quando a rede ficar disponível.

## Pasta (board)

Todo Pin vai para uma pasta. A conta passa a ter `board_id: string | null`.

| Rota (`accounts.manage`) | Retorno |
|---|---|
| `GET /api/v1/social-accounts/{id}/boards` | `{data: [{id, name}]}` |
| `PUT /api/v1/social-accounts/{id}/board` `{board_id: string \| null}` | a conta |

Só existem em contas `pinterest` (outras: `404`). Pasta que não é da conta: `422`.

Na tela da conta do Pinterest: campo **"Pasta"** com as pastas e botão de salvar.

- Com uma pasta só, `board_id` pode ficar nulo: o back usa essa.
- Com duas ou mais e nenhuma escolhida, avise que é preciso escolher. Publicar sem escolher falha com `board_required`.
- Sem nenhuma pasta: peça para criar uma no Pinterest.

## Compositor

- Exatamente **uma imagem**; vídeo e carrossel ainda não.
- Texto de até **800** caracteres. A primeira linha vira o título (cortado em 100) e o primeiro endereço `http(s)` do texto vira o link do Pin.
- `GET /posts/{id}/validation` já devolve esses erros.

## Landing

Pinterest continua em "Em breve".
