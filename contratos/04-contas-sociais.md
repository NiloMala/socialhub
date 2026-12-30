# Contrato 04 — Contas sociais e matriz de capacidades

Pré-requisitos: [00](00-convencoes.md) a [03](03-equipe-convites-sessoes.md). Base: `/api/v1`.

Primeira integração real: **Bluesky**. As demais redes aparecem como "Em breve".

## 1. Tipos

```ts
export type ProviderKey =
  | 'bluesky' | 'instagram' | 'facebook' | 'tiktok' | 'youtube' | 'linkedin'
  | 'x' | 'threads' | 'pinterest' | 'google_business' | 'telegram'

export type Capability =
  | 'text' | 'images' | 'video' | 'carousel' | 'stories' | 'reels' | 'shorts'
  | 'scheduling' | 'metrics' | 'comments' | 'direct_messages' | 'webhooks'

// supported: funciona aqui hoje | planned: a rede permite, ainda não implementado
// unsupported: a rede não oferece | unknown: ainda não avaliado
export type CapabilityStatus = 'supported' | 'planned' | 'unsupported' | 'unknown'

export interface SocialProvider {
  key: ProviderKey
  name: string
  available: boolean                      // false: mostrar "Em breve"
  auth_method: 'app_password' | null
  capabilities: Record<Capability, CapabilityStatus>
  limits: {
    text_max_graphemes: number
    text_max_bytes: number
    images_max: number
    image_max_bytes: number
  } | null
}

export type AccountStatus = 'connected' | 'expired' | 'disconnected'

export interface SocialAccount {
  id: Ulid
  workspace_id: Ulid
  brand_id: Ulid | null
  provider: ProviderKey
  external_id: string
  username: string
  display_name: string | null
  avatar_url: string | null
  profile_url: string
  auth_method: 'app_password'
  status: AccountStatus
  responsible_user_id: Ulid | null
  connected_at: IsoDate
  last_verified_at: IsoDate | null
}
```

## 2. Endpoints

| Método | Rota | Permissão | Sucesso |
|--------|------|-----------|---------|
| GET | `/social-providers` **[org]** | `accounts.view` | `200` `ApiData<SocialProvider[]>` |
| GET | `/social-accounts?brand_id=&provider=&status=&page=` | `accounts.view` | `200` `ApiList<SocialAccount>` |
| POST | `/social-accounts` | `accounts.manage` | `201` `ApiData<SocialAccount>` |
| GET | `/social-accounts/{id}` | `accounts.view` | `200` `ApiData<SocialAccount>` |
| PATCH | `/social-accounts/{id}` | `accounts.manage` | `200` `ApiData<SocialAccount>` |
| POST | `/social-accounts/{id}/verify` | `accounts.manage` | `200` `ApiData<SocialAccount>` |
| POST | `/social-accounts/{id}/reconnect` | `accounts.manage` | `200` `ApiData<SocialAccount>` |
| DELETE | `/social-accounts/{id}` | `accounts.manage` | `204` |

As rotas de `/social-accounts` exigem **[org]** e **[workspace]**. Sem filtro de `status`, contas desconectadas não aparecem.

### Conectar

```json
{
  "provider": "bluesky",
  "identifier": "minhaempresa.bsky.social",
  "app_password": "abcd-efgh-ijkl-mnop",
  "brand_id": null,
  "consent": true
}
```

- `identifier`: handle (com ou sem `@`) ou e-mail.
- `app_password`: somente **senha de app** (formato `xxxx-xxxx-xxxx-xxxx`). A senha principal é recusada de propósito.
- `consent`: obrigatório `true`: "Confirmo que sou titular desta conta ou tenho autorização para conectá-la."
- Só contas hospedadas pela própria Bluesky por enquanto.

Reconectar: `{ "app_password": "..." }`. Editar: `{ "brand_id"?, "responsible_user_id"? }` (o responsável precisa ser da organização).

### Erros

| `code` | HTTP | Mostrar |
|--------|------|---------|
| `provider_auth_failed` | 422 | Usuário ou senha de app incorretos |
| `provider_account_unavailable` | 422 | Conta suspensa, desativada ou hospedada fora da Bluesky |
| `account_already_connected` | 409 | Já conectada nesta organização |
| `account_disconnected` | 409 | Use "Reconectar" |
| `provider_rate_limited` | 429 | A rede pediu para aguardar |
| `provider_unavailable` | 503 | A rede não respondeu; tentar de novo |

Use `message`, que já vem pronta. `verify` de uma conta com sessão vencida responde `200` com `status: "expired"`.

