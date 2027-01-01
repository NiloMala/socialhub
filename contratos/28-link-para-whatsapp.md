# 28 — Link por publicação para o WhatsApp

**Front: liberado. Back: implementado no código local** (153 testes), ainda não publicado. Já dá para testar
com o back local depois de `php artisan migrate`. Trate campo ausente como `null`, sem quebrar a tela.
Sem commit, push ou deploy. Mexa só em `frontend/`.

## Objetivo

Saber quantos cliques cada publicação, em cada rede, levou para o WhatsApp da empresa.
Chame de **cliques**. Nunca de conversas, contatos, leads ou vendas: o sistema não sabe se a pessoa
enviou a mensagem.

## API

Mesmos cabeçalhos e permissões de hoje.

### Kit da marca — `GET` e `PUT /brands/{brand}/kit`

- `whatsapp_number`: `string | null`, só dígitos, com DDI e DDD (ex.: `5511900000000`), 10 a 15 dígitos.
  Erro de formato: 422 no campo `whatsapp_number`.

### Publicação — criar, editar e consultar

- `whatsapp`: `{ "message": string } | null`. `message`: 1 a 300 caracteres. `null` desliga.
- Não pode ser usado junto com `link`: 422 no campo `whatsapp`.
- Rascunho salva mesmo sem número no kit. Para aprovar, agendar ou publicar, a marca precisa ter o número;
  sem ele, `422 post_invalid` com a mensagem no destino.

### Cada destino (`targets[]`)

- `tracking`: `{ "url": string, "clicks": number } | null`. Fica `null` até a publicação ser enviada.
- Nas redes onde o link não é clicável (`instagram` e `tiktok`) não há link: `tracking` fica `null` e a
  validação traz o motivo em `warnings`.

### `GET /analytics`

Campo novo:

```json
"link_clicks": {
  "total": 0,
  "posts": [
    { "post_id": "…", "target_id": "…", "provider": "facebook", "username": "…", "text": "…",
      "published_at": "…", "clicks": 0 }
  ]
}
```

Segue os filtros de período, marca e rede já usados na tela. `posts` vem ordenado por cliques.

## Telas

1. **Marca → Kit:** campo "WhatsApp da empresa", com exemplo e ajuda "DDI + DDD + número, só dígitos".
2. **Nova publicação e edição:** opção "Levar para o WhatsApp". Ligada, mostra o campo "Mensagem que já
   vai escrita" (ex.: "Oi, vi a publicação sobre o plano de 300 Mega") e desativa o campo de link.
   - Se a marca escolhida não tiver número, avisar e levar ao kit.
   - Na pré-visualização e na contagem de caracteres, considerar o link como 40 caracteres a mais.
   - Se houver Instagram ou TikTok entre os destinos, avisar: "Nessa rede o link não é clicável e não será
     adicionado."
3. **Publicação aberta:** em cada destino com `tracking`, mostrar os cliques e um botão de copiar o link.
4. **Analytics:** seção "Cliques para o WhatsApp", com o total e a lista por publicação e rede. Sem nenhum
   link: estado vazio explicando como ligar na publicação. Nota fixa: "Clique não significa que a pessoa
   enviou mensagem."
5. Tudo utilizável em 360 px, nos temas claro e escuro.

## Entrega

`npm run build` sem erros e uma nota curta do que foi feito e do que não deu para testar sem o back.

## Histórico

- 2027-01-01: criado. No mesmo dia o back ficou pronto, sem mudar o formato descrito acima.
