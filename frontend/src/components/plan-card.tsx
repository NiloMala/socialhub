import { Link } from 'react-router-dom'
import { Check, Layers3 } from 'lucide-react'
import type { Plan, PlanLimits } from '../lib/types'
import { t } from '../i18n/pt-BR'

export type BillingCycle = 'annual' | 'monthly'
const limitKeys: (keyof PlanLimits)[] = ['brands', 'social_accounts', 'posts_per_month', 'storage_mb', 'members', 'workspaces', 'api_keys']
const perBrandLimits: (keyof PlanLimits)[] = ['social_accounts', 'posts_per_month', 'storage_mb']

export function formatMoney(cents: number | null, currency: string) {
  if (cents === null) return t.billing.onRequest
  try { return new Intl.NumberFormat('pt-BR', { style: 'currency', currency }).format(cents / 100) }
  catch { return `${(cents / 100).toLocaleString('pt-BR')} ${currency}` }
}

export function CyclePicker({ cycle, onChange }: { cycle: BillingCycle; onChange: (value: BillingCycle) => void }) {
  return <div className="billing-cycle-picker" role="group" aria-label={t.payment.cycle}><button type="button" className={cycle === 'annual' ? 'active' : ''} aria-pressed={cycle === 'annual'} onClick={() => onChange('annual')}>{t.plansNew.annual}</button><button type="button" className={cycle === 'monthly' ? 'active' : ''} aria-pressed={cycle === 'monthly'} onClick={() => onChange('monthly')}>{t.plansNew.monthly}</button></div>
}

export function PlanCard({ plan, cycle, actionTo }: { plan: Plan; cycle: BillingCycle; actionTo?: string }) {
  const monthlyCents = cycle === 'annual' ? plan.annual_price_cents : plan.price_cents
  const features = plan.features
  return <article className={`landing-plan ${plan.slug === 'pro' ? 'is-featured' : ''}`}>
    {plan.slug === 'pro' && <span className="plan-featured-label">{t.plansNew.featured}</span>}
    <div className="plan-icon"><Layers3 size={21} /></div>
    <h3>{plan.name}</h3>
    {plan.description && <p>{plan.description}</p>}
    <strong className="landing-plan-price">{formatMoney(monthlyCents, plan.currency)}</strong>
    {plan.per_brand && <span className="plan-price-caption">{t.plansNew.perBrandMonthly}</span>}
    {cycle === 'annual' && monthlyCents !== null && <span className="plan-annual-total">{t.plansNew.annualTotal}: {formatMoney(monthlyCents * 12, plan.currency)}</span>}
    <ul>{limitKeys.filter((key) => plan.limits[key] !== null && plan.limits[key] !== undefined).map((key) => <li key={key}><Check size={14} /><span>{t.billing[key]}: {plan.limits[key]}{plan.per_brand && perBrandLimits.includes(key) ? ` ${t.plansNew.perBrand}` : key === 'members' ? ` ${t.plansNew.total}` : ''}</span></li>)}
      {features?.kit === 'words' && <li><Check size={14} /><span>{t.plansNew.kitWords}</span></li>}
      {features?.kit === 'full' && <li><Check size={14} /><span>{t.plansNew.kitFull}</span></li>}
      {features && <li><Check size={14} /><span>{features.api_publish ? t.plansNew.agentPublish : t.plansNew.agentApproval}</span></li>}
      {features?.webhooks && <li><Check size={14} /><span>{t.plansNew.webhooks}</span></li>}
    </ul>
    {actionTo && <Link to={actionTo} className="button button-primary plan-card-action">{t.plansNew.choose}</Link>}
  </article>
}
