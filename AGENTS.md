# SocialHub AI — instruções para agentes de desenvolvimento

Produto: `prompt-mestre.md`. Infraestrutura: `VPS_AuroraTech_Padrao_Projetos.md`. Situação atual: `docs/DEVELOPMENT_STATUS.md`. **Comece uma sessão nova por `docs/PROXIMA_SESSAO.md`.**

## Divisão de trabalho

- Back: raiz do repositório.
- Front: somente `frontend/` e `contratos/PENDENCIAS.md`.
- A interface entre os dois é `contratos/`. Mudou a API, atualize o contrato e o histórico dele.

## Comandos

```sh
composer setup            # primeira vez
composer dev              # http://localhost:8000
php artisan queue:work    # fila
composer test
php vendor/bin/pint       # estilo
```

Windows com Herd: no Git Bash o `php` não é encontrado; use PowerShell.

## Regras do back

- PHP 8.3 (produção). Banco: MariaDB 10.11; SQLite em desenvolvimento e testes. Sem SQL específico de um dos dois.
- Monólito modular: `app/Modules/<Módulo>/`. Compartilhado em `app/Support/`.
- Model de dados de organização usa o trait `BelongsToOrganization`. `OrganizationMember` é a exceção: **filtre por `organization_id` manualmente**.
- Jobs definem o `TenantContext` explicitamente antes de consultar.
- Rota de organização: `auth` + `organization` + `permission:<nome>`.
- Todo recurso novo tem teste de isolamento entre organizações e de permissão.
- Erros de negócio: `ApiException` com `code` documentado no contrato.
- Ações sensíveis: `Audit::record()`, sem segredos.
- Não inventar endpoint de API externa nem declarar integração pronta sem teste real.
