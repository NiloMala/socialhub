# SocialHub AI — front

SPA em React 19, TypeScript, Vite e Tailwind CSS. A interface segue os contratos `00` a `18` em `../contratos/`, com a identidade visual do SocialHub AI.

## Desenvolvimento

Com o Laravel em `http://localhost:8000`:

```sh
cd frontend
npm install
npm run dev
```

Acesse `http://localhost:5173`. O Vite encaminha `/api` e `/sanctum` ao Laravel. Use `localhost` em ambos os serviços para a sessão por cookie funcionar.

## Build

```sh
npm run build
```

O build sai em `../public/spa` e é servido pelo Laravel nas rotas da SPA. As páginas são carregadas por rota.

## Escopo atual

- Conta, sessão, organizações, workspaces, marcas e Brand Kit.
- Equipe, convites, permissões, sessões ativas, contas sociais e biblioteca de mídia.
- Publicações, modelos, calendário, dashboard e notificações.
- Estúdio IA, API, MCP, webhooks, planos, assinatura e administração global.
- Exportação de dados e exclusão de conta ou organização conforme o contrato de privacidade.
- Campanhas, creators, links, vendas, entregas, agentes, automações e analytics.
- Landing pública, primeiros passos por workspace e orientação quando Analytics ainda não tem dados.

Integrações externas exigem credenciais e validação real no back. Recursos sem contrato liberado aparecem desabilitados no menu.

## Estrutura

- `src/lib/api.ts`: cliente HTTP, CSRF, headers e erros.
- `src/lib/session.tsx`: sessão, permissões e seleção de organização/workspace.
- `src/pages/`: telas públicas e internas.
- `src/i18n/pt-BR.ts`: textos da interface.
- `src/components/`: componentes de interface e layout.

Pendências de contrato e ambiente ficam em `../contratos/PENDENCIAS.md`.
