import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { operations } from '../lib/operations'
import { useSession } from '../lib/session'
import { t } from '../i18n/pt-BR'

export function BillingBanner() {
  const session = useSession()
  const organizationId = session.organization?.id ?? ''
  const billing = useQuery({ queryKey: ['billing', organizationId], queryFn: () => operations.billing({ organizationId }), enabled: Boolean(organizationId && session.can('organization.view')), staleTime: 60_000 })
  const subscription = billing.data?.data.subscription
  if (!subscription?.blocked) return null
  return <div className="billing-banner"><span>{subscription.status === 'trialing' ? t.payment.trialEnded : t.billing.blocked}</span><Link to="/configuracoes/assinatura">{t.billing.title}</Link></div>
}
