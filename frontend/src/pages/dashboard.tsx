import { useState, type FormEvent } from 'react'
import { Link } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { AlertTriangle, ArrowRight, CalendarDays, ChartNoAxesCombined, CircleCheck, Clock3, FileText, Globe2, HardDrive } from 'lucide-react'
import { allBrands, type Scope } from '../lib/modules'
import { operations } from '../lib/operations'
import { useSession } from '../lib/session'
import { t } from '../i18n/pt-BR'
import { DataState } from '../components/data'
import { OnboardingCard } from '../components/onboarding'
import { Card } from '../components/ui'

const metrics = ['reach', 'impressions', 'engagement', 'followers_growth', 'clicks', 'conversions', 'revenue'] as const
function dayOffset(days: number) { const date = new Date(); date.setDate(date.getDate() + days); return date.toISOString().slice(0, 10) }
function formatNumber(value: number | null) { return value === null ? t.common.unavailable : new Intl.NumberFormat('pt-BR', { maximumFractionDigits: 1 }).format(value) }
function formatDate(value: string, timezone: string) { return new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short', timeZone: timezone }).format(new Date(value)) }

export function DashboardPage() {
  const session = useSession()
  const scope: Scope = { organizationId: session.organization?.id ?? '', workspaceId: session.workspace?.id }
  const [fromInput, setFromInput] = useState(dayOffset(-29))
  const [toInput, setToInput] = useState(dayOffset(0))
  const [from, setFrom] = useState(fromInput)
  const [to, setTo] = useState(toInput)
  const [brand, setBrand] = useState('')
  const [provider, setProvider] = useState('')
  const dashboard = useQuery({ queryKey: ['dashboard', scope.organizationId, scope.workspaceId, from, to, brand, provider], queryFn: () => operations.dashboard(scope, { from, to, brand_id: brand, provider }), enabled: Boolean(scope.workspaceId && session.can('posts.view')) })
  const brands = useQuery({ queryKey: ['all-brands', scope.organizationId, scope.workspaceId], queryFn: () => allBrands(scope), enabled: Boolean(scope.workspaceId && session.can('brands.view')) })
  const data = dashboard.data?.data
  const name = session.me?.user.name.split(' ')[0] ?? ''
  const timezone = session.me?.user.timezone ?? 'America/Sao_Paulo'
  const cards = data ? [
    { label: t.dashboardReal.connected, value: data.accounts.connected, icon: Globe2 },
    { label: t.dashboardReal.published, value: data.posts.published, icon: CircleCheck },
    { label: t.dashboardReal.scheduled, value: data.posts.scheduled, icon: CalendarDays },
    { label: t.dashboardReal.pending, value: data.posts.pending_approval, icon: Clock3 },
    { label: t.dashboardReal.failed, value: data.posts.failed, icon: AlertTriangle },
    { label: t.dashboardReal.drafts, value: data.posts.drafts, icon: FileText },
  ] : []
  const topProvider = Math.max(1, ...(data?.by_provider.map((item) => item.published + item.failed) ?? []))
  function dateSubmit(event: FormEvent) { event.preventDefault(); setFrom(fromInput); setTo(toInput) }
  if (!session.can('posts.view')) return <div className="state-card"><h1>{t.common.noPermission}</h1></div>
  if (!scope.workspaceId) return <div className="state-card"><h1>{t.workspaces.noAccess}</h1></div>
  return <><div className="page-header"><div><h1>{t.dashboard.greeting}, {name}</h1><p>{t.dashboardReal.subtitle}</p></div></div><OnboardingCard /><form className="dashboard-filters" onSubmit={dateSubmit}><div className="field"><label htmlFor="dashboard-from">{t.dashboardReal.from}</label><input id="dashboard-from" type="date" value={fromInput} onChange={(e) => setFromInput(e.target.value)} /></div><div className="field"><label htmlFor="dashboard-to">{t.dashboardReal.to}</label><input id="dashboard-to" type="date" value={toInput} onChange={(e) => setToInput(e.target.value)} /></div><div className="field"><label htmlFor="dashboard-brand">{t.accounts.brand}</label><select id="dashboard-brand" value={brand} onChange={(e) => setBrand(e.target.value)}><option value="">{t.posts.allBrands}</option>{brands.data?.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}</select></div><div className="field"><label htmlFor="dashboard-provider">{t.dashboardReal.allNetworks}</label><select id="dashboard-provider" value={provider} onChange={(e) => setProvider(e.target.value)}><option value="">{t.dashboardReal.allNetworks}</option>{data?.by_provider.map((item) => <option key={item.provider} value={item.provider}>{item.provider}</option>)}</select></div><button className="button button-secondary" type="submit">{t.common.search}</button></form><DataState loading={dashboard.isPending} error={dashboard.error} empty={!data} emptyTitle={t.common.unavailable} onRetry={() => dashboard.refetch()}>{data && <><div className="dashboard-stat-grid">{cards.map((card) => <Card className="stat-card" key={card.label}><card.icon size={19} /><span>{card.label}</span><strong>{formatNumber(card.value)}</strong></Card>)}</div>{data!.accounts.expired > 0 && <div className="dashboard-alert"><AlertTriangle size={17} />{data!.accounts.expired} {t.dashboardReal.expired}</div>}<div className="dashboard-content-grid"><Card className="dashboard-section"><h2>{t.dashboardReal.byProvider}</h2>{data!.by_provider.length ? data!.by_provider.map((item) => <div className="provider-bar-row" key={item.provider}><span>{item.provider}</span><div className="provider-bar"><div style={{ width: `${(item.published + item.failed) / topProvider * 100}%` }} /></div><strong>{item.published}</strong></div>) : <p className="muted-copy">{t.common.unavailable}</p>}</Card><Card className="dashboard-section"><h2>{t.dashboardReal.upcoming}</h2>{data!.upcoming.length ? data!.upcoming.map((post) => <Link to={`/publicacoes/${post.id}`} className="dashboard-link-row" key={post.id}><div><strong>{post.title || post.text}</strong><span>{formatDate(post.scheduled_at, timezone)}</span></div><ArrowRight size={15} /></Link>) : <p className="muted-copy">{t.dashboardReal.noUpcoming}</p>}</Card><Card className="dashboard-section"><h2>{t.dashboardReal.activity}</h2>{data!.activity.length ? data!.activity.map((item, index) => <Link to={`/publicacoes/${item.post_id}`} className="dashboard-link-row" key={`${item.post_id}-${index}`}><div><strong>{item.message || item.type}</strong><span>{formatDate(item.created_at, timezone)}</span></div><ArrowRight size={15} /></Link>) : <p className="muted-copy">{t.dashboardReal.noActivity}</p>}</Card><Card className="dashboard-section"><h2>{t.dashboardReal.alerts}</h2>{data!.alerts.length ? data!.alerts.map((item) => <Link to={`/contas/${item.account_id}`} className="dashboard-link-row" key={item.account_id}><div><strong>{item.message}</strong></div><ArrowRight size={15} /></Link>) : <p className="muted-copy">{t.dashboardReal.noAlerts}</p>}</Card></div><Card className="dashboard-section metrics-section"><h2>{t.dashboardReal.metrics}</h2><div className="metric-grid">{metrics.map((key) => <div key={key}><ChartNoAxesCombined size={17} /><span>{t.dashboardReal[key]}</span><strong>{formatNumber(data!.metrics[key])}</strong></div>)}{data!.storage_used_bytes !== null && <div><HardDrive size={17} /><span>{t.media.storage}</span><strong>{new Intl.NumberFormat('pt-BR').format(data!.storage_used_bytes)} B</strong></div>}</div></Card></>}</DataState></>
}
