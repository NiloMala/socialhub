import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Laptop, LogOut, ShieldCheck, Trash2 } from 'lucide-react'
import { modules } from '../lib/modules'
import { useSession } from '../lib/session'
import { t } from '../i18n/pt-BR'
import { DataState, Dialog, MutationNotice } from './data'
import { Alert, Button, Card } from './ui'

export function ActiveSessions() {
  const session = useSession()
  const queryClient = useQueryClient()
  const [success, setSuccess] = useState('')
  const query = useQuery({ queryKey: ['sessions'], queryFn: modules.sessions })
  const end = useMutation({ mutationFn: modules.deleteSession, onSuccess: async () => { setSuccess(t.sessions.ended); await queryClient.invalidateQueries({ queryKey: ['sessions'] }) } })
  const endOthers = useMutation({ mutationFn: modules.deleteOtherSessions, onSuccess: async () => { setSuccess(t.sessions.othersEnded); await queryClient.invalidateQueries({ queryKey: ['sessions'] }) } })
  const others = query.data?.data.filter((item) => !item.current) ?? []
  function date(value: string) { try { return new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short', timeZone: session.me?.user.timezone }).format(new Date(value)) } catch { return t.common.unavailable } }
  return <Card className="settings-card"><div className="section-heading"><h2>{t.sessions.title}</h2><p>{t.sessions.subtitle}</p></div>{success && <Alert tone="success">{success}</Alert>}<MutationNotice error={end.error || endOthers.error} /><DataState loading={query.isPending} error={query.error} empty={!query.data?.data.length} emptyTitle={t.sessions.empty} onRetry={() => query.refetch()}><div className="session-list">{query.data?.data.map((item) => <div className="session-row" key={item.id}><div className="resource-icon blue-icon"><Laptop size={19} /></div><div className="resource-main"><strong>{item.user_agent || t.common.unavailable} {item.current && <span className="inline-you">{t.sessions.current}</span>}</strong><span>{t.sessions.ip}: {item.ip_address || t.common.unavailable} · {t.sessions.lastActive}: {date(item.last_active_at)}</span></div>{!item.current && <button className="icon-button danger-icon" aria-label={t.sessions.end} disabled={end.isPending} onClick={() => end.mutate(item.id)}><Trash2 size={17} /></button>}</div>)}</div>{others.length > 0 && <Button variant="secondary" busy={endOthers.isPending} onClick={() => endOthers.mutate()}>{t.sessions.endOthers}</Button>}</DataState></Card>
}

export function LeaveOrganization() {
  const session = useSession()
  const navigate = useNavigate()
  const [open, setOpen] = useState(false)
  const leave = useMutation({ mutationFn: () => modules.leaveOrganization({ organizationId: session.organization!.id }), onSuccess: async () => { const fresh = await session.refreshMe(); setOpen(false); navigate(fresh?.organizations.length ? '/painel' : '/organizacoes/nova', { replace: true }) } })
  if (!session.organization) return null
  return <><Card className="settings-card leave-card"><div className="section-heading"><h2>{t.team.leave}</h2><p>{t.team.leaveText}</p></div><Button variant="danger" onClick={() => { leave.reset(); setOpen(true) }}><LogOut size={16} />{t.team.leave}</Button></Card><Dialog open={open} title={t.team.leave} onClose={() => setOpen(false)}><p className="dialog-copy">{t.team.leaveText}</p><MutationNotice error={leave.error} /><div className="dialog-actions in-form"><Button variant="secondary" onClick={() => setOpen(false)}>{t.common.cancel}</Button><Button variant="danger" busy={leave.isPending} onClick={() => leave.mutate()}><ShieldCheck size={15} />{t.team.leave}</Button></div></Dialog></>
}
