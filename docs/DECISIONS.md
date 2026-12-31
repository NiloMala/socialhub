# Decisões

| Data | Decisão | Motivo |
|------|---------|--------|
| 2026-12-29 | Laravel 13 com plataforma Composer fixada em PHP 8.3 | Padrão da VPS; a máquina local tem 8.4 |
| 2026-12-29 | SPA React estática servida pelo Laravel, mesma origem | A VPS é OpenLiteSpeed; evita processo Node e CORS |
| 2026-12-29 | Sessão por cookie (Sanctum) na SPA; API keys terão guard próprio | Sem token no navegador; chave vinculada à organização |
| 2026-12-29 | Organização ativa por header `X-Organization-Id` | Várias abas com organizações diferentes; igual para todos os endpoints |
| 2026-12-29 | Papéis fixos em código | Suficiente para o MVP e testável |
| 2026-12-29 | Fila, cache e sessão em banco | Padrão da VPS; Redis quando o volume pedir |
| 2026-12-29 | Sem pacote de permissões ou de módulos | Menos dependências |
| 2026-12-29 | Bluesky como primeira rede | Não depende de aprovação de aplicativo |
| 2026-12-29 | Chave de API age como quem a criou, limitada aos escopos | Reaproveita permissões; sai da organização, a chave para |
| 2026-12-29 | MCP despacha para a própria API REST | Regras, escopos e auditoria não se duplicam |
| 2026-12-29 | `laravel/mcp` e `anthropic-ai/sdk` | Pacotes oficiais |
| 2026-12-29 | Geração de texto síncrona, com cota reservada | Resposta curta; imagem e vídeo serão assíncronos |
| 2026-12-29 | Planos sem preço nem limite de fábrica | Decisão comercial, configurada pelo administrador |
| 2026-12-29 | Senha de app antes de OAuth | OAuth exige URL pública com metadados; a atproto recomenda OAuth, então será migrado |
| 2026-12-31 | X (Twitter) fora do produto | A API cobra por publicação, e mais caro com link; não cabe no preço dos planos |
