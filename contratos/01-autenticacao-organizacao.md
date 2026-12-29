# Contrato 01 — Autenticação, perfil e organização

Pré-requisito: [Contrato 00](00-convencoes.md). Base: `/api/v1`.

## 1. Entrega esperada do front

1. Projeto criado em `frontend/`, com cliente HTTP, tratamento de erros e tema claro/escuro.
2. Telas públicas e telas internas listadas na seção 5.
3. Layout principal: sidebar recolhível, header com seletor de organização e workspace, menu do usuário.

## 2. Tipos

```ts
export type Locale = 'pt_BR' | 'en' | 'es'

export type Role =
  | 'owner' | 'admin' | 'marketing_manager' | 'social_media' | 'designer' | 'editor'
  | 'analyst' | 'approver' | 'creator' | 'client' | 'ai_agent'

export type Permission =
  | 'organization.view' | 'organization.update'
  | 'members.view' | 'members.manage'
  | 'workspaces.view' | 'workspaces.manage'
  | 'brands.view' | 'brands.manage'
  | 'accounts.view' | 'accounts.manage'
  | 'media.view' | 'media.manage'
  | 'posts.view' | 'posts.create' | 'posts.approve' | 'posts.publish'
  | 'analytics.view' | 'billing.manage' | 'developers.manage' | 'audit.view'

export interface User {
  id: Ulid
  name: string
  email: string
  email_verified: boolean
  locale: Locale
  timezone: string            // IANA, ex.: "America/Sao_Paulo"
  is_platform_admin: boolean
  created_at: IsoDate
}

export interface WorkspaceSummary { id: Ulid; name: string; slug: string }

export interface OrganizationMembership {
  id: Ulid                    // id da organização
  name: string
  slug: string
  role: Role
  role_label: string          // já em português
  permissions: Permission[]
  all_workspaces: boolean     // ver contrato 03
  workspaces: WorkspaceSummary[]
}

export interface Me { user: User; organizations: OrganizationMembership[] }

export interface Organization {
  id: Ulid
  name: string
  slug: string
  timezone: string
  created_at: IsoDate
}
```

## 3. Endpoints

| Método | Rota | Acesso | Sucesso |
|--------|------|--------|---------|
| POST | `/auth/register` | Público | `201` `ApiData<Me>` |
| POST | `/auth/login` | Público | `200` `ApiData<Me>` |
| POST | `/auth/logout` | Logado | `204` |
| POST | `/auth/forgot-password` | Público | `202` `{ data: { message } }` |
| POST | `/auth/reset-password` | Público | `200` `{ data: { message } }` |
| POST | `/auth/email/resend` | Logado | `202` `{ data: { message } }` |
| GET | `/me` | Logado | `200` `ApiData<Me>` |
| PATCH | `/me` | Logado | `200` `ApiData<User>` |
| PUT | `/me/password` | Logado | `204` |
| POST | `/organizations` | Logado | `201` `ApiData<OrganizationMembership>` |
| GET | `/organization` | **[org]** `organization.view` | `200` `ApiData<Organization>` |
| PATCH | `/organization` | **[org]** `organization.update` | `200` `ApiData<Organization>` |

### POST `/auth/register`

Cria o usuário, a organização (como proprietário) e um workspace chamado "Principal". Já deixa o usuário logado e envia o e-mail de verificação.

```json
{
  "name": "Ana Souza",
  "email": "ana@exemplo.com",
  "password": "minhasenha1",
  "password_confirmation": "minhasenha1",
  "organization_name": "Agência Exemplo",
  "timezone": "America/Sao_Paulo",
  "terms_accepted": true
}
```

| Campo | Regra |
|-------|-------|
| `name` | Obrigatório, 2 a 120 caracteres |
| `email` | Obrigatório, e-mail válido, até 190 caracteres, único |
| `password` | Obrigatório, 8 a 72 caracteres, com ao menos uma letra e um número |
| `password_confirmation` | Igual a `password` |
| `organization_name` | Obrigatório, 2 a 120 caracteres |
| `timezone` | Opcional, fuso IANA. Envie `Intl.DateTimeFormat().resolvedOptions().timeZone`. Padrão: `America/Sao_Paulo` |
| `terms_accepted` | Obrigatório, `true` |

Resposta `201`:

```json
{
  "data": {
    "user": {
      "id": "01kdn3a8y6w0c5r9v2t4x7z1b3",
      "name": "Ana Souza",
      "email": "ana@exemplo.com",
      "email_verified": false,
      "locale": "pt_BR",
      "timezone": "America/Sao_Paulo",
      "is_platform_admin": false,
      "created_at": "2026-12-29T12:00:00Z"
    },
    "organizations": [
      {
        "id": "01kdn3a8z1m4n6p8q0s2u5w7y9",
        "name": "Agência Exemplo",
        "slug": "agencia-exemplo",
        "role": "owner",
        "role_label": "Proprietário",
        "permissions": ["organization.view", "organization.update"],
        "workspaces": [
          { "id": "01kdn3a8z7c9d1f3g5h7j9k1m3", "name": "Principal", "slug": "principal" }
        ]
      }
    ]
  }
}
```

A lista de `permissions` acima está abreviada; o proprietário recebe todas.

### POST `/auth/login`

```json
{ "email": "ana@exemplo.com", "password": "minhasenha1", "remember": true }
```

`remember` é opcional. Credencial errada devolve `422 validation_failed` com o erro em `fields.email`, sem dizer qual dos dois está errado. Depois de 5 tentativas erradas em 1 minuto, `429`.

