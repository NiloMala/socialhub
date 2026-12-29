import { useState, type FormEvent, type ReactNode } from 'react'
import { Link } from 'react-router-dom'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Building2, ClipboardList, Layers3, Search } from 'lucide-react'
import { fieldError } from '../lib/form'
import { operations } from '../lib/operations'
import { useSession } from '../lib/session'
import type { AdminOrganization, Plan, PlanLimits } from '../lib/types'
import { t } from '../i18n/pt-BR'
import { DataState, Dialog, MutationNotice, Pager } from '../components/data'
import { Alert, Button, Card, Field } from '../components/ui'

function AdminGuard({ children }: { children: ReactNode }) { const session = useSession(); return session.me?.user.is_platform_admin ? <>{children}</> : <div className="state-card"><h1>{t.errors.notFound}</h1></div> }
function AdminTabs() { return <nav className="dev-tabs"><Link to="/admin">{t.admin.overview}</Link><Link to="/admin/organizacoes">{t.admin.organizations}</Link><Link to="/admin/planos">{t.admin.plans}</Link><Link to="/admin/auditoria">{t.admin.audit}</Link></nav> }
function number(value: number | null | undefined) { return value === null || value === undefined ? t.common.unavailable : new Intl.NumberFormat('pt-BR', { maximumFractionDigits: 2 }).format(value) }
function date(value: string, timezone = 'America/Sao_Paulo') { return new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short', timeZone: timezone }).format(new Date(value)) }

export function AdminOverviewPage() {
  const session = useSession()
  const query = useQuery({ queryKey: ['admin-overview'], queryFn: operations.adminOverview, enabled: Boolean(session.me?.user.is_platform_admin) })
  const data = query.data?.data
  const values = data ? [
    [t.admin.organizations, data.organizations], [t.admin.users, data.users], [t.admin.connected, data.social_accounts_connected], [t.admin.published, data.publications_published_month], [t.admin.failed, data.publications_failed_month], [t.admin.successRate, data.success_rate === null ? null : `${number(data.success_rate * 100)}%`], [t.admin.aiCost, data.ai_cost_usd_month], [t.admin.storage, data.storage_bytes], [t.admin.queuePending, data.queue_pending], [t.admin.queueFailed, data.queue_failed], [t.admin.webhooksFailed, data.webhooks_failed_month],
  ] as const : []
  return <AdminGuard><div className="page-header"><div><h1>{t.admin.title}</h1><p>{t.admin.subtitle}</p></div></div><AdminTabs /><DataState loading={query.isPending} error={query.error} empty={!data} emptyTitle={t.common.unavailable} onRetry={() => query.refetch()}><div className="admin-stat-grid"><Card className="admin-mrr"><span>{t.admin.mrr}</span><strong>{data?.mrr_cents === null || data?.mrr_cents === undefined ? t.common.unavailable : new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(data.mrr_cents / 100)}</strong></Card>{values.map(([label, value]) => <Card className="stat-card" key={label}><span>{label}</span><strong>{typeof value === 'string' ? value : number(value)}</strong></Card>)}</div><Card className="settings-card admin-subscriptions"><h2>{t.admin.subscriptions}</h2>{Object.entries(data?.subscriptions ?? {}).map(([status, count]) => <div key={status}><span>{status}</span><strong>{number(count)}</strong></div>)}</Card></DataState></AdminGuard>
}

export function AdminOrganizationsPage() {
  const session = useSession()
  const queryClient = useQueryClient()
  const [searchInput, setSearchInput] = useState('')
  const [search, setSearch] = useState('')
  const [page, setPage] = useState(1)
  const [selected, setSelected] = useState<AdminOrganization | null>(null)
  const [planId, setPlanId] = useState('')
  const [status, setStatus] = useState('active')
  const [trialEnd, setTrialEnd] = useState('')
  const [periodEnd, setPeriodEnd] = useState('')
  const [graceEnd, setGraceEnd] = useState('')
  const [notice, setNotice] = useState('')
  const organizations = useQuery({ queryKey: ['admin-organizations', search, page], queryFn: () => operations.adminOrganizations(search, page), enabled: Boolean(session.me?.user.is_platform_admin) })
  const plans = useQuery({ queryKey: ['admin-plans'], queryFn: operations.adminPlans, enabled: Boolean(session.me?.user.is_platform_admin) })
  const update = useMutation({ mutationFn: () => operations.adminSetSubscription(selected!.id, { plan_id: planId, status, trial_ends_at: trialEnd || null, current_period_end: periodEnd || null, grace_ends_at: graceEnd || null }), onSuccess: async () => { setNotice(t.admin.saved); setSelected(null); await queryClient.invalidateQueries({ queryKey: ['admin-organizations'] }) } })
  function open(item: AdminOrganization) { update.reset(); setSelected(item); setPlanId(item.plan?.id ?? plans.data?.data[0]?.id ?? ''); setStatus(item.subscription?.status ?? 'active'); setTrialEnd(item.subscription?.trial_ends_at?.slice(0, 16) ?? ''); setPeriodEnd(item.subscription?.current_period_end?.slice(0, 16) ?? ''); setGraceEnd(item.subscription?.grace_ends_at?.slice(0, 16) ?? '') }
  function submit(event: FormEvent) { event.preventDefault(); update.mutate() }
  return <AdminGuard><div className="page-header"><div><h1>{t.admin.organizations}</h1><p>{t.admin.subtitle}</p></div></div><AdminTabs />{notice && <div className="page-flash"><Alert tone="success">{notice}</Alert></div>}<form className="list-toolbar" onSubmit={(e) => { e.preventDefault(); setSearch(searchInput); setPage(1) }}><div className="search-box"><Search size={16} /><input value={searchInput} onChange={(e) => setSearchInput(e.target.value)} aria-label={t.common.search} placeholder={t.common.search} /></div><Button type="submit" variant="secondary">{t.common.search}</Button></form><DataState loading={organizations.isPending} error={organizations.error} empty={!organizations.data?.data.length} emptyTitle={t.admin.noOrganizations} onRetry={() => organizations.refetch()}><div className="resource-list">{organizations.data?.data.map((item) => <Card className="resource-row" key={item.id}><div className="resource-icon"><Building2 size={20} /></div><div className="resource-main"><strong>{item.name}</strong><span>{item.plan?.name ?? t.common.unavailable} · {date(item.created_at)}</span></div><div className="admin-org-stats"><span>{t.admin.members}: {item.members}</span><span>{t.admin.connected}: {item.social_accounts}</span></div><Button variant="secondary" onClick={() => open(item)}>{t.admin.editSubscription}</Button></Card>)}</div><Pager page={page} lastPage={organizations.data?.meta.last_page ?? 1} onChange={setPage} /></DataState><Dialog open={Boolean(selected)} title={t.admin.editSubscription} onClose={() => setSelected(null)}><form className="form-stack" onSubmit={submit}><MutationNotice error={update.error} /><div className="field"><label htmlFor="admin-plan">{t.admin.plan}</label><select id="admin-plan" value={planId} onChange={(e) => setPlanId(e.target.value)} required>{plans.data?.data.map((plan) => <option key={plan.id} value={plan.id}>{plan.name}</option>)}</select>{fieldError(update.error, 'plan_id') && <p className="field-error">{fieldError(update.error, 'plan_id')}</p>}</div><div className="field"><label htmlFor="admin-status">{t.billing.status}</label><select id="admin-status" value={status} onChange={(e) => setStatus(e.target.value)}><option value="trialing">{t.billing.trialing}</option><option value="active">{t.billing.active}</option><option value="past_due">{t.billing.past_due}</option><option value="canceled">{t.billing.canceled}</option></select></div>{status === 'trialing' && <Field label={t.admin.trialEnds} name="trial_ends_at" type="datetime-local" value={trialEnd} onChange={(e) => setTrialEnd(e.target.value)} required error={fieldError(update.error, 'trial_ends_at')} />}<Field label={t.admin.periodEnds} name="current_period_end" type="datetime-local" value={periodEnd} onChange={(e) => setPeriodEnd(e.target.value)} /><Field label={t.admin.graceEnds} name="grace_ends_at" type="datetime-local" value={graceEnd} onChange={(e) => setGraceEnd(e.target.value)} /><div className="dialog-actions in-form"><Button type="button" variant="secondary" onClick={() => setSelected(null)}>{t.common.cancel}</Button><Button type="submit" busy={update.isPending}>{t.common.save}</Button></div></form></Dialog></AdminGuard>
}

export function AdminPlansPage() {
  const session = useSession()
  const queryClient = useQueryClient()
  const [selected, setSelected] = useState<Plan | null>(null)
  const [name, setName] = useState('')
  const [description, setDescription] = useState('')
  const [price, setPrice] = useState('')
  const [currency, setCurrency] = useState('BRL')
  const [publicPlan, setPublicPlan] = useState(false)
  const [limits, setLimits] = useState<PlanLimits | null>(null)
  const [notice, setNotice] = useState('')
  const plans = useQuery({ queryKey: ['admin-plans'], queryFn: operations.adminPlans, enabled: Boolean(session.me?.user.is_platform_admin) })
  const update = useMutation({ mutationFn: () => operations.adminUpdatePlan(selected!.id, { name, description: description || null, price_cents: price === '' ? null : Number(price), currency, public: publicPlan, limits: limits! }), onSuccess: async () => { setSelected(null); setNotice(t.admin.saved); await queryClient.invalidateQueries({ queryKey: ['admin-plans'] }) } })
  function open(plan: Plan) { update.reset(); setSelected(plan); setName(plan.name); setDescription(plan.description ?? ''); setPrice(plan.price_cents === null ? '' : String(plan.price_cents)); setCurrency(plan.currency); setPublicPlan(plan.public); setLimits({ ...plan.limits }) }
  return <AdminGuard><div className="page-header"><div><h1>{t.admin.plans}</h1><p>{t.admin.subtitle}</p></div></div><AdminTabs />{notice && <div className="page-flash"><Alert tone="success">{notice}</Alert></div>}<DataState loading={plans.isPending} error={plans.error} empty={!plans.data?.data.length} emptyTitle={t.billing.plansSoon} onRetry={() => plans.refetch()}><div className="resource-list">{plans.data?.data.map((plan) => <Card className="resource-row" key={plan.id}><div className="resource-icon"><Layers3 size={20} /></div><div className="resource-main"><strong>{plan.name}</strong><span>{plan.slug} · {plan.public ? t.admin.public : t.developers.inactive}</span></div><Button variant="secondary" onClick={() => open(plan)}>{t.common.edit}</Button></Card>)}</div></DataState><Dialog open={Boolean(selected)} title={t.admin.editPlan} onClose={() => setSelected(null)}><form className="form-stack" onSubmit={(e) => { e.preventDefault(); update.mutate() }}><MutationNotice error={update.error} /><Field label={t.common.name} name="name" value={name} onChange={(e) => setName(e.target.value)} error={fieldError(update.error, 'name')} required /><Field label={t.admin.description} name="description" value={description} onChange={(e) => setDescription(e.target.value)} error={fieldError(update.error, 'description')} /><div className="form-grid"><Field label={t.admin.priceCents} name="price_cents" type="number" min={0} value={price} onChange={(e) => setPrice(e.target.value)} error={fieldError(update.error, 'price_cents')} /><Field label={t.admin.currency} name="currency" value={currency} onChange={(e) => setCurrency(e.target.value)} error={fieldError(update.error, 'currency')} /></div><label className="check-label"><input type="checkbox" checked={publicPlan} onChange={(e) => setPublicPlan(e.target.checked)} />{t.admin.public}</label><div className="admin-limit-grid">{limits && (Object.keys(limits) as (keyof PlanLimits)[]).map((key) => <Field key={key} label={t.billing[key]} name={`limits.${key}`} type="number" min={0} value={limits[key] ?? ''} onChange={(e) => setLimits((current) => current ? { ...current, [key]: e.target.value === '' ? null : Number(e.target.value) } : current)} error={fieldError(update.error, `limits.${key}`)} />)}</div><div className="dialog-actions in-form"><Button type="button" variant="secondary" onClick={() => setSelected(null)}>{t.common.cancel}</Button><Button type="submit" busy={update.isPending}>{t.common.save}</Button></div></form></Dialog></AdminGuard>
}

export function AdminAuditPage() {
  const session = useSession()
  const [organizationId, setOrganizationId] = useState('')
  const [page, setPage] = useState(1)
  const query = useQuery({ queryKey: ['admin-audit', organizationId, page], queryFn: () => operations.auditLogs(organizationId, page), enabled: Boolean(session.me?.user.is_platform_admin) })
  return <AdminGuard><div className="page-header"><div><h1>{t.admin.audit}</h1><p>{t.admin.subtitle}</p></div></div><AdminTabs /><Field label={t.admin.organization} name="organization_id" value={organizationId} onChange={(e) => { setOrganizationId(e.target.value); setPage(1) }} /><DataState loading={query.isPending} error={query.error} empty={!query.data?.data.length} emptyTitle={t.admin.noLogs} onRetry={() => query.refetch()}><div className="resource-list">{query.data?.data.map((item) => <Card className="resource-row audit-row" key={item.id}><div className="resource-icon"><ClipboardList size={19} /></div><div className="resource-main"><strong>{item.action}</strong><span>{item.subject_type || t.common.unavailable} · {item.subject_id || t.common.unavailable}</span></div><span>{date(item.created_at)}</span></Card>)}</div><Pager page={page} lastPage={query.data?.meta.last_page ?? 1} onChange={setPage} /></DataState></AdminGuard>
}
