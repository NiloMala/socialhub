import { useEffect, useRef, useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, useLocation } from 'react-router-dom'
import { CreditCard } from 'lucide-react'
import { CyclePicker, formatMoney, PlanCard, type BillingCycle } from '../components/plan-card'
import { DataState, Dialog, MutationNotice } from '../components/data'
import { Alert, Button, Card, Field } from '../components/ui'
import { t } from '../i18n/pt-BR'
import { operations } from '../lib/operations'
import { useSession } from '../lib/session'

function date(value: string | null | undefined, timezone: string) {
  if (!value) return t.common.unavailable
  try { return new Intl.DateTimeFormat('pt-BR', { dateStyle: 'medium', timeZone: timezone }).format(new Date(value)) }
  catch { return t.common.unavailable }
}
function trialDays(value: string | null) { return value ? Math.max(0, Math.ceil((new Date(value).getTime() - Date.now()) / 86_400_000)) : null }

export function PlansPage() {
  const session = useSession()
  const [cycle, setCycle] = useState<BillingCycle>('annual')
  const plans = useQuery({ queryKey: ['public-plans'], queryFn: operations.plans })
  return <div className="public-plans"><div className="plans-head"><Link to="/" className="auth-brand"><span className="brand-mark" aria-hidden="true" /><span>SocialHub <strong>AI</strong></span></Link><h1>{t.billing.publicPlans}</h1></div><DataState loading={plans.isPending} error={plans.error} empty={!plans.data?.data.length} emptyTitle={t.billing.plansSoon} onRetry={() => plans.refetch()}><p className="plan-intro">{t.plansNew.pricePerBrand}</p><CyclePicker cycle={cycle} onChange={setCycle} />{cycle === 'annual' && <p className="plan-discount-note">{t.plansNew.annualDiscount}</p>}<div className="landing-plan-grid">{plans.data?.data.map((plan) => <PlanCard key={plan.id} plan={plan} cycle={cycle} actionTo={session.me ? '/configuracoes/assinatura' : '/cadastro'} />)}</div></DataState></div>
}

