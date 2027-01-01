# 27 — Chave por workspace e rascunho sem destino

Publicado.

## Chaves de API e conexões de agentes

- `POST /api-keys` exige `workspace_ids` (ao menos um, da organização ativa). `workspace_id` ainda é aceito.
- `PATCH /api-keys/{key}` com `workspace_ids` substitui a lista. Quem edita só mexe nos workspaces que acessa.
- Cada chave traz `all_workspaces` e `workspaces: [{ id, name }]`. `all_workspaces: true` é chave antiga.
- Lista vazia nunca significa "todos". Para cortar o acesso, revogue a chave.
- Fora da lista: `403 workspace_forbidden`; `GET /workspaces` e o mural mostram só o liberado.
- Excluir um workspace o tira das listas; a chave que ficar sem nenhum é revogada.
- O nível (rascunho, agendar, publicar) é um só por chave e vale em todos os workspaces dela.
- Na autorização por login, a pessoa marca os workspaces (de uma só organização).

## Rascunho sem destino

- `targets` é opcional ao criar e editar.
- Sem destino, aprovação, link de aprovação, agendamento e publicação respondem `422 post_invalid`.

## Histórico

- 2027-01-01: criado.
- 2027-01-01: vários workspaces por chave e telas prontas (`components/key-access.tsx`, selo "sem destino").
