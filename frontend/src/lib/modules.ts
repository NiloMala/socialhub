import { request } from './api'
import type { ApiData, ApiList, Brand, BrandKit, BrandKitInput, Invitation, InvitationLookup, Me, MediaAsset, MediaFolder, MediaUsage, Member, RoleInfo, SocialAccount, SocialProvider, UserSession, Workspace } from './types'

export type Scope = { organizationId: string; workspaceId?: string }
function params(input: Record<string, string | number | boolean | null | undefined>) {
  const search = new URLSearchParams()
  Object.entries(input).forEach(([key, value]) => { if (value !== null && value !== undefined && value !== '') search.set(key, String(value)) })
  const value = search.toString()
  return value ? `?${value}` : ''
}
function org(scope: Scope) { return { organizationId: scope.organizationId } }
function scoped(scope: Scope) { return { organizationId: scope.organizationId, workspaceId: scope.workspaceId } }

export const modules = {
  workspaces: (scope: Scope, page = 1) => request<ApiList<Workspace>>(`/workspaces${params({ page })}`, org(scope)),
  createWorkspace: (scope: Scope, name: string) => request<ApiData<Workspace>>('/workspaces', { ...org(scope), method: 'POST', body: { name } }),
  updateWorkspace: (scope: Scope, id: string, name: string) => request<ApiData<Workspace>>(`/workspaces/${id}`, { ...org(scope), method: 'PATCH', body: { name } }),
  deleteWorkspace: (scope: Scope, id: string) => request<void>(`/workspaces/${id}`, { ...org(scope), method: 'DELETE' }),
  brands: (scope: Scope, options: { search?: string; page?: number; per_page?: number } = {}) => request<ApiList<Brand>>(`/brands${params(options)}`, scoped(scope)),
  brand: (scope: Scope, id: string) => request<ApiData<Brand>>(`/brands/${id}`, scoped(scope)),
  createBrand: (scope: Scope, body: { name: string; description?: string | null; website?: string | null }) => request<ApiData<Brand>>('/brands', { ...scoped(scope), method: 'POST', body }),
  updateBrand: (scope: Scope, id: string, body: Partial<Pick<Brand, 'name' | 'description' | 'website'>>) => request<ApiData<Brand>>(`/brands/${id}`, { ...scoped(scope), method: 'PATCH', body }),
  deleteBrand: (scope: Scope, id: string) => request<void>(`/brands/${id}`, { ...scoped(scope), method: 'DELETE' }),
  brandKit: (scope: Scope, id: string) => request<ApiData<BrandKit>>(`/brands/${id}/kit`, scoped(scope)),
  saveBrandKit: (scope: Scope, id: string, body: BrandKitInput) => request<ApiData<BrandKit>>(`/brands/${id}/kit`, { ...scoped(scope), method: 'PUT', body }),
  roles: (scope: Scope) => request<ApiData<RoleInfo[]>>('/roles', org(scope)),
  members: (scope: Scope, page = 1) => request<ApiList<Member>>(`/members${params({ page })}`, org(scope)),
  updateMember: (scope: Scope, id: string, body: Partial<Pick<Member, 'role' | 'all_workspaces' | 'workspace_ids'>>) => request<ApiData<Member>>(`/members/${id}`, { ...org(scope), method: 'PATCH', body }),
  deleteMember: (scope: Scope, id: string) => request<void>(`/members/${id}`, { ...org(scope), method: 'DELETE' }),
  leaveOrganization: (scope: Scope) => request<void>('/organization/leave', { ...org(scope), method: 'POST' }),
  invitations: (scope: Scope, page = 1) => request<ApiList<Invitation>>(`/invitations${params({ page })}`, org(scope)),
  createInvitation: (scope: Scope, body: { email: string; role: RoleInfo['value']; all_workspaces: boolean; workspace_ids: string[] }) => request<ApiData<Invitation>>('/invitations', { ...org(scope), method: 'POST', body }),
  resendInvitation: (scope: Scope, id: string) => request<ApiData<Invitation>>(`/invitations/${id}/resend`, { ...org(scope), method: 'POST' }),
  deleteInvitation: (scope: Scope, id: string) => request<void>(`/invitations/${id}`, { ...org(scope), method: 'DELETE' }),
  lookupInvitation: (token: string) => request<ApiData<InvitationLookup>>('/invitations/lookup', { method: 'POST', body: { token } }),
  acceptInvitation: (body: { token: string; name?: string; password?: string; password_confirmation?: string; terms_accepted?: true; timezone?: string }) => request<ApiData<Me>>('/invitations/accept', { method: 'POST', body }),
  sessions: () => request<ApiData<UserSession[]>>('/me/sessions'),
  deleteSession: (id: string) => request<void>(`/me/sessions/${id}`, { method: 'DELETE' }),
  deleteOtherSessions: () => request<void>('/me/sessions', { method: 'DELETE' }),
  providers: (scope: Scope) => request<ApiData<SocialProvider[]>>('/social-providers', org(scope)),
  accounts: (scope: Scope, options: { brand_id?: string; provider?: string; status?: string; page?: number } = {}) => request<ApiList<SocialAccount>>(`/social-accounts${params(options)}`, scoped(scope)),
  account: (scope: Scope, id: string) => request<ApiData<SocialAccount>>(`/social-accounts/${id}`, scoped(scope)),
  connectAccount: (scope: Scope, body: ({ provider: 'bluesky'; app_password: string } | { provider: 'telegram'; bot_token: string }) & { identifier: string; brand_id: string | null; consent: true }) => request<ApiData<SocialAccount>>('/social-accounts', { ...scoped(scope), method: 'POST', body }),
  updateAccount: (scope: Scope, id: string, body: { brand_id?: string | null; responsible_user_id?: string | null }) => request<ApiData<SocialAccount>>(`/social-accounts/${id}`, { ...scoped(scope), method: 'PATCH', body }),
  verifyAccount: (scope: Scope, id: string) => request<ApiData<SocialAccount>>(`/social-accounts/${id}/verify`, { ...scoped(scope), method: 'POST' }),
  startMeta: (scope: Scope, body: { brand_id: string | null; consent: true }) => request<ApiData<{ url: string }>>('/social-accounts/meta/start', { ...scoped(scope), method: 'POST', body }),
  startLinkedIn: (scope: Scope, body: { brand_id: string | null; consent: true }) => request<ApiData<{ url: string }>>('/social-accounts/linkedin/start', { ...scoped(scope), method: 'POST', body }),
  startThreads: (scope: Scope, body: { brand_id: string | null; consent: true }) => request<ApiData<{ url: string }>>('/social-accounts/threads/start', { ...scoped(scope), method: 'POST', body }),
  reconnectAccount: (scope: Scope, id: string, body: { app_password: string } | { bot_token: string }) => request<ApiData<SocialAccount>>(`/social-accounts/${id}/reconnect`, { ...scoped(scope), method: 'POST', body }),
  deleteAccount: (scope: Scope, id: string) => request<void>(`/social-accounts/${id}`, { ...scoped(scope), method: 'DELETE' }),
  media: (scope: Scope, options: { search?: string; kind?: string; folder_id?: string; brand_id?: string; tag?: string; favorite?: string; page?: number } = {}) => request<ApiList<MediaAsset>>(`/media${params(options)}`, scoped(scope)),
  mediaAsset: (scope: Scope, id: string) => request<ApiData<MediaAsset>>(`/media/${id}`, scoped(scope)),
  mediaUsage: (scope: Scope) => request<ApiData<MediaUsage>>('/media/usage', scoped(scope)),
  updateMedia: (scope: Scope, id: string, body: Partial<Pick<MediaAsset, 'name' | 'alt_text' | 'tags' | 'is_favorite' | 'folder_id' | 'brand_id'>>) => request<ApiData<MediaAsset>>(`/media/${id}`, { ...scoped(scope), method: 'PATCH', body }),
  deleteMedia: (scope: Scope, id: string) => request<void>(`/media/${id}`, { ...scoped(scope), method: 'DELETE' }),
  folders: (scope: Scope) => request<ApiData<MediaFolder[]>>('/media-folders', scoped(scope)),
  createFolder: (scope: Scope, name: string) => request<ApiData<MediaFolder>>('/media-folders', { ...scoped(scope), method: 'POST', body: { name } }),
  updateFolder: (scope: Scope, id: string, name: string) => request<ApiData<MediaFolder>>(`/media-folders/${id}`, { ...scoped(scope), method: 'PATCH', body: { name } }),
  deleteFolder: (scope: Scope, id: string) => request<void>(`/media-folders/${id}`, { ...scoped(scope), method: 'DELETE' }),
}

export async function allBrands(scope: Scope): Promise<Brand[]> {
  const result: Brand[] = []
  let page = 1
  while (true) {
    const response = await modules.brands(scope, { page, per_page: 100 })
    result.push(...response.data)
    if (page >= response.meta.last_page) return result
    page++
  }
}

export async function allAccounts(scope: Scope): Promise<SocialAccount[]> {
  const result: SocialAccount[] = []
  let page = 1
  while (true) {
    const response = await modules.accounts(scope, { page })
    result.push(...response.data)
    if (page >= response.meta.last_page) return result
    page++
  }
}

export async function allMembers(scope: Scope): Promise<Member[]> {
  const result: Member[] = []
  let page = 1
  while (true) {
    const response = await modules.members(scope, page)
    result.push(...response.data)
    if (page >= response.meta.last_page) return result
    page++
  }
}

export async function allConnectedAccounts(scope: Scope): Promise<SocialAccount[]> {
  const result: SocialAccount[] = []
  let page = 1
  while (true) {
    const response = await modules.accounts(scope, { status: 'connected', page })
    result.push(...response.data)
    if (page >= response.meta.last_page) return result
    page++
  }
}
