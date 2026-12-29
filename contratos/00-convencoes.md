# Contrato 00 — Convenções gerais

Vale para todos os módulos. Leia antes de qualquer outro contrato.

## 1. Divisão do repositório

| Pasta | Responsável |
|-------|-------------|
| `frontend/` | Front |
| `contratos/PENDENCIAS.md` | Front escreve, back responde |
| Todo o resto | Back. O front não altera. |

## 2. Stack do front

- React + TypeScript + Vite, como SPA, em `frontend/`.
- Tailwind CSS, React Router e TanStack Query.
- **Não usar Next.js nem SSR.** A VPS não roda Node para esta aplicação: o Laravel serve o build estático.
- Textos em pt-BR, centralizados em arquivos de tradução para receber `en` e `es` depois.

### Desenvolvimento

O back roda em `http://localhost:8000` e o front em `http://localhost:5173`. O Vite faz proxy, então o código usa **somente URLs relativas** (`/api/v1/...`). Acesse por `localhost`, não por `127.0.0.1`.

```ts
// frontend/vite.config.ts
export default defineConfig(({ command }) => ({
  plugins: [react(), tailwindcss()],
  base: command === 'build' ? '/spa/' : '/',
  build: { outDir: '../public/spa', emptyOutDir: true },
  server: {
    port: 5173,
    strictPort: true,
    proxy: {
      '/api': 'http://localhost:8000',
      '/sanctum': 'http://localhost:8000',
    },
  },
}))
```

Para subir o back, na raiz: `composer dev` (servidor; use este, e não `artisan serve`, para uploads grandes) e, em outro terminal, `php artisan queue:work` (envio de e-mails). Em desenvolvimento os e-mails não são enviados: os links aparecem em `storage/logs/laravel.log`.

### Produção

`npm run build` gera `public/spa`. O Laravel devolve o `index.html` para qualquer rota que não seja `/api`, `/sanctum`, `/storage` ou `/up`. As rotas do React Router ficam na raiz (`/login`, `/painel`), **sem** `basename`.

## 3. Autenticação e CSRF

Sessão por cookie HttpOnly. **Não existe token no front; não guarde credencial em `localStorage`.**

1. Antes da primeira escrita, chame `GET /sanctum/csrf-cookie` (204). Ele cria o cookie `XSRF-TOKEN`.
2. Em todo `POST`, `PUT`, `PATCH` e `DELETE`, envie o header `X-XSRF-TOKEN` com o valor do cookie **após `decodeURIComponent`**.
3. Use `credentials: 'same-origin'`.
4. Se vier `419`, chame o `csrf-cookie` de novo e repita a requisição **uma única vez**.

## 4. Headers

| Header | Quando |
|--------|--------|
| `Accept: application/json` | Sempre |
| `Content-Type: application/json` | Quando houver corpo JSON |
| `X-XSRF-TOKEN` | Toda escrita |
| `X-Organization-Id` | Endpoints marcados com **[org]** |
| `X-Workspace-Id` | Endpoints marcados com **[workspace]** (a partir do contrato 02) |

Guarde em `localStorage` apenas os **IDs** da organização e do workspace ativos. Ao carregar, confira se ainda aparecem em `GET /api/v1/me`; se não, use o primeiro disponível. Ao trocar de organização, limpe todo o cache do TanStack Query.

Toda resposta traz `X-Request-Id`. Mostre esse código nas telas de erro inesperado.

## 5. Formato das respostas

```jsonc
// Objeto
{ "data": { "id": "01K..." } }

// Lista paginada (?page=1&per_page=20, máximo 100)
{ "data": [], "meta": { "page": 1, "per_page": 20, "total": 0, "last_page": 1 } }
```

`204` não tem corpo.

- **IDs:** ULID em string (minúsculas). Trate como texto opaco, nunca como número.
- **Campos:** `snake_case`.
- **Datas:** UTC em ISO 8601, `2026-12-29T12:00:00Z`. Exiba no fuso do usuário (`user.timezone`).
- **Valor indisponível:** vem `null`. Mostre "Indisponível", **nunca `0`**.

## 6. Erros

Todo erro de `/api` tem este formato:

```json
{
  "error": {
    "code": "validation_failed",
    "message": "Confira os campos destacados.",
    "fields": { "email": ["O campo e-mail é obrigatório."] },
    "request_id": "01KDN3..."
  }
}
```

`fields` só existe em `validation_failed`. `message` já vem em português e pode ser exibida. **Decida o comportamento por `code`, nunca pelo texto.**

| HTTP | `code` | O que o front faz |
|------|--------|-------------------|
| 400 | `organization_required` | Falta `X-Organization-Id`: é bug do front |
| 400 | `bad_request` | Mostra a mensagem |
| 401 | `unauthenticated` | Limpa o cache e vai para `/login`, guardando a rota de origem |
| 403 | `forbidden` | Mostra "Você não tem permissão" |
| 403 | `stateful_origin_required` | Origem não autorizada: revise o proxy |
| 404 | `not_found` | Tela ou aviso de não encontrado |
| 404 | `organization_not_found` | Recarrega `/me` e troca de organização |
| 405 | `method_not_allowed` | É bug do front |
| 409 | `conflict` | Mostra a mensagem e recarrega o recurso |
| 419 | `csrf_token_mismatch` | Renova o CSRF e repete uma vez |
| 422 | `validation_failed` | Mostra cada erro no campo |
| 429 | `too_many_requests` | Bloqueia o botão pelo tempo do header `Retry-After` (segundos) |
| 500 | `server_error` | Mensagem genérica com o `request_id` |
| 503 | `service_unavailable` | Aviso de manutenção |

Código desconhecido: trate pelo status HTTP. Os contratos dos módulos podem acrescentar códigos.

## 7. Permissões

`GET /api/v1/me` devolve `permissions` por organização. Use para esconder ou desabilitar ações: `can('organization.update')`. **Não decida por `role`**, porque os papéis podem mudar. O back valida tudo de novo.

## 8. Interface

- Tema claro e escuro, responsivo a partir de 360 px, navegável por teclado e com foco visível.
- Toda tela com dados tem quatro estados: carregando, vazio, erro (com "Tentar novamente") e conteúdo.
- Botão de envio fica desabilitado durante a requisição.
- **Nada de dado fictício.** O que ainda não tem contrato aparece no menu como "Em breve", sem números nem gráficos de exemplo.

## 9. Tipos base

```ts
export type Ulid = string
export type IsoDate = string

export interface ApiData<T> { data: T }
export interface ApiList<T> {
  data: T[]
  meta: { page: number; per_page: number; total: number; last_page: number }
}
export interface ApiError {
  error: {
    code: string
    message: string
    fields?: Record<string, string[]>
    request_id: string
  }
}
```

## Histórico

- 2026-12-29 — Versão inicial.
