# Contratos back ↔ front

O back (Laravel, raiz do repositório) e o front (`frontend/`) são feitos por agentes diferentes. **O contrato é a única fonte de verdade entre os dois.**

## Regras

1. O front lê sempre o `00` e mais o contrato do módulo da vez.
2. O front não inventa endpoint, campo nem código de erro. Se faltar algo, registra em `contratos/PENDENCIAS.md` e segue com o resto.
3. Só o back altera contratos. Toda mudança entra no "Histórico" no fim do arquivo.
4. Um contrato só passa a "Back pronto" depois de testado.

## Índice

| Nº | Módulo | Contrato | Back |
|----|--------|----------|------|
| 00 | [Convenções gerais](00-convencoes.md) | Liberado | Pronto |
| 01 | [Autenticação, perfil e organização](01-autenticacao-organizacao.md) | Liberado | Pronto |
| 02 | [Workspaces, marcas e Brand Kit](02-workspaces-marcas.md) | Liberado | Pronto |
| 03 | [Equipe, convites, permissões e sessões](03-equipe-convites-sessoes.md) | Liberado | Pronto |
| 04 | [Contas sociais e matriz de capacidades](04-contas-sociais.md) | Liberado | Pronto, falta validar com conta real |
| 05 | [Biblioteca de mídia](05-midia.md) | Liberado | Pronto |
| 06 | [Publicações, validação e aprovação](06-publicacoes.md) | Liberado | Pronto |
| 07 | [Agendamento, calendário e histórico](07-agendamento-calendario.md) | Liberado | Pronto, falta validar com conta real |
| 08 | [Dashboard e notificações](08-dashboard-notificacoes.md) | Liberado | Pronto |
| 09 | [Estúdio IA (textos) e consumo](09-estudio-ia.md) | Liberado | Pronto (falta validar com chave real) |
| 10 | [API keys, webhooks e MCP](10-desenvolvedores.md) | Liberado | Pronto (falta testar com cliente MCP real) |
| 11 | [Planos, assinatura e administração global](11-planos-administracao.md) | Liberado | Pronto (sem gateway de pagamento) |
| 12 | [Privacidade: exportar e excluir dados](12-privacidade.md) | Liberado | Pronto |
| 13 | [Campanhas, creators e conversões](13-campanhas-creators.md) | Liberado | Pronto (sem portal do creator) |
| 14 | [Agentes e automações](14-agentes-automacoes.md) | Liberado | Pronto |
| 15 | [Analytics](15-analytics.md) | Liberado | Pronto, falta validar com conta real |
| 16 | [Landing page, onboarding e Analytics vazio](16-landing-onboarding.md) | Liberado | Pronto e publicado |
| 17 | [Planos, teste grátis e pagamento](17-planos-pagamento.md) | Liberado | Pronto e publicado |
| 18 | [Landing page premium](18-landing-premium.md) | Liberado | Pronto e publicado |
| 19 | [Vídeo real na landing](19-video-landing.md) | Liberado | Pronto e publicado |
| 20 | [Pinterest](20-pinterest.md) | Liberado | Pronto e publicado |
| 21 | [Vídeo em formato de celular na landing](21-celular-landing.md) | Liberado | Pronto e publicado |
| 22 | [Prévia da publicação no calendário](22-previa-no-calendario.md) | Liberado | Pronto e publicado |
| 23 | [Assistentes de IA na landing](23-agentes-na-landing.md) | Liberado | Pronto e publicado |
| 24 | [Agendar na tela de criação](24-agendar-na-criacao.md) | Liberado | Pronto e publicado |
| 25 | [Mural das IAs](25-mural-ias.md) | Liberado (melhorias opcionais) | Pronto e publicado |
| 26 | [Chave de IA do cliente](26-chave-de-ia-do-cliente.md) | Liberado | Pronto e publicado |
| 27 | [Chave por workspace e rascunho sem destino](27-chave-por-workspace.md) | Feito | Pronto e publicado |
| 28 | [Link por publicação para o WhatsApp](28-link-para-whatsapp.md) | Publicado | Publicado |
| 29 | [Link de conexão do cliente](29-link-de-conexao-do-cliente.md) | Liberado | Pronto no código local, não publicado |

Ainda sem contrato: portal do creator, social inbox, tendências, imagem e vídeo por IA, social commerce.
