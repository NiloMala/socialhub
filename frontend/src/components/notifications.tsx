import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Bell, CheckCheck } from 'lucide-react'
import { operations } from '../lib/operations'
import { useSession } from '../lib/session'
import { t } from '../i18n/pt-BR'
import { DataState, Pager } from './data'
import { Button } from './ui'

export function NotificationsBell() {
  const session = useSession()
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const scope = { organizationId: session.organization?.id ?? '' }
  const [open, setOpen] = useState(false)
  const [page, setPage] = useState(1)
  const count = useQuery({ queryKey: ['notification-count', scope.organizationId], queryFn: () => operations.notificationCount(scope), enabled: Boolean(scope.organizationId), refetchInterval: 60_000 })
  const list = useQuery({ queryKey: ['notifications', scope.organizationId, page], queryFn: () => operations.notifications(scope, page), enabled: Boolean(scope.organizationId && open) })
  const read = useMutation({ mutationFn: (id: string) => operations.markNotificationRead(scope, id), onSuccess: async () => { await Promise.all([queryClient.invalidateQueries({ queryKey: ['notification-count', scope.organizationId] }), queryClient.invalidateQueries({ queryKey: ['notifications', scope.organizationId] })]) } })
  const readAll = useMutation({ mutationFn: () => operations.markAllNotificationsRead(scope), onSuccess: async () => { await Promise.all([queryClient.invalidateQueries({ queryKey: ['notification-count', scope.organizationId] }), queryClient.invalidateQueries({ queryKey: ['notifications', scope.organizationId] })]) } })
  function openNotification(item: { id: string; link: string | null; workspace_id: string | null; read: boolean }) { if (!item.read) read.mutate(item.id); if (item.workspace_id && session.organization?.workspaces.some((workspace) => workspace.id === item.workspace_id)) session.selectWorkspace(item.workspace_id); setOpen(false); if (item.link?.startsWith('/') && !item.link.startsWith('//')) navigate(item.link) }
  return <div className="notification-wrap"><button className="icon-button notification-button" aria-label={t.notifications.open} aria-expanded={open} onClick={() => setOpen(!open)}><Bell size={19} />{count.data && count.data.data.unread > 0 && <span className="notification-badge">{count.data.data.unread > 99 ? '99+' : count.data.data.unread}</span>}</button>{open && <div className="notification-popover"><div className="notification-head"><strong>{t.notifications.title}</strong><Button variant="ghost" busy={readAll.isPending} onClick={() => readAll.mutate()}><CheckCheck size={14} />{t.notifications.markAll}</Button></div><DataState loading={list.isPending} error={list.error} empty={!list.data?.data.length} emptyTitle={t.notifications.empty} onRetry={() => list.refetch()}><div className="notification-list">{list.data?.data.map((item) => <button key={item.id} className={`notification-item ${item.read ? '' : 'unread'}`} onClick={() => openNotification(item)}><strong>{item.title}</strong>{item.body && <span>{item.body}</span>}<small>{new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short', timeZone: session.me?.user.timezone }).format(new Date(item.created_at))}</small></button>)}</div><Pager page={page} lastPage={list.data?.meta.last_page ?? 1} onChange={setPage} /></DataState></div>}</div>
}
