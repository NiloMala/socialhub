# Contrato 06 — Publicações, validação, aprovação e modelos

Pré-requisitos: [00](00-convencoes.md) a [05](05-midia.md). Base: `/api/v1`. Todas as rotas exigem **[org]** e **[workspace]**. O envio em si está no [07](07-agendamento-calendario.md).

## 1. Tipos

```ts
export type PostStatus =
  | 'draft' | 'pending_approval' | 'approved' | 'scheduled' | 'queued'
  | 'processing' | 'published' | 'partially_published' | 'failed' | 'cancelled'

export interface PostTarget {
  id: Ulid
  account_id: Ulid
  account: { provider: ProviderKey; username: string; avatar_url: string | null }
  text: string | null            // null = usa o texto principal
  status: PostStatus
  external_url: string | null
  error_code: string | null
  error_message: string | null
  attempts: number
  published_at: IsoDate | null
}

export interface Post {
  id: Ulid
  brand_id: Ulid | null
  title: string | null           // uso interno, não é publicado
  text: string
  link: string | null
  utm: { source?: string; medium?: string; campaign?: string } | null
  status: PostStatus
  scheduled_at: IsoDate | null
  published_at: IsoDate | null
  created_by: Ulid | null
  agent_name: string | null   // IA ou integração que criou; null = pessoa
  created_at: IsoDate
  updated_at: IsoDate
  media: MediaAsset[]            // na ordem de publicação
  targets: PostTarget[]
}

export interface TargetValidation { target_id: Ulid; account_id: Ulid; errors: string[]; warnings: string[] }
export interface PostEvent {
  id: Ulid; type: string; message: string | null
  target_id: Ulid | null; user_id: Ulid | null; created_at: IsoDate
}
export interface ContentTemplate { id: Ulid; name: string; text: string }
```

## 2. Endpoints

| Método | Rota | Permissão | Sucesso |
|--------|------|-----------|---------|
| GET | `/posts?status=a,b&brand_id=&account_id=&search=&page=` | `posts.view` | `200` `ApiList<Post>` |
| POST | `/posts` | `posts.create` | `201` `ApiData<Post>` |
| GET | `/posts/{id}` | `posts.view` | `200` `ApiData<Post>` |
| PATCH | `/posts/{id}` | `posts.create` | `200` `ApiData<Post>` |
| DELETE | `/posts/{id}` | `posts.create` | `204` |
| POST | `/posts/{id}/duplicate` | `posts.create` | `201` `ApiData<Post>` |
| GET | `/posts/{id}/validation` | `posts.view` | `200` `ApiData<TargetValidation[]>` |
| GET | `/posts/{id}/events` | `posts.view` | `200` `ApiData<PostEvent[]>` |
| POST | `/posts/{id}/submit` | `posts.create` | `200` `ApiData<Post>` |
| POST | `/posts/{id}/approve` | `posts.approve` | `200` `ApiData<Post>` |
| POST | `/posts/{id}/reject` | `posts.approve` | `200` `ApiData<Post>` (`comment` obrigatório) |
| GET/POST | `/content-templates` | `posts.view` / `posts.create` | lista `ApiData<ContentTemplate[]>` / `201` |
| PATCH/DELETE | `/content-templates/{id}` | `posts.create` | `200` / `204` (`name` e `text` obrigatórios) |

### Criar e editar

```json
{
  "brand_id": null,
  "title": "Campanha de verão",
  "text": "Chegou! #verao",
  "link": "https://exemplo.com/produto",
  "utm": { "source": "bluesky", "medium": "social", "campaign": "verao" },
  "media_ids": ["01..."],
  "targets": [{ "account_id": "01...", "text": null }]
}
```

Na criação, `text` (pode ser `""`) e `targets` (1 a 20) são obrigatórios. No `PATCH`, envie só o que mudou; `targets` e `media_ids` substituem a lista.

