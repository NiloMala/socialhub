import { ApiError, request } from './api'
import type { Scope } from './modules'
import type { ApiData } from './types'

function query(input: Record<string, string | undefined>) { const p = new URLSearchParams(); Object.entries(input).forEach(([k, v]) => { if (v) p.set(k, v) }); const text = p.toString(); return text ? `?${text}` : '' }
function scoped(scope: Scope) { return { organizationId: scope.organizationId, workspaceId: scope.workspaceId } }
export type Results = { clicks: number; conversions: number; revenue_cents: number; commissions_cents: number }
export type Creator = { id: string; name: string; email: string | null; phone: string | null; location: string | null; niches: string[]; handles: { network: string; handle: string }[]; audience_size: number | null; status: 'invited' | 'active' | 'paused'; commission_type: 'none' | 'percent' | 'fixed'; commission_value: number; notes: string | null; results?: Results }
export type CreatorInput = Omit<Creator, 'id' | 'results'>
export type Campaign = { id: string; name: string; brand_id: string | null; type: string; objective: string | null; product: string | null; target_audience: string | null; budget_cents: number | null; revenue_goal_cents: number | null; starts_on: string | null; ends_on: string | null; status: 'draft' | 'active' | 'completed' | 'canceled' }
export type CampaignInput = Omit<Campaign, 'id'>
export type CampaignDetail = Campaign & { results: Results & { fees_cents: number; cost_cents: number; roi: number | null; revenue_goal_progress: number | null; posts: number }; creators: { creator_id: string; name: string; briefing: string | null; fee_cents: number; results: Results }[]; deliverables: { id: string; creator_id: string; title: string; due_on: string | null; url: string | null; status: 'requested' | 'submitted' | 'approved' | 'rejected' | 'published' }[]; links: { id: string; creator_id: string | null; target_url: string; short_url: string; code: string; coupon: string | null; clicks: number }[]; post_ids: string[] }
export type Automation = { id: string; name: string; brand_id: string; instructions: string; autonomy: 'suggest' | 'draft' | 'approval'; account_ids: string[]; quantity: number; days: number[]; time: string | null; active: boolean; next_run_at: string | null }
export type AutomationInput = Omit<Automation, 'id' | 'next_run_at'>
export type AutomationRun = { id: string; status: 'queued' | 'running' | 'succeeded' | 'failed'; result: { generation_id?: string; post_ids?: string[] } | null; error: string | null; created_at: string; finished_at: string | null }
export type Analytics = { link_clicks?: { total: number; posts: { post_id: string; target_id: string; provider: string; username: string; text: string; published_at: string; clicks: number }[] } | null; period: { from: string; to: string }; accounts: { account_id: string; provider: string; username: string; followers: number | null; followers_growth: number | null; series: { day: string; followers: number }[] }[]; totals: Record<'likes' | 'replies' | 'reposts' | 'quotes' | 'bookmarks' | 'engagement', number | null>; posts_published: number; posts_measured: number; top_posts: { post_id: string; provider: string; username: string; text: string; url: string | null; published_at: string; likes: number | null; replies: number | null; reposts: number | null; quotes: number | null; bookmarks: number | null; engagement: number | null }[]; best_hours: { hour: number; posts: number; average_engagement: number }[] | null; unavailable: string[] }

