import { request } from './api'
import type { ApiData } from './types'
import type { Scope } from './modules'

export type TaskMessage = { id: string; agent_name: string | null; body: string; created_at: string }
export type AgentTask = { id: string; title: string; instructions: string | null; assignee: string | null; created_by_agent: string | null; status: 'open' | 'done' | 'cancelled'; due_at: string | null; created_at: string; messages: TaskMessage[] }
export type ConnectedAgent = { name: string; last_used_at: string | null }
export type TaskInput = { title: string; instructions: string | null; assignee: string | null; due_at: string | null }

const scoped = (scope: Scope) => ({ organizationId: scope.organizationId, workspaceId: scope.workspaceId })

export const board = {
  tasks: (scope: Scope) => request<ApiData<AgentTask[]>>('/agent-tasks', scoped(scope)),
  agents: (scope: Scope) => request<ApiData<ConnectedAgent[]>>('/agent-tasks/agents', scoped(scope)),
  create: (scope: Scope, body: TaskInput) => request<ApiData<AgentTask>>('/agent-tasks', { ...scoped(scope), method: 'POST', body }),
  reply: (scope: Scope, id: string, message: string) => request<ApiData<AgentTask>>(`/agent-tasks/${id}/messages`, { ...scoped(scope), method: 'POST', body: { message } }),
  complete: (scope: Scope, id: string) => request<ApiData<AgentTask>>(`/agent-tasks/${id}/complete`, { ...scoped(scope), method: 'POST' }),
  cancel: (scope: Scope, id: string) => request<ApiData<AgentTask>>(`/agent-tasks/${id}/cancel`, { ...scoped(scope), method: 'POST' }),
}