export function BillingPage() {
  const session = useSession()
  const location = useLocation()
  const queryClient = useQueryClient()
  const organizationId = session.organization?.id ?? ''
  const scope = { organizationId }
  const timezone = session.me?.user.timezone ?? 'America/Sao_Paulo'
  const canManage = session.can('billing.manage')
  const returned = new URLSearchParams(location.search).get('pagamento') === 'retorno'
  const [planId, setPlanId] = useState('')
  const [cycle, setCycle] = useState<BillingCycle>('annual')
  const [brands, setBrands] = useState(1)
  const [payerEmail, setPayerEmail] = useState(session.me?.user.email ?? '')
  const [cancelOpen, setCancelOpen] = useState(false)
  const [notice, setNotice] = useState('')
  const syncedRef = useRef('')
  const billing = useQuery({ queryKey: ['billing', organizationId], queryFn: () => operations.billing(scope), enabled: Boolean(organizationId && session.can('organization.view')) })
  const data = billing.data?.data
  const plans = useQuery({ queryKey: ['public-plans'], queryFn: operations.plans, enabled: Boolean(data?.billing_enabled && canManage) })
  const salePlans = plans.data?.data.filter((plan) => plan.per_brand) ?? []
  const minBrands = Math.max(1, data?.usage.brands?.used ?? 0)
  const validPlanId = salePlans.some((plan) => plan.id === planId) ? planId : data?.plan?.per_brand && salePlans.some((plan) => plan.id === data.plan?.id) ? data.plan.id : salePlans[0]?.id ?? ''
  const selectedBrands = Math.max(minBrands, brands)
  const quote = useQuery({ queryKey: ['billing-quote', organizationId, validPlanId, cycle, selectedBrands], queryFn: () => operations.billingQuote(scope, { plan_id: validPlanId, cycle, brands: selectedBrands }), enabled: Boolean(data?.billing_enabled && canManage && validPlanId) })
  const sync = useMutation({ mutationFn: () => operations.billingSync(scope), onSuccess: (response) => queryClient.setQueryData(['billing', organizationId], response) })
  const checkout = useMutation({ mutationFn: () => operations.billingCheckout(scope, { plan_id: validPlanId, cycle, brands: selectedBrands, ...(cycle === 'monthly' ? { payer_email: payerEmail.trim() } : {}) }), onSuccess: ({ data: response }) => { window.location.assign(response.checkout_url) } })
  const cancel = useMutation({ mutationFn: () => operations.billingCancel(scope), onSuccess: (response) => { queryClient.setQueryData(['billing', organizationId], response); setCancelOpen(false); setNotice(t.billing.canceled) } })
  useEffect(() => { setPlanId(''); setCycle('annual'); setBrands(1); setPayerEmail(session.me?.user.email ?? ''); syncedRef.current = '' }, [organizationId, session.me?.user.email])
  useEffect(() => { if (brands < minBrands) setBrands(minBrands) }, [brands, minBrands])
  useEffect(() => { if (returned && data?.billing_enabled && canManage && organizationId && syncedRef.current !== organizationId) { syncedRef.current = organizationId; sync.mutate() } }, [returned, data?.billing_enabled, canManage, organizationId])
  function submit(event: FormEvent) { event.preventDefault(); if (validPlanId && quote.data) checkout.mutate() }
  if (!session.can('organization.view')) return <div className="state-card"><h1>{t.common.noPermission}</h1></div>
  const subscription = data?.subscription
  const pendingConfirmation = Boolean(returned && data?.billing_enabled && subscription?.status !== 'active')
  const statusMessage = subscription?.status === 'trialing' && subscription.blocked ? t.payment.trialEnded
    : subscription?.status === 'past_due' ? `${t.payment.pastDue} ${date(subscription.grace_ends_at, timezone)}.`
      : subscription?.status === 'canceled' ? `${t.payment.canceledUntil} ${date(subscription.current_period_end, timezone)}.`
        : subscription?.blocked ? t.billing.blocked : ''
  return <><div className="page-header"><div><h1>{t.billing.title}</h1><p>{t.billing.subtitle}</p></div></div><DataState loading={billing.isPending} error={billing.error} empty={!data} emptyTitle={t.common.unavailable} onRetry={() => billing.refetch()}>{data && <>
    {statusMessage && <div className="page-flash"><Alert>{statusMessage}</Alert></div>}
    {pendingConfirmation && <Card className="payment-pending"><strong>{t.payment.pending}</strong><p>{t.payment.pendingText}</p><MutationNotice error={sync.error} /><Button variant="secondary" busy={sync.isPending} onClick={() => sync.mutate()}>{t.payment.update}</Button></Card>}
    {notice && <div className="page-flash"><Alert tone="success">{notice}</Alert></div>}
    <div className="billing-grid"><Card className="settings-card"><div className="billing-icon"><CreditCard size={22} /></div><span>{t.billing.currentPlan}</span><h2>{data.plan?.name ?? t.common.unavailable}</h2><div className="billing-status"><span>{t.billing.status}</span><strong>{subscription ? t.billing[subscription.status] : t.billing.noSubscription}</strong></div>
      {subscription?.status === 'trialing' && !subscription.blocked && <div className="billing-detail"><span>{t.payment.trialDays}</span><strong>{trialDays(subscription.trial_ends_at) ?? t.common.unavailable}</strong></div>}
      {subscription?.cycle && <div className="billing-detail"><span>{t.payment.cycle}</span><strong>{subscription.cycle === 'annual' ? t.plansNew.annual : t.plansNew.monthly}</strong></div>}
      {subscription?.brands !== null && subscription?.brands !== undefined && <div className="billing-detail"><span>{t.payment.brands}</span><strong>{subscription.brands}</strong></div>}
      {subscription?.status === 'active' && <div className="billing-detail"><span>{subscription.cycle === 'monthly' ? t.payment.nextCharge : t.payment.periodEnd}</span><strong>{date(subscription.current_period_end, timezone)}</strong></div>}
      <div className="billing-actions"><Link className="button button-secondary" to="/planos">{t.billing.plans}</Link>{data.billing_enabled && canManage && subscription && ['active', 'past_due'].includes(subscription.status) && <Button variant="secondary" onClick={() => setCancelOpen(true)}>{t.payment.cancel}</Button>}</div>
    </Card><Card className="settings-card"><div className="section-heading"><h2>{t.billing.usage}</h2></div><div className="billing-usage">{Object.entries(data.usage).map(([key, value]) => { const used = value.used ?? 0; const limit = value.limit; const ratio = limit === null || limit === undefined ? null : limit === 0 ? 100 : Math.min(100, used / limit * 100); return <div key={key}><strong>{t.billing[key as keyof typeof t.billing] ?? key}</strong><span>{t.billing.used}: {value.used ?? t.common.unavailable}{limit !== null && limit !== undefined ? ` · ${t.payment.usageOf} ${limit}` : ''}</span>{ratio !== null && <div className={`usage-track ${ratio >= 80 ? 'usage-warning' : ''}`}><div style={{ width: `${ratio}%` }} /></div>}{ratio !== null && ratio >= 80 && <small className="usage-warning-text">{t.payment.usageWarning}</small>}</div> })}</div></Card></div>
    {data.billing_enabled && canManage && <Card className="settings-card billing-checkout"><div className="section-heading"><h2>{subscription?.status === 'past_due' ? t.payment.renew : subscription?.status === 'active' ? t.payment.change : t.payment.subscribe}</h2><p>{t.payment.redirect}</p></div><DataState loading={plans.isPending} error={plans.error} empty={!salePlans.length} emptyTitle={t.billing.plansSoon} onRetry={() => plans.refetch()}><form className="form-stack" onSubmit={submit}><div className="field"><label htmlFor="billing-plan">{t.payment.choosePlan}</label><select id="billing-plan" value={validPlanId} onChange={(event) => setPlanId(event.target.value)} required>{salePlans.map((plan) => <option value={plan.id} key={plan.id}>{plan.name}</option>)}</select></div><CyclePicker cycle={cycle} onChange={setCycle} /><Field label={t.payment.quantity} name="brands" type="number" min={minBrands} max={100} value={selectedBrands} onChange={(event) => setBrands(Math.max(minBrands, Number(event.target.value) || minBrands))} required />{cycle === 'monthly' && <><Field label={t.payment.payerEmail} name="payer_email" type="email" value={payerEmail} onChange={(event) => setPayerEmail(event.target.value)} required />{subscription?.cycle === 'monthly' && subscription.status === 'active' && <Alert tone="info">{t.payment.monthlyChange}</Alert>}</>}{quote.isPending ? <p className="muted-copy">{t.common.loading}</p> : <MutationNotice error={quote.error} />}{quote.data && <div className="billing-quote"><div><span>{t.payment.quote}</span><strong>{formatMoney(quote.data.data.amount_cents, 'BRL')}</strong></div><small>{cycle === 'annual' ? t.payment.quoteAnnual : t.payment.quoteMonthly}{quote.data.data.discount_percent > 0 ? ` · ${t.payment.discount}: ${quote.data.data.discount_percent}%` : ''}</small></div>}<MutationNotice error={checkout.error} /><Button type="submit" busy={checkout.isPending} disabled={!quote.data || quote.isFetching || quote.isPending}>{t.payment.checkout}</Button></form></DataState></Card>}
  </>}</DataState><Dialog open={cancelOpen} title={t.payment.cancelTitle} onClose={() => setCancelOpen(false)}><p className="dialog-copy">{t.payment.cancelText}</p><MutationNotice error={cancel.error} /><div className="dialog-actions"><Button variant="secondary" onClick={() => setCancelOpen(false)}>{t.common.cancel}</Button><Button variant="danger" busy={cancel.isPending} onClick={() => cancel.mutate()}>{t.payment.cancel}</Button></div></Dialog></>
}
