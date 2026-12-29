# Testes

`composer test` roda tudo em SQLite, sem chamadas externas. Provedores (Bluesky, Claude, webhooks) são simulados, então **não provam que a integração real funciona**.

Ao rodar pastas em paralelo, deixe `Media` de fora: ela divide o disco de teste com `Posts`.

Falta: MariaDB, front integrado e validações com contas reais.
