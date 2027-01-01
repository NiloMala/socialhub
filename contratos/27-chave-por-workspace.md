# 27 — Chave por workspace e rascunho sem destino

Back pronto, **não publicado**.

## Chaves de API e conexões de agentes

- `POST /api-keys` exige `workspace_id` (um workspace da organização ativa).
- `PATCH /api-keys/{key}` com `workspace_id` prende ou troca o workspace de uma chave.
- Cada chave traz `workspace: { id, name } | null`. `null` é chave antiga, que vê todos os workspaces.
- Chave presa: `GET /workspaces` devolve só o dela; outro `X-Workspace-Id` responde `403 workspace_forbidden`.
- Excluir um workspace revoga as chaves presas a ele.

## Rascunho sem destino

- `targets` é opcional ao criar e editar.
- Sem destino, aprovação, link de aprovação, agendamento e publicação respondem `422 post_invalid`.

## Front que falta

- Nas telas de criar chave (Integrações e API REST): seletor de workspace, com o ativo já escolhido. Hoje
  elas enviam o workspace ativo sem perguntar.
- Em cada chave da lista: nome do workspace ou "todos (antiga)", com o botão para restringir.
- Na lista e no calendário: selo "sem destino" nos posts sem contas.

## Histórico

- 2027-01-01: criado.
