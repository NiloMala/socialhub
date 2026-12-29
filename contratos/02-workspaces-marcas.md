# Contrato 02 — Workspaces, marcas e Brand Kit

Pré-requisitos: [00](00-convencoes.md) e [01](01-autenticacao-organizacao.md). Base: `/api/v1`.

## 1. Entrega esperada do front

Telas de workspaces, marcas e Brand Kit, e o seletor de workspace do header funcionando de verdade.

## 2. Tipos

```ts
export interface Workspace {
  id: Ulid
  name: string
  slug: string              // não muda ao renomear
  brands_count: number
  created_at: IsoDate
}

export interface Brand {
  id: Ulid
  workspace_id: Ulid
  name: string
  description: string | null
  website: string | null
  created_at: IsoDate
  updated_at: IsoDate
}

export interface BrandKit {
  brand_id: Ulid
  institutional_description: string | null
  target_audience: string | null
  tone_of_voice: string | null
  differentials: string[]
  products: { name: string; description: string | null }[]
  colors: { name: string | null; hex: string }[]
  fonts: { name: string; usage: 'heading' | 'body' | 'accent' | null }[]
  recommended_words: string[]
  forbidden_words: string[]
  approved_examples: { title: string | null; content: string }[]
  updated_at: IsoDate | null   // null = nunca foi salvo
}
```

Logotipo e referências visuais **não fazem parte deste contrato**: chegam no 05, com a biblioteca de mídia.

## 3. Workspaces — **[org]**

| Método | Rota | Permissão | Sucesso |
|--------|------|-----------|---------|
| GET | `/workspaces` | `workspaces.view` | `200` `ApiList<Workspace>` (ordem por nome) |
| POST | `/workspaces` | `workspaces.manage` | `201` `ApiData<Workspace>` |
| GET | `/workspaces/{id}` | `workspaces.view` | `200` `ApiData<Workspace>` |
| PATCH | `/workspaces/{id}` | `workspaces.manage` | `200` `ApiData<Workspace>` |
| DELETE | `/workspaces/{id}` | `workspaces.manage` | `204` |

Corpo de criação e edição: `{ "name": "Clientes de varejo" }` — obrigatório, 2 a 120 caracteres, único na organização.

Erros ao excluir (`409`):

| `code` | Quando |
|--------|--------|
| `last_workspace` | É o único workspace da organização |
| `workspace_not_empty` | Ainda há marcas nele |

## 4. Marcas — **[org]** **[workspace]**

Todas as rotas exigem os dois headers. A marca só é visível no workspace dela; em outro, `404`.

| Método | Rota | Permissão | Sucesso |
|--------|------|-----------|---------|
| GET | `/brands?search=&page=&per_page=` | `brands.view` | `200` `ApiList<Brand>` (ordem por nome) |
| POST | `/brands` | `brands.manage` | `201` `ApiData<Brand>` |
| GET | `/brands/{id}` | `brands.view` | `200` `ApiData<Brand>` |
| PATCH | `/brands/{id}` | `brands.manage` | `200` `ApiData<Brand>` |
| DELETE | `/brands/{id}` | `brands.manage` | `204` |

| Campo | Regra |
|-------|-------|
| `name` | Obrigatório na criação, 2 a 120, único no workspace |
| `description` | Opcional, até 500 |
| `website` | Opcional, URL `http` ou `https`, até 255 |

No `PATCH`, envie só o que mudou. `search` procura no nome.

Erros novos: `400 workspace_required` (bug do front) e `404 workspace_not_found` (recarregue `/me` e escolha outro workspace).

## 5. Brand Kit — **[org]** **[workspace]**

| Método | Rota | Permissão | Sucesso |
|--------|------|-----------|---------|
| GET | `/brands/{id}/kit` | `brands.view` | `200` `ApiData<BrandKit>` |
| PUT | `/brands/{id}/kit` | `brands.manage` | `200` `ApiData<BrandKit>` |

Marca sem kit salvo devolve textos `null`, listas vazias e `updated_at: null`.

O `PUT` **substitui o kit inteiro**: envie todos os campos, menos `brand_id` e `updated_at`. Texto vazio pode ser `null`; lista vazia é `[]`.

| Campo | Limite |
|-------|--------|
| `institutional_description` | 4000 caracteres |
| `target_audience`, `tone_of_voice` | 2000 caracteres |
| `differentials` | 20 itens de 200 |
| `products` | 50 itens; `name` obrigatório (120), `description` (1000) |
| `colors` | 12 itens; `hex` obrigatório no formato `#RRGGBB`, `name` (40) |
| `fonts` | 6 itens; `name` obrigatório (80), `usage` `heading`, `body`, `accent` ou `null` |
| `recommended_words`, `forbidden_words` | 100 itens de 60, sem repetidos |
| `approved_examples` | 20 itens; `content` obrigatório (3000), `title` (120) |

Erros de itens vêm com o índice: `fields["colors.0.hex"]`.

## 6. Telas

| Rota | Conteúdo |
|------|----------|
| `/configuracoes/workspaces` | Lista com quantidade de marcas, criar, renomear, excluir com confirmação |
| `/marcas` | Lista com busca e paginação, do workspace ativo; estado vazio com "Criar marca" |
| `/marcas/:id` | Dados da marca e Brand Kit em seções ou abas, com um botão "Salvar" para o kit |

- Sem a permissão de gerenciar, a tela fica somente leitura.
- Depois de criar, renomear ou excluir workspace, recarregue `/me`.
- Ao trocar de workspace, limpe o cache de dados do workspace e, em `/marcas/:id`, volte para `/marcas`.
- Avise antes de sair do Brand Kit com alterações não salvas.
- No menu lateral, habilite **Marcas**.

## 7. Critérios de aceite

- [ ] Criar, renomear e excluir workspace, com os erros `409` explicados.
- [ ] CRUD de marcas com busca.
- [ ] Brand Kit salva e reaparece após recarregar.
- [ ] Trocar de workspace mostra só as marcas dele.
- [ ] Erros aparecem no item certo das listas.

## Histórico

- 2026-12-29 — Versão inicial.
