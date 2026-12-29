# Contrato 12 — Privacidade (LGPD)

Pré-requisitos: [00](00-convencoes.md) e [01](01-autenticacao-organizacao.md). Só com sessão; limite de 5 por minuto.

| Rota | Corpo | Resposta |
|---|---|---|
| `POST /me/export` | `{"password"}` | `200` `{"data": {generated_at, account, organizations, sessions, activity, ai_requests, notifications}}` |
| `DELETE /me` | `{"password"}` | `204`; a sessão termina. `409 sole_owner` se for o único proprietário de alguma organização |
| `DELETE /organization` (com `X-Organization-Id`) | `{"password", "name"}` | `204`. Só o proprietário; `name` deve ser idêntico ao nome da organização |

Senha errada: `422` em `fields.password`.

## Telas

- Perfil → "Meus dados": baixar o JSON como arquivo (`meus-dados.json`) e "Excluir minha conta".
- Organização → zona de perigo: "Excluir organização" (só proprietário), pedindo o nome e a senha.
- Deixe claro que a exclusão é definitiva e apaga publicações, arquivos, contas conectadas e chaves. O que já foi publicado nas redes continua lá.
- Depois de excluir a organização, recarregue o `/me` e vá para outra organização ou para a criação.

## Critérios de aceite

- [ ] Confirmação em duas etapas nas exclusões.
- [ ] Mensagem de `sole_owner` mostrada como a API enviou.
