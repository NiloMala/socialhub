# Servidor MCP

- Endereço: `POST /mcp` (Streamable HTTP, pacote oficial `laravel/mcp`).
- Autenticação, de duas formas:
  - chave criada no painel: `Authorization: Bearer shk_...` (Muse, n8n, Claude Code);
  - **OAuth 2.1** com PKCE, para quem não aceita chave (ChatGPT, conectores do Claude): basta informar o endereço. O cliente se cadastra sozinho, a pessoa entra no SocialHub e escolhe organização e permissões.
- A conexão OAuth vira um registro em `api_keys` (nome "… (login)"): mesmas permissões, bloqueio do YouTube, limite do plano e revogação no painel. O token OAuth só vale no `/mcp`, não na API REST.
- Destinos de retorno aceitos no cadastro: `config/mcp.php`.
- Cada ferramenta executa a rota correspondente da API REST, com os mesmos escopos, validações e auditoria.

## Ferramentas e escopos

| Ferramentas | Escopo |
|---|---|
| `list_workspaces` | `workspaces.view` |
| `get_pending_actions` (`GET /api/v1/attention`) | `posts.view`; contas expiradas também `accounts.view` |
| `list_brands`, `get_brand_context` | `brands.view` |
| `list_social_accounts`, `get_account_capabilities` | `accounts.view` |
| `list_media` | `media.view` |
| `list_posts`, `get_post`, `validate_post`, `get_calendar`, `get_analytics`, `get_usage` | `posts.view` |
| `list_campaigns`, `get_campaign_performance`, `list_creators`, `get_creator_performance` | `campaigns.view` |
| `create_campaign`, `assign_creator_campaign` | `campaigns.manage` |
| `get_top_performing_posts` | `analytics.view` |
| `create_post`, `update_post`, `submit_for_approval`, `generate_caption` | `posts.create` |
| `schedule_post`, `publish_post`, `cancel_scheduled_post` | `posts.publish` |

Para um agente que só prepara conteúdo, crie a chave **sem** `posts.publish`.

## Ainda não existem

Upload de mídia, geração de imagem e vídeo.

## Situação

Testado em processo (`tests/Feature/Developers`). Leitura validada em 2026-12-31 com o ChatGPT (login OAuth); e criação de rascunho também. Leitura validada também com o app do Gemini. Conexão do claude.ai por login testada em 2026-12-31.

## YouTube

A política da API do YouTube proíbe publicar por agente ou MCP sem a aprovação de uma pessoa a cada envio. Com chave de API, publicar, agendar, repetir e importar em lote para uma conta do YouTube devolvem `403 human_approval_required`. Criar o rascunho e enviar para aprovação continua valendo.

## Níveis (2026-12-31)

`posts.create` = rascunho; `posts.schedule` = agenda e cancela, com pelo menos 1 h de antecedência (`schedule_too_soon`); `posts.publish` = publica e agenda. Chaves antigas com `posts.publish` continuam agendando. Relatório mensal: `GET /api/v1/reports/agents?month=AAAA-MM` (`analytics.view`).
