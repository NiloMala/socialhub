# Contrato 08 — Dashboard e notificações

Pré-requisito: [07](07-agendamento-calendario.md). Base: `/api/v1`.

## 1. Tipos

```ts
export interface Dashboard {
  period: { from: IsoDate; to: IsoDate }
  accounts: { connected: number; expired: number }
  posts: { published: number; scheduled: number; pending_approval: number; failed: number; drafts: number }
  by_provider: { provider: ProviderKey; published: number; failed: number }[]
  upcoming: { id: Ulid; title: string | null; text: string; scheduled_at: IsoDate }[]
  activity: { post_id: Ulid; type: string; message: string | null; created_at: IsoDate }[]
  alerts: { type: 'account_expired'; account_id: Ulid; message: string }[]
  storage_used_bytes: number | null
  metrics: Record<'reach' | 'impressions' | 'engagement' | 'followers_growth' | 'clicks' | 'conversions' | 'revenue', number | null>
}

export interface Notification {
  id: Ulid; type: string; title: string; body: string | null
  link: string | null; workspace_id: Ulid | null; read: boolean; created_at: IsoDate
}
```

## 2. Endpoints — **[org]**

| Método | Rota | Acesso | Sucesso |
|--------|------|--------|---------|
| GET | `/dashboard?from=&to=&brand_id=&provider=` **[workspace]** | `posts.view` | `200` `ApiData<Dashboard>` (padrão: 30 dias) |
| GET | `/notifications?page=` | membro | `200` `ApiList<Notification>` |
| GET | `/notifications/count` | membro | `200` `{ data: { unread: number } }` |
| POST | `/notifications/{id}/read` | membro | `204` |
| POST | `/notifications/read-all` | membro | `204` |

## 3. Telas

- `/painel`: cartões, gráfico por rede, próximas publicações, atividade, alertas e filtros de marca, rede e período.
- Sino no header com contador (consultar a cada 60 s) e lista; clicar marca como lida e navega para `link`.

Os valores de `metrics` vêm `null`: mostre **"Indisponível"**, sem gráfico nem zero. Não crie cartões de recomendação da IA nem de creators.

## 4. Critérios de aceite

- [ ] Números batem com as publicações.
- [ ] Métricas aparecem como indisponíveis.
- [ ] Notificação de falha e de aprovação chegam e são marcadas como lidas.

## Histórico

- 2026-12-29 — Versão inicial.
