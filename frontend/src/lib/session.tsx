import { createContext, useContext, useEffect, useMemo, useState, type ReactNode } from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { api, ApiError } from './api'
import type { Me, OrganizationMembership, Permission, WorkspaceSummary } from './types'

const organizationKey = 'socialhub.organization_id'
const workspaceKey = 'socialhub.workspace_id'

type Session = {
  me?: Me
  loading: boolean
  error: unknown
  refetch: () => void
  organization?: OrganizationMembership
  workspace?: WorkspaceSummary
  selectOrganization: (id: string) => void
  selectWorkspace: (id: string) => void
  refreshMe: () => Promise<Me | undefined>
  establish: (me: Me) => void
  clear: () => void
  can: (permission: Permission) => boolean
}
const SessionContext = createContext<Session | null>(null)

export function SessionProvider({ children }: { children: ReactNode }) {
  const queryClient = useQueryClient()
  const query = useQuery({ queryKey: ['me'], queryFn: async () => (await api.me()).data, retry: false, staleTime: 30_000 })
  const [currentMe, setCurrentMe] = useState<Me | null | undefined>(undefined)
  const [organizationId, setOrganizationId] = useState(() => localStorage.getItem(organizationKey) ?? '')
  const [workspaceId, setWorkspaceId] = useState(() => localStorage.getItem(workspaceKey) ?? '')
  const me = currentMe === undefined ? query.data : currentMe ?? undefined
  const organization = me?.organizations.find((item) => item.id === organizationId) ?? me?.organizations[0]
  const workspace = organization?.workspaces.find((item) => item.id === workspaceId) ?? organization?.workspaces[0]

  useEffect(() => {
    if (!me) return
    if (organization && organization.id !== organizationId) { localStorage.setItem(organizationKey, organization.id); setOrganizationId(organization.id) }
    if (!organization) { localStorage.removeItem(organizationKey); setOrganizationId('') }
    if (workspace && workspace.id !== workspaceId) { localStorage.setItem(workspaceKey, workspace.id); setWorkspaceId(workspace.id) }
    if (!workspace) { localStorage.removeItem(workspaceKey); setWorkspaceId('') }
  }, [me, organization, organizationId, workspace, workspaceId])

  function resetCache(meData: Me) { queryClient.clear(); setCurrentMe(meData); queryClient.setQueryData(['me'], meData) }
  function selectOrganization(id: string) {
    const nextMe = queryClient.getQueryData<Me>(['me']) ?? me
    if (!nextMe || id === organization?.id || !nextMe.organizations.some((item) => item.id === id)) return
    const next = nextMe.organizations.find((item) => item.id === id)!
    localStorage.setItem(organizationKey, id); setOrganizationId(id)
    const first = next.workspaces[0]
    if (first) { localStorage.setItem(workspaceKey, first.id); setWorkspaceId(first.id) }
    else { localStorage.removeItem(workspaceKey); setWorkspaceId('') }
    resetCache(nextMe)
  }
  function selectWorkspace(id: string) {
    if (!me || !organization?.workspaces.some((item) => item.id === id)) return
    localStorage.setItem(workspaceKey, id); setWorkspaceId(id); resetCache(me)
  }
  async function refreshMe() {
    const fresh = (await api.me()).data
    setCurrentMe(fresh)
    queryClient.setQueryData(['me'], fresh)
    return fresh
  }
  function establish(fresh: Me) { resetCache(fresh) }
  function clear() { queryClient.clear(); setCurrentMe(null); localStorage.removeItem(organizationKey); localStorage.removeItem(workspaceKey); setOrganizationId(''); setWorkspaceId('') }
  const loading = currentMe === undefined && query.isPending
  const error = currentMe === undefined ? query.error : null
  const value = useMemo<Session>(() => ({ me, loading, error, refetch: () => { void query.refetch() }, organization, workspace, selectOrganization, selectWorkspace, refreshMe, establish, clear, can: (permission) => Boolean(organization?.permissions.includes(permission)) }), [me, loading, error, organization, workspace])
  return <SessionContext.Provider value={value}>{children}</SessionContext.Provider>
}

export function useSession() { const context = useContext(SessionContext); if (!context) throw new Error('SessionProvider ausente'); return context }
export function isUnauthenticated(error: unknown) { return error instanceof ApiError && error.status === 401 }
