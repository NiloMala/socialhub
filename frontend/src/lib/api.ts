import type { ApiData, ApiErrorBody, Me, Organization, OrganizationMembership, User } from './types'

const base = '/api/v1'
const writes = new Set(['POST', 'PUT', 'PATCH', 'DELETE'])
let csrfReady = false

export class ApiError extends Error {
  constructor(public status: number, public code: string, message: string, public fields: Record<string, string[]> = {}, public requestId = '', public retryAfter = 0) {
    super(message)
    this.name = 'ApiError'
  }
}

function cookie(name: string) {
  const entry = document.cookie.split('; ').find((item) => item.startsWith(`${name}=`))
  return entry ? decodeURIComponent(entry.slice(name.length + 1)) : ''
}

async function csrf() {
  const response = await fetch('/sanctum/csrf-cookie', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
  if (!response.ok) throw new ApiError(response.status, '', 'Não foi possível iniciar a sessão segura.')
  csrfReady = true
}
export async function ensureCsrf() { if (!csrfReady) await csrf() }
export async function renewCsrf() { csrfReady = false; await csrf() }
export function xsrfToken() { return cookie('XSRF-TOKEN') }

type RequestOptions = { method?: string; body?: unknown; organizationId?: string; workspaceId?: string }

export async function request<T>(path: string, options: RequestOptions = {}, retried = false): Promise<T> {
  const method = options.method ?? 'GET'
  if (writes.has(method) && !csrfReady) await csrf()
  const headers: Record<string, string> = { Accept: 'application/json' }
  const multipart = options.body instanceof FormData
  if (options.body !== undefined && !multipart) headers['Content-Type'] = 'application/json'
  if (writes.has(method)) headers['X-XSRF-TOKEN'] = cookie('XSRF-TOKEN')
  if (options.organizationId) headers['X-Organization-Id'] = options.organizationId
  if (options.workspaceId) headers['X-Workspace-Id'] = options.workspaceId
  let response: Response
  try {
    response = await fetch(`${base}${path}`, {
      method,
      credentials: 'same-origin',
      headers,
      body: options.body === undefined ? undefined : multipart ? options.body as FormData : JSON.stringify(options.body),
    })
  } catch {
    throw new ApiError(0, '', 'Não foi possível conectar. Confira sua internet e tente novamente.')
  }
  if (response.status === 419 && !retried) {
    csrfReady = false
    await csrf()
    return request<T>(path, options, true)
  }
  if (!response.ok) {
    const payload = await response.json().catch(() => null) as ApiErrorBody | null
    const detail = payload?.error
    const error = new ApiError(response.status, detail?.code ?? '', detail?.message ?? 'Não foi possível concluir a solicitação.', detail?.fields, detail?.request_id ?? response.headers.get('X-Request-Id') ?? '', Number(response.headers.get('Retry-After') ?? 0))
    if (response.status === 401 && path !== '/me') window.dispatchEvent(new Event('socialhub:unauthenticated'))
    throw error
  }
  if (response.status === 204) return undefined as T
  return response.json() as Promise<T>
}

export const api = {
  me: () => request<ApiData<Me>>('/me'),
  authProviders: () => request<ApiData<{ google: boolean }>>('/auth/providers'),
  login: (body: { email: string; password: string; remember: boolean }) => request<ApiData<Me>>('/auth/login', { method: 'POST', body }),
  register: (body: { name: string; email: string; password: string; password_confirmation: string; organization_name: string; timezone: string; terms_accepted: true }) => request<ApiData<Me>>('/auth/register', { method: 'POST', body }),
  logout: () => request<void>('/auth/logout', { method: 'POST' }),
  forgotPassword: (email: string) => request<ApiData<{ message: string }>>('/auth/forgot-password', { method: 'POST', body: { email } }),
  resetPassword: (body: { token: string; email: string; password: string; password_confirmation: string }) => request<ApiData<{ message: string }>>('/auth/reset-password', { method: 'POST', body }),
  resendEmail: () => request<ApiData<{ message: string }>>('/auth/email/resend', { method: 'POST' }),
  updateMe: (body: Partial<Pick<User, 'name' | 'locale' | 'timezone'>>) => request<ApiData<User>>('/me', { method: 'PATCH', body }),
  updatePassword: (body: { current_password: string; password: string; password_confirmation: string }) => request<void>('/me/password', { method: 'PUT', body }),
  exportMe: (password: string) => request<{ data: unknown }>('/me/export', { method: 'POST', body: { password } }),
  deleteMe: (password: string) => request<void>('/me', { method: 'DELETE', body: { password } }),
  deleteOrganization: (organizationId: string, body: { password: string; name: string }) => request<void>('/organization', { method: 'DELETE', organizationId, body }),
  createOrganization: (body: { name: string; timezone: string }) => request<ApiData<OrganizationMembership>>('/organizations', { method: 'POST', body }),
  organization: (organizationId: string) => request<ApiData<Organization>>('/organization', { organizationId }),
  updateOrganization: (organizationId: string, body: Partial<Pick<Organization, 'name' | 'timezone'>>) => request<ApiData<Organization>>('/organization', { method: 'PATCH', organizationId, body }),
}
