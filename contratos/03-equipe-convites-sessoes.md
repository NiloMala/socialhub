# Contrato 03 — Equipe, convites, permissões e sessões

Pré-requisitos: [00](00-convencoes.md), [01](01-autenticacao-organizacao.md) e [02](02-workspaces-marcas.md). Base: `/api/v1`.

## 1. Mudança no contrato 01

`OrganizationMembership` (em `/me`) ganha `all_workspaces: boolean`. Quando `false`, `workspaces` traz **somente** os liberados para a pessoa e pode vir vazio: mostre "Você ainda não tem acesso a nenhum workspace" e não chame rotas de workspace.

## 2. Tipos

```ts
export interface RoleInfo {
  value: Role
  label: string
  permissions: Permission[]
  assignable: boolean          // false: não pode ser escolhido por você
}

export interface Member {
  id: Ulid                     // id do vínculo, não do usuário
  user: { id: Ulid; name: string; email: string }
  role: Role
  role_label: string
  all_workspaces: boolean
  workspace_ids: Ulid[]        // vazio quando all_workspaces
  is_you: boolean
  joined_at: IsoDate
}

export interface Invitation {
  id: Ulid
  email: string
  role: Role
  role_label: string
  all_workspaces: boolean
  workspace_ids: Ulid[]
  expired: boolean
  expires_at: IsoDate
  created_at: IsoDate
}

export interface Session {
  id: string
  ip_address: string | null
  user_agent: string | null
  last_active_at: IsoDate
  current: boolean
}
```

## 3. Equipe — **[org]**

| Método | Rota | Permissão | Sucesso |
|--------|------|-----------|---------|
| GET | `/roles` | `members.view` | `200` `ApiData<RoleInfo[]>` |
| GET | `/members?page=` | `members.view` | `200` `ApiList<Member>` |
| PATCH | `/members/{id}` | `members.manage` | `200` `ApiData<Member>` |
| DELETE | `/members/{id}` | `members.manage` | `204` |
| POST | `/organization/leave` | qualquer membro | `204` |

`PATCH`: `{ "role": "client", "all_workspaces": false, "workspace_ids": ["01..."] }`, tudo opcional.

Regras de acesso, aplicadas pelo back (vale também para convites):

- `owner` e `admin`: sempre todos os workspaces.
- `client`: sempre restrito, com pelo menos um workspace (`422` em `workspace_ids`).
- `creator`: nunca tem workspaces.
- Demais papéis: escolha livre; restrito exige pelo menos um.
- Só proprietário concede `owner` ou altera e remove outro proprietário (`403`).
- `ai_agent` não é atribuível a pessoas.

| `code` | HTTP | Quando |
|--------|------|--------|
| `last_owner` | 409 | A ação deixaria a organização sem proprietário |
| `use_leave` | 409 | Tentou remover a si mesmo por `DELETE`: use `/organization/leave` |

Quem está restrito não cria nem exclui workspaces (`403`).

## 4. Convites

| Método | Rota | Acesso | Sucesso |
|--------|------|--------|---------|
| GET | `/invitations` | **[org]** `members.manage` | `200` `ApiList<Invitation>` (pendentes) |
| POST | `/invitations` | **[org]** `members.manage` | `201` `ApiData<Invitation>` |
| POST | `/invitations/{id}/resend` | **[org]** `members.manage` | `200` `ApiData<Invitation>` |
| DELETE | `/invitations/{id}` | **[org]** `members.manage` | `204` |
| POST | `/invitations/lookup` | Público | `200` (abaixo) |
| POST | `/invitations/accept` | Público ou logado | `200` `ApiData<Me>` |

Criar: `{ "email": "...", "role": "editor", "all_workspaces": true, "workspace_ids": [] }`. Novos erros `409`: `already_member` e `invitation_pending` (ofereça reenviar). Limite: 30 envios por hora por usuário. O convite vale 7 dias; reenviar gera um link novo e invalida o anterior.

O e-mail leva para `/convite?token=...`.

`lookup` e `accept` têm limite de 10 por minuto por IP e exigem o CSRF normal.

`POST /invitations/lookup` — `{ "token": "..." }`:

```json
{ "data": { "organization_name": "Agência Exemplo", "email": "joao@exemplo.com", "role_label": "Editor", "account_exists": false } }
```

`POST /invitations/accept`:

| Situação | Corpo |
|----------|-------|
| Logado com o e-mail convidado | `{ token }` |
| Sem conta | `{ token, name, password, password_confirmation, terms_accepted, timezone? }` — cria a conta, já verificada, e faz login |

| `code` | HTTP | O que fazer |
|--------|------|-------------|
| `invitation_invalid` | 404 | Link inválido, usado, revogado ou vencido |
| `login_required` | 409 | A conta já existe: mandar ao login e voltar para o convite |
| `invitation_email_mismatch` | 403 | Logado com outro e-mail: oferecer sair |

## 5. Sessões do usuário

| Método | Rota | Sucesso |
|--------|------|---------|
| GET | `/me/sessions` | `200` `ApiData<Session[]>` |
| DELETE | `/me/sessions/{id}` | `204` |
| DELETE | `/me/sessions` | `204` (encerra todas as outras) |

Encerrar a sessão atual por aqui devolve `409 current_session`: use o logout. Encerrar sessões também cancela o "manter conectado" de todos os aparelhos.

## 6. Telas

| Rota | Conteúdo |
|------|----------|
| `/configuracoes/equipe` | Membros, editar papel e workspaces, remover, convites pendentes (reenviar, revogar), botão "Convidar" |
| `/configuracoes/permissoes` | Tabela de papéis × permissões, somente leitura, a partir de `/roles` |
| `/convite` | Usa `lookup`; mostra o formulário conforme `account_exists` e o login |
| `/configuracoes/perfil` | Acrescentar a seção "Sessões ativas" |

- Traduza cada `Permission` para um texto em português no front.
- Em `/configuracoes/organizacao`, incluir "Sair da organização" com confirmação; depois, recarregar `/me`.
- No menu, habilite **Equipe** e **Permissões**.

## 7. Critérios de aceite

- [ ] Convidar, aceitar sem conta e aceitar com conta funcionam.
- [ ] Um cliente vê só os workspaces liberados.
- [ ] Ações sem permissão não aparecem.
- [ ] Sessões listam e encerram.

## Histórico

- 2026-12-29 — Versão inicial.
