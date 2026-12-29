# Banco de dados

Chaves primárias ULID. Datas em UTC. Tabelas são criadas só quando o módulo é implementado.

| Tabela | Observação |
|--------|------------|
| `users` | `is_platform_admin` identifica o superadministrador |
| `organizations` | `slug` único e imutável |
| `organization_members` | papel por organização; único por (organização, usuário) |
| `workspaces` | `slug` único por organização |
| `member_workspace` | workspaces liberados para membro restrito |
| `organization_invitations` | token guardado só como hash |
| `brands` | pertence a um workspace; exclusão lógica |
| `brand_kits` | um por marca; listas em JSON |
| `social_accounts` | única por (organização, rede, id externo); desconectar mantém a linha |
| `social_account_credentials` | tokens criptografados com a `APP_KEY` |
| `media_folders`, `media_assets` | arquivos por workspace; hash para duplicados |
| `posts`, `post_media`, `post_targets`, `post_events` | um destino por conta; histórico por post |
| `content_templates` | modelos de texto por workspace |
| `app_notifications` | notificações por usuário |
| `ai_generations` | pedido, resultado, tokens e custo (USD em milionésimos) |
| `api_keys`, `idempotency_keys` | chave só como hash; respostas guardadas por 24 h |
| `webhook_endpoints`, `webhook_deliveries` | segredo criptografado; entregas por 30 dias |
| `plans`, `subscriptions` | uma assinatura por organização |
| `creators`, `campaigns`, `campaign_creators`, `creator_deliverables` | por workspace |
| `tracking_links`, `conversions` | sem dados pessoais do clique; venda única por `external_id` |
| `automations`, `automation_runs` | agentes e execuções |
| `account_snapshots`, `post_snapshots` | uma medição por dia |
| `audit_logs` | sem chaves estrangeiras, para sobreviver a exclusões |

Papéis e permissões estão em código (`Role`, `Permission`). Tabelas `roles`/`permissions` só se houver papéis personalizados.

Retenção e direitos do titular: ver [SECURITY.md](SECURITY.md).