export const growth = {
  creators: (scope: Scope, search = '', status = '') => request<ApiData<Creator[]>>(`/creators${query({ search, status })}`, scoped(scope)),
  creator: (scope: Scope, id: string) => request<ApiData<Creator>>(`/creators/${id}`, scoped(scope)),
  createCreator: (scope: Scope, body: CreatorInput) => request<ApiData<Creator>>('/creators', { ...scoped(scope), method: 'POST', body }),
  updateCreator: (scope: Scope, id: string, body: CreatorInput) => request<ApiData<Creator>>(`/creators/${id}`, { ...scoped(scope), method: 'PATCH', body }),
  deleteCreator: (scope: Scope, id: string) => request<void>(`/creators/${id}`, { ...scoped(scope), method: 'DELETE' }),
  campaigns: (scope: Scope) => request<ApiData<Campaign[]>>('/campaigns', scoped(scope)),
  campaign: (scope: Scope, id: string) => request<ApiData<CampaignDetail>>(`/campaigns/${id}`, scoped(scope)),
  createCampaign: (scope: Scope, body: CampaignInput) => request<ApiData<Campaign>>('/campaigns', { ...scoped(scope), method: 'POST', body }),
  updateCampaign: (scope: Scope, id: string, body: CampaignInput) => request<ApiData<Campaign>>(`/campaigns/${id}`, { ...scoped(scope), method: 'PATCH', body }),
  deleteCampaign: (scope: Scope, id: string) => request<void>(`/campaigns/${id}`, { ...scoped(scope), method: 'DELETE' }),
  assignCreator: (scope: Scope, id: string, creatorId: string, body: { briefing: string | null; fee_cents: number }) => request<ApiData<CampaignDetail>>(`/campaigns/${id}/creators/${creatorId}`, { ...scoped(scope), method: 'PUT', body }),
  unassignCreator: (scope: Scope, id: string, creatorId: string) => request<void>(`/campaigns/${id}/creators/${creatorId}`, { ...scoped(scope), method: 'DELETE' }),
  attachPost: (scope: Scope, id: string, postId: string) => request<void>(`/campaigns/${id}/posts/${postId}`, { ...scoped(scope), method: 'PUT' }),
  detachPost: (scope: Scope, id: string, postId: string) => request<void>(`/campaigns/${id}/posts/${postId}`, { ...scoped(scope), method: 'DELETE' }),
  createDeliverable: (scope: Scope, id: string, body: { creator_id: string; title: string; due_on: string | null }) => request<ApiData<CampaignDetail['deliverables'][number]>>(`/campaigns/${id}/deliverables`, { ...scoped(scope), method: 'POST', body }),
  updateDeliverable: (scope: Scope, id: string, body: Partial<CampaignDetail['deliverables'][number]>) => request<ApiData<CampaignDetail['deliverables'][number]>>(`/deliverables/${id}`, { ...scoped(scope), method: 'PATCH', body }),
  createLink: (scope: Scope, id: string, body: { target_url: string; creator_id: string | null; coupon: string | null }) => request<ApiData<CampaignDetail['links'][number]>>(`/campaigns/${id}/links`, { ...scoped(scope), method: 'POST', body }),
  createConversion: (scope: Scope, body: { external_id: string; amount_cents: number; code?: string; coupon?: string }) => request<{ data: unknown; duplicate?: boolean }>('/conversions', { ...scoped(scope), method: 'POST', body }),
  automations: (scope: Scope) => request<ApiData<Automation[]>>('/automations', scoped(scope)),
  createAutomation: (scope: Scope, body: AutomationInput) => request<ApiData<Automation>>('/automations', { ...scoped(scope), method: 'POST', body }),
  updateAutomation: (scope: Scope, id: string, body: AutomationInput) => request<ApiData<Automation>>(`/automations/${id}`, { ...scoped(scope), method: 'PATCH', body }),
  deleteAutomation: (scope: Scope, id: string) => request<void>(`/automations/${id}`, { ...scoped(scope), method: 'DELETE' }),
  runAutomation: (scope: Scope, id: string) => request<ApiData<AutomationRun>>(`/automations/${id}/run`, { ...scoped(scope), method: 'POST' }),
  automationRuns: (scope: Scope, id: string) => request<ApiData<AutomationRun[]>>(`/automations/${id}/runs`, scoped(scope)),
  analytics: (scope: Scope, filters: { from?: string; to?: string; brand_id?: string; provider?: string }) => request<ApiData<Analytics>>(`/analytics${query(filters)}`, scoped(scope)),
}

export async function downloadAnalytics(scope: Scope, filters: { from?: string; to?: string; brand_id?: string; provider?: string }) {
  let response: Response
  try { response = await fetch(`/api/v1/analytics/export${query(filters)}`, { credentials: 'same-origin', headers: { Accept: 'text/csv', 'X-Organization-Id': scope.organizationId, 'X-Workspace-Id': scope.workspaceId ?? '' } }) }
  catch { throw new ApiError(0, '', 'Não foi possível conectar. Confira sua internet e tente novamente.') }
  if (!response.ok) { const body = await response.json().catch(() => null); throw new ApiError(response.status, body?.error?.code ?? '', body?.error?.message ?? 'Não foi possível baixar o relatório.') }
  const url = URL.createObjectURL(await response.blob())
  const link = document.createElement('a'); link.href = url; link.download = 'analytics.csv'; document.body.append(link); link.click(); link.remove()
  setTimeout(() => URL.revokeObjectURL(url), 60_000)
}