**Toda edição volta o post para `draft`**, inclusive um aprovado. Só dá para editar ou excluir em `draft`, `pending_approval`, `approved`, `cancelled` e `failed`.

O link (com UTM) é acrescentado ao fim do texto na publicação, se ainda não estiver nele, e **conta no limite**.

### Erros

| `code` | HTTP | Quando |
|--------|------|--------|
| `invalid_post_status` | 409 | Ação não permitida no estado atual |
| `post_invalid` | 422 | Há erros de validação (a `message` lista) |

Salvar rascunho inválido é permitido. A validação barra o envio para aprovação, o agendamento e a publicação.

## 3. Regras Bluesky para a pré-visualização

300 caracteres visíveis (conte com `Intl.Segmenter`), 4 imagens, sem vídeo por enquanto. O back é a autoridade: mostre `errors` e `warnings` de `/validation` depois de salvar.

## 4. Telas

| Rota | Conteúdo |
|------|----------|
| `/publicacoes` | Lista com filtros por status, marca, conta e busca |
| `/publicacoes/nova`, `/publicacoes/:id` | Compositor: contas, texto, variação por conta, mídia (seletor do 05), link e UTM, pré-visualização por conta, contador, avisos |
| `/templates` | Modelos; no compositor, "Usar modelo" |

- Botões conforme permissão: sem `posts.publish`, o principal é "Enviar para aprovação".
- O papel `client` não recebe rascunhos.
- Quem aprova precisa de "Aprovar" e "Rejeitar" (com comentário) na tela do post.
- Habilite **Publicações** e **Templates** no menu.

## 5. Critérios de aceite

- [ ] Criar, editar, duplicar e excluir rascunho com imagem.
- [ ] Fluxo enviar → aprovar/rejeitar.
- [ ] Erros e avisos visíveis por conta.
- [ ] Contador correto com emojis.

## Histórico

- 2026-12-29 — Versão inicial.

## Formato e vídeo (acrescentado em 2026-12-29)

- `posts.format`: `feed` (padrão) ou `story`. Aceito em `POST`/`PATCH /posts` e devolvido no post.
- Vídeo (MP4/MOV) publica no Facebook e no Instagram, sozinho no post. No feed do Instagram vira Reels.
- Story: só Facebook e Instagram, exatamente um arquivo; o texto não é exibido.

## Trava pelo kit da marca (acrescentado em 2026-12-29)

`GET /posts/{id}/validation` e o bloqueio de publicar/agendar passam a conferir o texto contra o kit:
erro para palavra ou telefone proibido, telefone fora do kit e conta de outra marca; aviso para endereço ou preço fora do kit.
Mesma resposta de antes, sem mudança na tela. Texto dentro de imagem não é conferido; Stories não são conferidos.

## Aprovação por link (2026-12-31)

| Método | Rota | Permissão | Resposta |
|---|---|---|---|
| POST | `/posts/{id}/approval-link` | `posts.approve`, só pessoa logada | `201` `{url, message, publish_at, expires_at}` |
| DELETE | `/posts/{id}/approval-link` | `posts.approve`, só pessoa logada | `204` |

Corpo opcional: `publish_at` (exige `posts.publish`). Só `draft` e `pending_approval`; o rascunho passa a `pending_approval`. Link novo cancela o anterior; vale 7 dias e deixa de valer se o post mudar. A página pública é `/aprovar/{token}` (fora da SPA). Aprovar leva a `approved`, ou `scheduled` com data futura; pedir ajuste volta a `draft`.

Erros: `invalid_post_status` (409), `post_invalid` (422), `human_approval_required` (403 por chave de API; 422 ao agendar para YouTube).

## Links e tabela de preços (2026-12-31)

`GET /posts/{id}/validation` acrescenta em `warnings` os links `https` que não abriram (até 5, sem seguir redirecionamento, só endereços públicos). O kit aceita `products[].price` (opcional, ex.: `99,90`); preço diferente para um produto citado gera aviso no plano com kit completo.
