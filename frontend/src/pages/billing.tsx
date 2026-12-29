import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { CreditCard, Layers3 } from 'lucide-react'
import { operations } from '../lib/operations'
import { useSession } from '../lib/session'
import type { PlanLimits } from '../lib/types'
import { t } from '../i18n/pt-BR'
import { DataState } from '../components/data'
import { Alert, Card } from '../components/ui'

const limitKeys: (keyof PlanLimits)[] = ['workspaces','brands','social_accounts','members','posts_per_month','storage_mb','ai_generations','api_keys']
function money(cents: number | null, currency: string) { if (cents === null) return t.billing.onRequest; try { return new Intl.NumberFormat('pt-BR', { style: 'currency', currency }).format(cents / 100) } catch { return `${cents / 100} ${currency}` } }

export function PlansPage() {
  const plans = useQuery({ queryKey: ['public-plans'], queryFn: operations.plans })
  return <div className="public-plans"><div className="plans-head"><Link to="/login" className="auth-brand"><span className="brand-mark">S</span><span>SocialHub <strong>AI</strong></span></Link><h1>{t.billing.publicPlans}</h1></div><DataState loading={plans.isPending} error={plans.error} empty={!plans.data?.data.length} emptyTitle={t.billing.plansSoon} onRetry={() => plans.refetch()}><div className="plan-grid">{plans.data?.data.map((plan) => <Card className="plan-card" key={plan.id}><div className="plan-icon"><Layers3 size={21} /></div><h2>{plan.name}</h2>{plan.description && <p>{plan.description}</p>}<strong>{money(plan.price_cents, plan.currency)}</strong><div className="plan-limits">{limitKeys.filter((key) => plan.limits[key] !== null && plan.limits[key] !== undefined).map((key) => <span key={key}>{t.billing[key]}: {plan.limits[key]}</span>)}</div></Card>)}</div></DataState></div>
}

export function BillingPage() {
  const session = useSession()
  const scope = { organizationId: session.organization?.id ?? '' }
  const billing = useQuery({ queryKey: ['billing', scope.organizationId], queryFn: () => operations.billing(scope), enabled: Boolean(scope.organizationId && session.can('organization.view')) })
  if (!session.can('organization.view')) return <div className="state-card"><h1>{t.common.noPermission}</h1></div>
  return <><div className="page-header"><div><h1>{t.billing.title}</h1><p>{t.billing.subtitle}</p></div></div><DataState loading={billing.isPending} error={billing.error} empty={!billing.data} emptyTitle={t.common.unavailable} onRetry={() => billing.refetch()}>{billing.data?.data.subscription?.blocked && <div className="page-flash"><Alert>{t.billing.blocked}</Alert></div>}<div className="billing-grid"><Card className="settings-card"><div className="billing-icon"><CreditCard size={22} /></div><span>{t.billing.currentPlan}</span><h2>{billing.data?.data.plan.name}</h2><div className="billing-status"><span>{t.billing.status}</span><strong>{billing.data?.data.subscription ? t.billing[billing.data.data.subscription.status] : t.billing.noSubscription}</strong></div><Link className="button button-secondary" to="/planos">{t.billing.plans}</Link></Card><Card className="settings-card"><div className="section-heading"><h2>{t.billing.usage}</h2></div><div className="billing-usage">{Object.entries(billing.data?.data.usage ?? {}).map(([key, value]) => <div key={key}><strong>{t.billing[key as keyof typeof t.billing] ?? key}</strong><span>{t.billing.used}: {value.used ?? t.common.unavailable}{value.limit !== null && value.limit !== undefined ? ` · ${t.billing.limit}: ${value.limit}` : ''}</span>{value.limit && value.used !== undefined && <div className="usage-track"><div style={{ width: `${Math.min(100, value.used / value.limit * 100)}%` }} /></div>}</div>)}</div></Card></div></DataState></>
}

