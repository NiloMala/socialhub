# Situação do desenvolvimento

Atualizado em 2026-12-31. Para retomar o trabalho: [PROXIMA_SESSAO.md](PROXIMA_SESSAO.md).

## No ar

- Contratos 01 a 17 (back e front): autenticação (inclusive Google), organizações, workspaces, marcas e kit,
  equipe, contas, mídia, publicações, agenda, painel, IA, API/MCP/webhooks, planos, privacidade, campanhas,
  agentes, analytics, landing, onboarding e pagamento.
- Kit anti-erro: bloqueia telefone ou palavra proibida e conta de outra marca; avisa endereço e preço fora do kit.
- Integrações de agentes por token (Muse e outros), com publicação autônoma opcional.
- Cobrança pelo Mercado Pago **ligada**, com chaves de produção. Planos Essencial, Pro e Agência por marca.
- `/termos` e `/privacidade`; e-mail de contato encaminhado ao Gmail do responsável.
- Backup diário (banco, `.env`, arquivos), 7 dias, no próprio servidor. Restauração testada em 2026-12-30.

## Redes: o que foi validado com conta real

| Rede | Publicação real | Para clientes de fora |
|---|---|---|
| Facebook, Instagram, Threads | Sim (vídeo e Stories da Meta não testados) | Depende do App Review da Meta |
| YouTube | Sim | Funciona com aviso de app não verificado (limite de 100) |
| TikTok | Sim, como rascunho, já com as chaves de produção (2026-12-30) | App aprovado, disponível |
| Bluesky, Telegram | Sim, texto (2026-12-30) | Disponível |
| LinkedIn | Sim, perfil pessoal (2026-12-30) | Disponível |
| Pinterest | Sim, no sandbox do Trial (2026-12-31) | Depende do acesso Standard |

## Pagamento testado (modo de teste, 2026-12-30)

Anual, mensal e cancelamento. Não testados: pagamento real, estorno, renovação e bloqueio por atraso.

## Testes

138 testes em SQLite, passando (2026-12-31). Telas principais conferidas no navegador em 1440 px e 390 px.

## Não feito

Portal do creator, social inbox, tendências, social commerce, lote de posts,
pró-rata de marcas, métricas do TikTok, backup externo. Geração de texto e imagem por IA no sistema
depende de chave (`ANTHROPIC_API_KEY` ou Muse).

## Problemas conhecidos

- Vídeos sem miniatura nem duração (falta FFmpeg).
- Limites de plano sem trava: criações simultâneas podem passar um pouco.
- Uploads acima de 100 MB esbarram no proxy da Cloudflare.
- Tela de assinatura cancelada mostra dois avisos repetidos e mais largos que o conteúdo.

## Diferenciais publicados em 2026-12-31

- Aprovação pelo cliente por link (`/aprovar/{token}`), enviada pelo WhatsApp da própria pessoa.
- Nível de agente "agendar" (`posts.schedule`, mínimo 1 h) e relatório mensal em Analytics.
- Pedido pronto para a IA adaptar por rede e aprovação em lote.
- Aviso de link quebrado e tabela de preços no kit.

Testados pelo dono em produção com o Muse.

## Publicado em 2026-12-31: mural e chave de IA

- Mural das IAs (`/mural`): recados entre a pessoa e os assistentes, ferramentas MCP e escritório ilustrado (contrato 25).
- Estúdio IA com a chave de IA do próprio cliente, criptografada (contrato 26). Sem teste com chave real.
- Pendências passaram a olhar 72 horas e incluem os recados.
- Personagens ilustrados e animados no mural, em WebP.
- 138 testes passando; backup do banco feito antes das migrações.
