# Contrato 16 — Landing page, onboarding e estado vazio do Analytics

Pré-requisitos: [00](00-convencoes.md). Só front. **Não há endpoint novo.**

Antes de começar: o front mudou desde a sua última sessão (contas, compositor, integrações, ícones das redes,
formato Story, vídeo). Leia o código atual e **não reverta nada**.

## 1. Landing page em `/`

Hoje `/` redireciona para `/login`. Passa a ser assim: com sessão, vai para `/painel`; sem sessão, mostra a página.
`/` entra na lista de rotas públicas. Deve abrir bem no celular.

Seções, nesta ordem:

1. **Topo:** marca, links "Entrar" (`/login`) e "Criar conta" (`/cadastro`).
2. **Chamada:** "Todas as suas redes sociais. Uma única operação inteligente." e uma frase de apoio sobre
   planejar, aprovar e publicar com a proteção do kit da marca. Botão "Criar conta".
3. **Kit anti-erro (destaque):** antes de publicar, o sistema barra telefone de outra marca, palavra proibida e
   conta trocada, e avisa sobre endereço e preço fora do kit. Dizer que ele confere o **texto**, não a imagem.
4. **Recursos:** calendário e agendamento; aprovação antes de publicar; várias marcas; biblioteca de mídia;
   agentes de IA via API e MCP (o cliente conecta o próprio agente).
5. **Redes:** disponíveis: Instagram, Facebook (Páginas), Bluesky e Telegram. "Em breve": LinkedIn, TikTok,
   YouTube, Threads, Pinterest e X. Ícones em `components/brand-icons.tsx`.
6. **Planos:** `GET /api/v1/plans` (público). Cada item: `name`, `description`, `price_cents` (null = "Sob consulta"),
   `currency`, `limits` (null = sem limite definido; não escrever "ilimitado"). Lista vazia: não mostrar a seção.
   Link "Ver planos" para `/planos`.
7. **Rodapé:** `/termos`, `/privacidade`, contato@socialhub.teatende.online.

**Não escrever:** depoimentos, números de clientes, resultados, preço que não venha da API, período de teste
grátis, cobrança automática ou geração de texto por IA dentro do sistema (ainda não está ligada).
Não divulgar vídeo, Reels e Stories: estão implementados, mas ainda não foram validados.

## 2. Onboarding no `/painel`

Cartão "Primeiros passos", no topo do painel, enquanto algum passo estiver pendente. Cada passo leva à tela.
Seguir o workspace selecionado.

| Passo | Feito quando | Vai para |
|---|---|---|
| Criar uma marca | `GET /brands` devolve ao menos uma | `/marcas` |
| Preencher o kit | `GET /brands/{id}/kit` de alguma marca tem `updated_at` diferente de null | `/marcas` |
| Conectar uma rede | `GET /social-accounts` tem conta com `status` = `connected` | `/contas` |
| Criar o primeiro post | `GET /posts` devolve ao menos um | `/publicacoes/nova` |

Use as rotas que já existem em `app.tsx` se os nomes forem diferentes destes. Mostre só os passos que a pessoa
tem permissão de fazer. Enquanto carrega, não mostre o cartão (evita piscar). "Dispensar" esconde neste
navegador (`localStorage`, por organização). Com tudo feito, o cartão some.

## 3. Analytics sem dados

As métricas são coletadas a cada 6 horas. Quando não houver dado, explicar isso em vez de mostrar tela vazia:
"As métricas são coletadas a cada 6 horas depois da publicação." Valor `null` é "indisponível", nunca zero.
Telegram e LinkedIn não informam métricas.

## Critérios de aceite

- `npm run build` sem erro.
- `/` sem sessão mostra a página; com sessão vai para `/painel`.
- Nada fora de `frontend/` foi alterado (exceto `contratos/PENDENCIAS.md`).
- Textos no arquivo de i18n, como no resto do front.
- Não fazer deploy nem `git push`: o back publica.
