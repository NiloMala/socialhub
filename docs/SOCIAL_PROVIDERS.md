# Provedores sociais

Código em `app/Modules/Social`. Cada rede implementa `SocialProvider` e é registrada no `ProviderRegistry`.

## Bluesky

- Fonte: lexicons em `github.com/bluesky-social/atproto` (`packages/pds/lexicons`).
- Chamadas: `com.atproto.server.createSession`, `refreshSession`, `deleteSession`, `app.bsky.actor.getProfile`.
- Autenticação por **senha de app**. A senha não é armazenada; os tokens ficam criptografados.
- Só servidores `bsky.social` e `bsky.network` (proteção contra SSRF).
- Validar com conta real: `php artisan social:check-bluesky`.

Publicação: `com.atproto.repo.getRecord`, `uploadBlob` e `createRecord`, com chave do registro escolhida antes do envio para não duplicar. Testada só com respostas simuladas.

**Pendente:** migrar para OAuth (PAR, PKCE, DPoP e metadados do cliente em URL pública), que a documentação da atproto recomenda para aplicações com login próprio. Depende do domínio em produção.

WoopSocial e demais redes: não implementados.

## Telegram

Bot API (https://core.telegram.org/bots/api). Cada cliente usa o próprio bot; não há aprovação de aplicativo. Texto e até 4 imagens. A API não deduplica envios: sem confirmação, o destino falha com `provider_unconfirmed` e não é reenviado sozinho. **Ainda não testado com um bot real.**

## Demais redes: o que falta (documentação oficial lida em 2026-12-29)

| Rede | Para publicar em nome de clientes |
|---|---|
| Facebook Páginas | App na Meta; `pages_manage_posts`, `pages_read_engagement`; análise do app |
| Instagram | Conta profissional; `instagram_business_content_publish`; mídia em URL pública, só JPEG |
| Threads | App com o caso de uso Threads; antes da análise, só contas cadastradas como testadoras |
| LinkedIn | Produto "Share on LinkedIn" (`w_member_social`) para perfil; página de empresa exige Community Management API |
| YouTube | `youtube.upload`; só vídeo; 100 envios/dia por projeto |
| TikTok | Content Posting API; antes da auditoria os posts ficam privados |
| X | Pago por uso: US$ 0,015 por post, US$ 0,20 com link |
| Pinterest | Página de níveis de acesso indisponível na consulta |
| Google Business | Acesso por formulário; exige site da empresa |

## Facebook e Instagram

Login do Facebook para Empresas com configuração de token de usuário (`META_LOGIN_CONFIG_ID`), Graph API v27.0, `appsecret_proof` em todas as chamadas, tokens de Página criptografados. Imagens são entregues à Meta por link assinado em `/meta-media/`, apagado após o envio. **Ainda não testado com contas reais.** Pendente: várias imagens no Facebook, vídeo/Reels/Stories, métricas e verificação da empresa + App Review para atender clientes.
