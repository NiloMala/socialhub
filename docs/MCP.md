# Servidor MCP

- Endereço: `POST /mcp` (Streamable HTTP, pacote oficial `laravel/mcp`).
- Autenticação: `Authorization: Bearer shk_...` (chave criada no painel). Sem OAuth por enquanto.
- Cada ferramenta executa a rota correspondente da API REST, com os mesmos escopos, validações e auditoria.

## Ferramentas e escopos

| Ferramentas | Escopo |
|---|---|
| `list_workspaces` | `workspaces.view` |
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

Testado em processo (`tests/Feature/Developers`). Não testado com um cliente MCP real.
