# Situação do desenvolvimento

Atualizado em 2026-12-29.

## Concluído

- Base Laravel 13, API `/api/v1`, formato de erros, request id, auditoria.
- Módulo 01: cadastro, login, logout, recuperação e troca de senha, verificação de e-mail, perfil, organizações, papéis e isolamento.
- Módulo 02: workspaces, marcas e Brand Kit (sem logotipo e referências visuais, que vão no 05).
- Módulo 03: equipe, convites, restrição por workspace e sessões do usuário.
- Módulo 04: conexão Bluesky por senha de app e matriz de capacidades. **Não validado com conta real.**
- Módulo 05: biblioteca de mídia, pastas, cota, URLs assinadas e logotipo no Brand Kit.
- Módulo 06: publicações, validação, aprovação, modelos.
- Módulo 07: agendamento, fila com tentativas, calendário, importação CSV, histórico. **Sem publicação real ainda.**
- Módulo 08: dashboard e notificações.
- Módulo 09: geração de textos com Claude, cota e custo. **Sem chamada real ainda.**
- Módulo 10: chaves de API, idempotência, webhooks assinados, OpenAPI e servidor MCP.
- Módulo 11: planos, limites, bloqueio por assinatura e administração global (sem gateway de pagamento).

- Módulo 12: exportação e exclusão de dados, versão dos termos, retenção.
- Módulo 13: campanhas, creators, entregas, links rastreáveis, conversões e comissões (sem portal do creator).
- Módulo 14: agentes e automações (nunca publicam).
- Módulo 15: analytics com histórico, ranking, melhores horários e CSV. **Sem coleta real ainda.**

## Em desenvolvimento

- Front dos contratos (outro agente, em `frontend/`).

## Próximo

1. Validar com conta real: `php artisan social:check-bluesky` e uma publicação de ponta a ponta.
2. Validar a IA com `ANTHROPIC_API_KEY`.
3. Testar publicação real na Bluesky pela interface.
4. Rodar a suíte em MariaDB e criar um ambiente de homologação.
5. Landing page e gateway de pagamento.
6. Portal do creator, social inbox, tendências, imagem e vídeo por IA, social commerce.

## Testes realizados

- 2026-12-29, front com back (SQLite, Chrome): 34 telas em 1440 px e 390 px e 16 fluxos pela interface. O front passou a ser mantido também pelo agente do back depois que o GPT ficou sem cota.

- `composer test`: 60 testes em 15 pastas de `tests/Feature`, todos passando em SQLite.
- Provedores externos (Bluesky, Claude, destinos de webhook) simulados.
- HTTP real: CSRF, sessão, e-mail pela fila, upload, chave de API, idempotência e MCP.

## Critérios do MVP (seção 33) ainda não cumpridos

- 3 e 9: conectar e publicar em conta real.
- 5: gerar legenda com IA real.

## Dependências externas e bloqueios

- **Antes de publicar o sistema:** termos de uso e política de privacidade (texto jurídico) e registro da versão aceita no cadastro.
- Conta Bluesky de teste com senha de app.
- Chave da API da Anthropic.
- SMTP, domínio e armazenamento S3 para produção.
- Gateway de pagamento e preços dos planos.
- Aplicativo na Meta, se Instagram/Facebook forem os próximos.

## Problemas conhecidos

- Vídeos sem miniatura, duração nem dimensões (falta FFmpeg).
- Upload direto para S3 não implementado; o disco `s3` não foi testado.
- Limites de plano não usam trava: criações simultâneas podem passar um pouco do limite.
- A Bluesky não informa alcance, impressões nem visualizações: aparecem como indisponíveis.
- Publicado em https://socialhub.teatende.online em 2026-12-29 (MariaDB 10.11: migrations aplicadas; a suíte de testes continua rodando só em SQLite).

## Arquivos

`app/`, `config/`, `routes/`, `database/migrations/`, `dev/`, `lang/`, `tests/`, `contratos/`, `docs/`.

## Planos e cobrança (30/12/2026)

Back pronto e desligado (`BILLING_ENABLED=false`): planos por marca, teste de 14 dias, limites, Mercado Pago.
Testado só com respostas simuladas. Front: contrato 17.
Não feito: pró-rata ao aumentar marcas, troca de plano anual em vigor, redução no próximo ciclo,
exclusão automática de mídias após o cancelamento, recibos, e exigência de e-mail verificado no teste.
