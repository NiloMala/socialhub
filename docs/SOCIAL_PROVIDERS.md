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
