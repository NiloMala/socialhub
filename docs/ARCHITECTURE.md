# Arquitetura

Monólito modular Laravel que expõe a API REST `/api/v1` e serve o build da SPA. Processamento assíncrono por filas.

```text
Navegador (SPA) ──cookie──> /api/v1 ──> Módulos ──> MariaDB
                                           └──> Fila ──> Workers ──> provedores externos
```

| Pasta | Conteúdo |
|-------|----------|
| `app/Modules/Identity` | Cadastro, login, senha, verificação, perfil |
| `app/Modules/Tenancy` | Organizações, membros, papéis, isolamento |
| `app/Modules/Brands` | Marcas e Brand Kit |
| `app/Modules/Social` | Provedores e contas sociais |
| `app/Modules/Media` | Biblioteca de mídia |
| `app/Modules/Posts` | Publicações, fila e calendário |
| `app/Modules/Insights` | Dashboard e notificações |
| `app/Modules/Ai` | Geração de textos e consumo |
| `app/Modules/Developers` | Chaves, webhooks e MCP |
| `app/Modules/Billing` | Planos, limites e administração |
| `app/Modules/Privacy` | Exportação, exclusão e retenção |
| `app/Modules/Campaigns` | Campanhas, creators, links e conversões |
| `app/Modules/Automations` | Agentes e automações |
| `app/Modules/Analytics` | Coleta e relatórios |
| `app/Support` | Formato de erros, request id, auditoria, entrega da SPA |

## Isolamento

`ResolveOrganization` valida a filiação e preenche o `TenantContext`. O trait `BelongsToOrganization` filtra consultas e bloqueia gravações em outra organização. Sem contexto, a consulta lança exceção.

## API e MCP

Painel e API usam as mesmas rotas; `api-or-session` aceita sessão ou chave. O MCP despacha internamente para essas rotas.
