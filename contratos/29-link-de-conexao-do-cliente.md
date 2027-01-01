# 29 — Link de conexão do cliente

**Front: liberado. Back: implementado no código local**, ainda não publicado. Para testar em desenvolvimento,
rode `php artisan migrate`. Altere só `frontend/` e `contratos/PENDENCIAS.md`. Sem commit, push ou deploy.

## O que é

A agência gera um link e manda no WhatsApp. O cliente abre no celular e conecta as próprias redes, sem conta
no SocialHub. **A página do cliente (`/conectar/{token}`) já está pronta no back: não faça essa tela nem
crie rota na SPA para `/conectar`.** O front faz só o lado da agência.

## Onde fica

Em **Contas sociais**, um botão **"Gerar link de conexão do cliente"** ao lado de "Conectar conta", e abaixo
das contas a lista **"Links de conexão"**. Mostre os dois só a quem tem `accounts.manage`.

## API (sessão, com `X-Organization-Id` e `X-Workspace-Id`)

### `GET /api/v1/connection-links`

```json
{
  "data": [
    {
      "id": "01…",
      "brand": { "id": "01…", "name": "NetShark Telecom" },
      "providers": ["facebook", "linkedin", "bluesky"],
      "status": "active",
      "single_use": false,
      "expires_at": "2027-01-08T15:00:00+00:00",
      "created_at": "2027-01-01T15:00:00+00:00",
      "opened_at": null,
      "connected_count": 1,
      "events": [
        { "type": "opened", "provider": null, "username": null, "at": "…" },
        { "type": "connected", "provider": "linkedin", "username": "fulano", "at": "…" }
      ]
    }
  ],
  "networks": [
    { "key": "instagram", "name": "Instagram", "status": "pending" },
    { "key": "linkedin", "name": "LinkedIn", "status": "available" },
    { "key": "pinterest", "name": "Pinterest", "status": "soon" }
  ]
}
```

- `brand` pode ser `null`.
- `status` do link: `active`, `expired`, `revoked`, `used` (uso único já usado), `gone` (marca apagada).
- `events[].type`: `opened`, `connected`, `reconnected`.
- `networks[].status`: `available` (o cliente conecta agora), `pending` (em aprovação pela plataforma),
  `soon` (em breve). Use essa lista no formulário; não fixe as redes no código.
- Sem paginação; vêm os 50 mais recentes.

### `POST /api/v1/connection-links`

```json
{ "brand_id": "01…", "providers": ["facebook", "linkedin"], "expires_in": "7d", "single_use": false }
```

Tudo opcional. Padrões: sem marca, todas as redes, `7d` (outras opções `24h` e `30d`), reutilizável.

Resposta `201`: o mesmo objeto da lista, mais:

- `url` — o link. **Só aparece nesta resposta** (no banco fica apenas o hash). Avise na tela: "Copie agora;
  depois não dá para ver este link de novo. Se perder, gere outro."
- `message` — texto pronto para o WhatsApp, já com o link no fim.

Erros: `422` de validação; `422` `no_network_available` (nenhuma rede escolhida está disponível); `403` sem
permissão; `429` muitas tentativas.

### `DELETE /api/v1/connection-links/{id}`

Revoga. Resposta `204`. Peça confirmação.

## Tela

Formulário (num diálogo, como os outros):

1. **Marca** (opcional; se o workspace tiver só uma, já venha selecionada).
2. **Redes**: caixas marcadas por padrão. As `pending` e `soon` aparecem com o selo "Em aprovação" ou
   "Em breve" e a frase "o cliente ainda não consegue conectar". Podem continuar marcadas: quando a
   plataforma liberar, o mesmo link passa a oferecer o botão.
3. **Validade**: 24 horas, 7 dias (padrão), 30 dias.
4. **Uso único** (desmarcado): "O link fecha depois da primeira conexão."

Depois de gerar, no mesmo diálogo:

- o link, com botão **Copiar**;
- a mensagem num campo **editável**;
- botão **Abrir no WhatsApp**: `https://wa.me/?text=<mensagem editada, com encodeURIComponent>` em nova aba
  (`rel="noopener noreferrer"`).

Lista: marca, redes, situação (Ativo, Vencido, Revogado, Usado), criado em, vale até, "Aberto em …" ou
"Ainda não aberto", quantas contas conectaram e, ao expandir, o histórico (rede, @ e data). Botão
**Revogar** só nos ativos. Estado vazio com uma frase explicando para que serve.

Não guarde o link em `localStorage` nem em logs do navegador.

## Conferir antes de entregar

`npm run build`, tela de 360 px, tema claro e escuro, permissão sem `accounts.manage`, erro 422 e lista vazia.

## Histórico

- 2027-01-01 — criação.
