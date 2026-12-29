# SocialHub AI

Plataforma SaaS multi-tenant de gestão, automação e IA para redes sociais.

Stack: Laravel 13 (PHP 8.3), MariaDB, SPA React em `frontend/`.

## Rodando localmente

```sh
composer setup
composer dev              # API em http://localhost:8000
php artisan queue:work    # e-mails e jobs
php artisan schedule:work # agendamentos e webhooks
composer test
```

Documentação em [docs/](docs/) e contratos da API em [contratos/](contratos/README.md).
