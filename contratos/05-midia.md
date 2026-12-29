# Contrato 05 — Biblioteca de mídia

Pré-requisitos: [00](00-convencoes.md) a [04](04-contas-sociais.md). Base: `/api/v1`. Todas as rotas exigem **[org]** e **[workspace]**.

## 1. Tipos

```ts
export interface MediaAsset {
  id: Ulid
  name: string
  kind: 'image' | 'video'
  mime: string
  size: number                  // bytes
  width: number | null          // null em vídeos por enquanto
  height: number | null
  alt_text: string | null
  tags: string[]
  is_favorite: boolean
  folder_id: Ulid | null
  brand_id: Ulid | null
  duplicate_of: Ulid | null     // já havia um arquivo idêntico quando foi enviado
  url: string                   // relativa e temporária (30 min)
  thumbnail_url: string | null  // null em vídeos: use <video preload="metadata">
  created_at: IsoDate
}

export interface MediaFolder { id: Ulid; name: string; assets_count: number }

export interface MediaUsage { used_bytes: number; quota_bytes: number; count: number }
```

`url` e `thumbnail_url` vencem: não guarde; se uma imagem falhar, recarregue a lista. Use `staleTime` menor que 20 minutos.

## 2. Arquivos

| Método | Rota | Permissão | Sucesso |
|--------|------|-----------|---------|
| GET | `/media?search=&kind=&folder_id=&brand_id=&tag=&favorite=1&page=` | `media.view` | `200` `ApiList<MediaAsset>` (mais novos primeiro) |
| GET | `/media/usage` | `media.view` | `200` `ApiData<MediaUsage>` (da organização) |
| POST | `/media` | `media.manage` | `201` `ApiData<MediaAsset>` |
| GET | `/media/{id}` | `media.view` | `200` `ApiData<MediaAsset>` |
| PATCH | `/media/{id}` | `media.manage` | `200` `ApiData<MediaAsset>` |
| DELETE | `/media/{id}` | `media.manage` | `204` |

`folder_id=none` lista só o que está fora de pastas.

### Upload

`multipart/form-data`, **um arquivo por requisição**, campo `file`. Opcionais: `folder_id`, `brand_id`, `alt_text`, `tags[]`. **Não** defina `Content-Type` manualmente. Para barra de progresso, use `XMLHttpRequest`. Para vários arquivos, envie em fila (no máximo 3 em paralelo).

| Tipo | Formatos | Máximo |
|------|----------|--------|
| Imagem | JPEG, PNG, WebP, GIF | 10 MB e 24 megapixels |
| Vídeo | MP4, MOV | 100 MB |

Limite: 60 envios por minuto.

| `code` | HTTP | Quando |
|--------|------|--------|
| `validation_failed` | 422 | Formato ou tamanho inválido (`fields.file`) |
| `file_too_large` | 413 | Passou do limite do servidor |
| `storage_quota_exceeded` | 422 | Armazenamento cheio |
| `media_in_use` | 409 | Excluir arquivo usado em publicação pendente |

### Editar

`PATCH` com o que mudou: `name` (até 190), `alt_text` (até 1000 ou `null`), `tags` (até 20, de 40), `is_favorite`, `folder_id`, `brand_id`.

## 3. Pastas (um nível só)

| Método | Rota | Permissão | Sucesso |
|--------|------|-----------|---------|
| GET | `/media-folders` | `media.view` | `200` `ApiData<MediaFolder[]>` |
| POST | `/media-folders` | `media.manage` | `201` `ApiData<MediaFolder>` |
| PATCH | `/media-folders/{id}` | `media.manage` | `200` `ApiData<MediaFolder>` |
| DELETE | `/media-folders/{id}` | `media.manage` | `204` (os arquivos voltam para a raiz) |

Corpo: `{ "name": "Campanha de verão" }`, único no workspace, até 120.

## 4. Mudanças em contratos anteriores

- **02, Brand Kit:** a resposta ganha `logo: MediaAsset | null` e `references: MediaAsset[]`. No `PUT`, envie `logo_media_id` (`Ulid | null`) e `reference_media_ids` (até 20). Os dois são opcionais: omitidos, não mudam. Só imagens do mesmo workspace.
- **02, workspaces:** excluir um workspace com arquivos devolve `409 workspace_not_empty`.

## 5. Telas

| Rota | Conteúdo |
|------|----------|
| `/midia` | Grade com miniaturas, pastas, busca, filtros, favoritos, arrastar e soltar, barra de uso do armazenamento |
| painel lateral | Pré-visualização, metadados, editar, excluir com confirmação |
| `/marcas/:id` | No Brand Kit, escolher logotipo e referências pela biblioteca |

- Habilite **Biblioteca de mídia** no menu.
- Avise sobre `duplicate_of` sem bloquear.
- O seletor de mídia deve ser um componente reutilizável: o compositor de publicações (06) vai usá-lo.

## 6. Critérios de aceite

- [ ] Enviar imagem e vídeo com progresso.
- [ ] Buscar, filtrar, mover para pasta, favoritar e excluir.
- [ ] Logotipo aparece no Brand Kit.
- [ ] Erros de tamanho e formato são claros.

## Histórico

- 2026-12-29 — Versão inicial.