Limite para conectar e reconectar: 10 a cada 10 minutos por usuário.

## 3. Mudança no contrato 02

Excluir um workspace com contas conectadas devolve `409 workspace_not_empty`.

## 4. Telas

| Rota | Conteúdo |
|------|----------|
| `/contas` | Cartões das contas (avatar, usuário, marca, status), filtros, "Conectar conta" |
| modal de conexão | Grade de redes; só as `available` são clicáveis |
| `/contas/:id` | Detalhes, marca, responsável, capacidades, verificar, reconectar, desconectar |

- No formulário da Bluesky, explique como criar a senha de app: **Bluesky → Configurações → Privacidade e segurança → Senhas de app**.
- `app_password` usa `type="password"`, `autocomplete="off"`, e **não pode** ser guardada em estado persistente, `localStorage` ou log. Limpe o campo após o envio.
- Conta `expired`: destaque com botão "Reconectar".
- Nas capacidades, mostre `planned` como "Em breve" e não como disponível.
- Habilite **Contas sociais** no menu.

## 5. Critérios de aceite

- [ ] Conectar uma conta real da Bluesky.
- [ ] Verificar, reconectar e desconectar.
- [ ] Erros da tabela tratados.
- [ ] Senha de app não fica armazenada no navegador.

## Histórico

- 2026-12-29 — Versão inicial.

## Telegram (acrescentado em 2026-12-29)

- `POST /social-accounts` com `provider: "telegram"`: `identifier` = `@canal` ou ID numérico do canal/grupo; `bot_token` = token do @BotFather (no lugar de `app_password`); `consent: true`.
- O bot precisa ser administrador do canal com permissão para publicar.
- `POST /social-accounts/{id}/reconnect`: `{ "bot_token": "..." }`.
- `auth_method: "bot_token"`. O token é guardado criptografado e nunca volta na API.
- Limites: texto até 4096 caracteres; com imagem, legenda até 1024; até 4 imagens. Sem métricas.
- Erro `provider_unconfirmed` (502) na publicação: o Telegram não confirmou o envio. O sistema não reenvia sozinho; confira o canal.

## Facebook e Instagram (acrescentado em 2026-12-29)

- `POST /social-accounts/meta/start` `{ "brand_id": null, "consent": true }` → `{ "data": { "url" } }`. O front redireciona o navegador para essa URL.
- A Meta volta em `/auth/meta/callback`, que conecta as Páginas autorizadas e os Instagram profissionais vinculados e redireciona para `/contas?meta=ok&contas=N` (`&limite=1` se o plano barrou alguma) ou `/contas?meta=erro`.
- `auth_method: "oauth"`. Reconectar = repetir o fluxo. `available: false` enquanto `META_APP_ID`, `META_APP_SECRET` e `META_LOGIN_CONFIG_ID` não estiverem no servidor.
- Instagram: exige imagem (até 4, JPEG gerado pelo servidor, proporção de 4:5 a 1,91:1), 2200 caracteres e 30 hashtags. Facebook: texto e no máximo 1 imagem. Sem métricas por enquanto.
- Erros de publicação: `provider_rejected` (não repete) e `provider_unconfirmed` (não repete; conferir a conta).

## Vincular conta a uma marca (acrescentado em 2026-12-29)

`PUT /api/v1/social-accounts/{id}/brand` `{"brand_id": "..."|null}`, permissão `brands.manage`, aceita chave de API.
Devolve a conta. Conectar, verificar e desconectar continuam exigindo `accounts.manage`, que chaves não recebem.

## LinkedIn (acrescentado em 2026-12-29)

`POST /api/v1/social-accounts/linkedin/start` `{brand_id, consent}` devolve `{url}`; o retorno cai em `/contas?rede=linkedin&meta=ok|erro`.
Perfil pessoal, texto (até 3000) e até 4 imagens. A autorização vale 60 dias. A tela já está pronta.

## Threads (acrescentado em 2026-12-29)

`POST /api/v1/social-accounts/threads/start` `{brand_id, consent}` devolve `{url}`; retorno em `/contas?rede=threads&meta=ok|erro`.
Texto até 500, até 4 imagens ou um vídeo. **Falta o botão na tela** (hoje só trata Meta e LinkedIn).

## YouTube (acrescentado em 2026-12-29)

`POST /api/v1/social-accounts/youtube/start` `{brand_id, consent}`; retorno em `/contas?rede=youtube&meta=ok|erro`.
Só vídeo (um por post). A primeira linha do texto vira o título; o texto inteiro, a descrição. Tela pronta.
