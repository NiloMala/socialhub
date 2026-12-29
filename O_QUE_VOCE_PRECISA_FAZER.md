# O que só você pode fazer

Deixe para o fim. Nada aqui trava o desenvolvimento.

## Testar de verdade
- [ ] Bluesky: criar conta de teste, gerar senha de app e rodar `php artisan social:check-bluesky` (digite a senha no terminal, não no chat).
- [ ] IA: criar chave da API da Anthropic e colocar `ANTHROPIC_API_KEY` no `.env`. O modelo usado exige retenção de dados de 30 dias na conta.
- [ ] MCP: criar uma chave no painel e conectar um cliente MCP.

## Decidir
- [ ] Preço e limites de cada plano (painel de administração).
- [ ] Gateway de pagamento.
- [ ] Próxima rede social. Se for Instagram/Facebook, criar o aplicativo na Meta cedo, porque a análise demora.

## Providenciar
- [ ] Termos de uso e política de privacidade (texto jurídico). Ao publicar, definir `TERMS_VERSION` no `.env`.
- [ ] Domínio, SMTP e armazenamento S3 (ou só o disco da VPS).

## Implantar (ver docs/DEPLOYMENT.md)
- [ ] Banco MariaDB, `.env`, worker no Supervisor, cron do agendador, limites de upload, extensão `gd`.
- [ ] Cadastrar-se e rodar `php artisan admin:grant SEU_EMAIL`.
- [ ] Guardar a `APP_KEY` no backup.

## Recomendado
- [ ] Autorizar o Git na pasta (histórico, já que dois agentes mexem nela).
