# Segurança

## Implementado

- Sessão HttpOnly com CSRF; login só de origens autorizadas.
- Senhas com bcrypt; limite de tentativas; resposta neutra na recuperação de senha.
- Troca ou redefinição de senha encerra sessões.
- Isolamento por organização que falha fechado; RBAC no servidor.
- Auditoria de ações de conta e organização.
- Acesso por workspace para clientes e membros restritos.
- Convites com token em hash, validade de 7 dias; sessões listadas sem expor o id real.
- Jobs com token são criptografados na fila.
- Tokens sociais criptografados, nunca enviados ao front; senha de app não armazenada.
- Chamadas ao provedor restritas a hosts conhecidos, sem seguir redirecionamentos.

- Chaves de API em hash, com escopos, validade e revogação.
- Webhooks assinados (HMAC), só HTTPS para endereços públicos, IP fixado e sem redirecionamento.
- IA: conteúdo do usuário isolado como dado, sem ferramentas, com cota e limite por minuto.

## Pendente

2FA, termos e política de privacidade (LGPD).

O cadastro grava o aceite dos termos, mas **os textos ainda não existem**.

## Retenção e direitos do titular

- Exportação e exclusão de conta e organização: ver contrato 12.
- `data:prune` (diário): auditoria 12 meses, notificações 90 dias, convites vencidos. Ajuste em `RETENTION_*`.
- Versão dos termos gravada no cadastro (`TERMS_VERSION`). Mude quando o texto real existir.
