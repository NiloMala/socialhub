# API

- Especificação: [openapi.json](openapi.json), servida em `GET /api/v1/openapi.json` (rotas que aceitam chave de API).
- Campos e respostas detalhados: [contratos](../contratos/README.md).
- MCP: [MCP.md](MCP.md).

Autenticação externa: `Authorization: Bearer shk_...`, mais `X-Workspace-Id` nas rotas de workspace. A organização vem da chave. Repita um `POST` com segurança usando `Idempotency-Key`.
