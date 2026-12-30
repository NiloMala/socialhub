import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { ArrowRight, Check, Circle, X } from 'lucide-react'
import { t } from '../i18n/pt-BR'
import { allAccounts, allBrands, modules, type Scope } from '../lib/modules'
import { operations } from '../lib/operations'
import { useSession } from '../lib/session'
import { Card } from './ui'

type Step = { label: string; to: string; done: boolean }

export function OnboardingCard() {
  const session = useSession()
  const scope: Scope = { organizationId: session.organization?.id ?? '', workspaceId: session.workspace?.id }
  const [dismissedKey, setDismissedKey] = useState('')
  const storageKey = `socialhub.onboarding.dismissed.${scope.organizationId}`
  const canBrand = session.can('brands.manage')
  const canAccount = session.can('accounts.manage')
  const canPost = session.can('posts.create')
  const status = useQuery({ queryKey: ['onboarding', scope.organizationId, scope.workspaceId], enabled: Boolean(scope.workspaceId && (canBrand || canAccount || canPost)), queryFn: async () => {
    const [brands, accounts, posts] = await Promise.all([
      canBrand ? allBrands(scope) : Promise.resolve(null),
      canAccount ? allAccounts(scope) : Promise.resolve(null),
      canPost ? operations.posts(scope) : Promise.resolve(null),
    ])
    let kitDone = false
    if (canBrand && brands?.length) {
      for (const brand of brands) {
        const kit = await modules.brandKit(scope, brand.id)
        if (kit.data.updated_at !== null) { kitDone = true; break }
      }
    }
    return { hasBrand: Boolean(brands?.length), kitDone, hasAccount: Boolean(accounts?.some((account) => account.status === 'connected')), hasPost: Boolean(posts?.data.length) }
  } })
  const data = status.data
  if (!scope.workspaceId || status.isPending || status.isFetching || status.error || !data || dismissedKey === storageKey || localStorage.getItem(storageKey) === '1') return null
  const steps: Step[] = [
    ...(canBrand ? [{ label: t.onboarding.brand, to: '/marcas', done: data.hasBrand }, { label: t.onboarding.kit, to: '/marcas', done: data.kitDone }] : []),
    ...(canAccount ? [{ label: t.onboarding.account, to: '/contas', done: data.hasAccount }] : []),
    ...(canPost ? [{ label: t.onboarding.post, to: '/publicacoes/nova', done: data.hasPost }] : []),
  ]
  if (steps.length === 0 || steps.every((step) => step.done)) return null
  function dismiss() { localStorage.setItem(storageKey, '1'); setDismissedKey(storageKey) }
  return <Card className="onboarding-card"><div className="onboarding-head"><div><span className="landing-section-kicker">SocialHub AI</span><h2>{t.onboarding.title}</h2><p>{t.onboarding.subtitle}</p></div><button className="icon-button" aria-label={t.onboarding.dismiss} title={t.onboarding.dismiss} onClick={dismiss}><X size={18} /></button></div><div className="onboarding-steps">{steps.map((step) => <Link to={step.to} className={`onboarding-step ${step.done ? 'is-done' : ''}`} key={step.label}><span className="onboarding-step-icon">{step.done ? <Check size={18} /> : <Circle size={18} />}</span><strong>{step.label}</strong><ArrowRight size={16} /></Link>)}</div></Card>
}
