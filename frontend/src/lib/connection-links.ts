import { request } from './api'
import type { Scope } from './modules'
import type { ApiData } from './types'

export type ConnectionNetwork = { key: string; name: string; status: 'available' | 'pending' | 'soon' }
export type ConnectionLink = {
  id: string
  brand: { id: string; name: string } | null
  providers: string[]
  status: 'active' | 'expired' | 'revoked' | 'used' | 'gone'
  single_use: boolean
  expires_at: string
  created_at: string
  opened_at: string | null
  connected_count: number
  events: { type: 'opened' | 'connected' | 'reconnected'; provider: string | null; username: string | null; at: string }[]
}
export type ConnectionLinkInput = { brand_id: string | null; providers: string[]; expires_in: '24h' | '7d' | '30d'; single_use: boolean }
export type CreatedConnectionLink = ConnectionLink & { url: string; message: string }

export const connectionLinks = {
  list: (scope: Scope) => request<{ data: ConnectionLink[]; networks: ConnectionNetwork[] }>('/connection-links', scope),
  create: (scope: Scope, body: ConnectionLinkInput) => request<ApiData<CreatedConnectionLink>>('/connection-links', { ...scope, method: 'POST', body }),
  revoke: (scope: Scope, id: string) => request<void>(`/connection-links/${encodeURIComponent(id)}`, { ...scope, method: 'DELETE' }),
}
