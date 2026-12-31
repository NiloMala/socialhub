# Deploy

Segue o padrão de [../VPS_AuroraTech_Padrao_Projetos.md](../VPS_AuroraTech_Padrao_Projetos.md). **Ainda não foi implantado.**

Específico deste projeto:

- `.env`: `APP_URL` e `FRONTEND_URL` iguais ao domínio; `SANCTUM_STATEFUL_DOMAINS=DOMINIO`; `SESSION_SECURE_COOKIE=true`; `APP_DEBUG=false`; SMTP real (sem ele, verificação e recuperação de senha não funcionam).
- Queue worker via Supervisor é obrigatório.
- **Cron obrigatório** para agendamentos e reenvio de webhooks: `* * * * * /usr/local/lsws/lsphp83/bin/php artisan schedule:run` na pasta do projeto, com o usuário do site.
- IA: `ANTHROPIC_API_KEY` no `.env`. Uma geração pode passar de 1 minuto: ajustar o timeout do OpenLiteSpeed/LSPHP para 300 s.
- Primeiro administrador: cadastre-se pelo site e rode `php artisan admin:grant EMAIL`.
- PHP: `display_errors=Off`; `upload_max_filesize=110M`, `post_max_size=120M`, `memory_limit=256M` e o mesmo limite de corpo no OpenLiteSpeed. **Confirmar a extensão `gd` com WebP**, que não está na lista validada da VPS (sem ela não há miniaturas).
- Incluir `storage/app` no backup.
- **Guarde a `APP_KEY` no backup**: sem ela os tokens sociais não podem ser lidos.
- Front: gerar `public/spa` com `npm run build` (em `frontend/`) fora da VPS ou antes do deploy, e enviar junto. A pasta não vai para o Git.
- Com o proxy da Cloudflare ativo, configurar IP real do visitante (proxies confiáveis), senão os limites por IP valem para todos juntos.

## Cobrança (Mercado Pago)

1. No `.env`: `MERCADOPAGO_ACCESS_TOKEN`, `MERCADOPAGO_WEBHOOK_SECRET` e, por último, `BILLING_ENABLED=true`.
2. No painel do Mercado Pago, webhook `https://DOMINIO/api/v1/webhooks/mercadopago`, eventos Pagamentos e Planos e assinaturas.
3. `php artisan optimize`. O cron do agendador roda `billing:tick` (avisos de teste e conferência das mensalidades).

Organizações criadas antes de ligar ficam sem assinatura e sem limites. Ligada, só organizações novas entram em teste.

## Backup

Script em `deploy/backup-socialhub.sh`, instalado em `/opt/backups/` e executado todo dia às 04:10 pelo cron do root
(log em `/var/log/backup-socialhub.log`). Guarda banco, `.env` (com a `APP_KEY`) e `storage/app` por 7 dias em
`/opt/backups/socialhub`. Fica no mesmo servidor: falta um destino externo.

Restaurar: `gzip -dc db_DATA.sql.gz | mariadb NOME_DO_BANCO` e `tar xzf arquivos_DATA.tar.gz -C PASTA_DA_APLICACAO`.

## OAuth do MCP

Na primeira instalação: `php artisan passport:keys` (gera `storage/oauth-*.key`, fora do Git, dono = usuário do site, permissão 600). Trocar essas chaves desconecta todos os agentes que usam login.