### POST `/auth/logout`

Sem corpo. Depois do `204`, limpe todo o cache e vá para `/login`.

### POST `/auth/forgot-password`

```json
{ "email": "ana@exemplo.com" }
```

Responde sempre `202` com a mesma mensagem, exista ou não a conta. Não tente descobrir a diferença.

### POST `/auth/reset-password`

O e-mail leva para `/redefinir-senha?token=...&email=...` no front.

```json
{
  "token": "valor da URL",
  "email": "ana@exemplo.com",
  "password": "novasenha1",
  "password_confirmation": "novasenha1"
}
```

Link inválido ou vencido (60 minutos): `422` com o erro em `fields.token`. Ofereça pedir um link novo. No sucesso, **o usuário não fica logado** e todas as sessões dele são encerradas: mande para `/login`.

### POST `/auth/email/resend`

Sem corpo. Também responde `202` se o e-mail já estiver verificado.

O link do e-mail é aberto no back, que valida e redireciona para `/email-verificado?status=success` ou `/email-verificado?status=invalid`. O link vale 60 minutos. Quem abre pode não estar logado naquele navegador.

### PATCH `/me`

Envie só o que mudou: `name` (2 a 120), `locale` (`pt_BR`, `en`, `es`), `timezone` (IANA). O e-mail não é alterado aqui.

### PUT `/me/password`

```json
{
  "current_password": "minhasenha1",
  "password": "novasenha1",
  "password_confirmation": "novasenha1"
}
```

Senha atual errada: `422` em `fields.current_password`. No sucesso, a sessão atual continua e as dos outros aparelhos são encerradas.

### POST `/organizations`

```json
{ "name": "Outra Empresa", "timezone": "America/Sao_Paulo" }
```

`timezone` é opcional. Cria também o workspace "Principal". Depois, recarregue `/me` e ative a organização nova.

### PATCH `/organization`

`name` (2 a 120) e/ou `timezone`. O `slug` não muda.

## 4. Limites de requisição

| Rota | Limite |
|------|--------|
| `/auth/login` | 5 falhas por minuto por e-mail + IP |
| `/auth/register` | 10 por hora por IP |
| `/auth/forgot-password`, `/auth/reset-password` e `PUT /me/password` | 5 por minuto por IP, somadas |
| `/auth/email/resend` | 3 por minuto por usuário |
| `/organizations` (POST) | 10 por hora por usuário |
| Demais rotas | 120 por minuto por usuário |

## 5. Telas

| Rota | Conteúdo |
|------|----------|
| `/login` | Formulário, "manter conectado", links para cadastro e recuperação |
| `/cadastro` | Formulário do registro; aceite dos termos obrigatório, com links para `/termos` e `/privacidade` |
| `/termos`, `/privacidade` | Públicas, com o aviso "Documento em elaboração". **Não escreva texto jurídico** |
| `/esqueci-senha` | Formulário e confirmação neutra ("se existir uma conta...") |
| `/redefinir-senha` | Lê `token` e `email` da URL |
| `/email-verificado` | Lê `status`; se `invalid`, explica e oferece reenviar (exige login) |
| `/painel` | Boas-vindas e estado vazio. **Sem indicadores**: chegam no contrato 08 |
| `/configuracoes/perfil` | Dados pessoais e troca de senha |
| `/configuracoes/organizacao` | Nome e fuso; somente leitura sem `organization.update` |

Comportamento:

- Ao abrir o app, chame `GET /me`. `401` leva a `/login`. Usuário logado que abre `/login` ou `/cadastro` vai para `/painel`.
- Com `email_verified: false`, mostre um aviso fixo com "Reenviar e-mail". Não bloqueie a navegação.
- Se `organizations` vier vazio, mostre a tela de criar organização.
- O seletor do header troca organização e workspace e tem a opção "Nova organização".
- Ao trocar a senha ou o nome, atualize o `/me` em cache.

### Menu lateral

Use a estrutura da seção 28 do `prompt-mestre.md`. Neste contrato só funcionam **Visão geral** (`/painel`), **Organização** e o perfil. Os demais itens ficam desabilitados com a etiqueta "Em breve".

## 6. Critérios de aceite

- [ ] Cadastro, login, logout, recuperação e troca de senha funcionam contra o back real.
- [ ] Recarregar a página mantém a sessão.
- [ ] Erros de validação aparecem no campo certo.
- [ ] `401`, `419` e `429` são tratados como no contrato 00.
- [ ] Trocar de organização não mostra dados da anterior.
- [ ] Nenhum dado fictício em tela.
- [ ] `npm run build` termina sem erros e o app abre em `http://localhost:8000`.

## Histórico

- 2026-12-29 — Versão inicial.
- 2026-12-29 — `OrganizationMembership.all_workspaces` (contrato 03).
- 2026-12-29 — Rotas `/termos` e `/privacidade`.

## Entrar com Google (2026-12-29)

- `GET /api/v1/auth/providers` → `{"data":{"google":true}}`. Mostrar o botão só quando `true`.
- O botão é um link comum para `/auth/google/redirect` (navegação completa, não fetch).
- Sucesso volta para `/painel`; usuário sem organização cai em `/organizacoes/nova`.
- Falha volta para `/login?erro=google` ou `/login?erro=google_conta` (conta com este e-mail ainda não confirmada).
- Junto do botão, informar que continuar implica aceitar os termos e a política.
- Conta criada pelo Google não tem senha conhecida: "Esqueci a senha" define uma (necessária para exportar ou excluir dados).
