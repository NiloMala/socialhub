import { ApiError } from './api'
import { t } from '../i18n/pt-BR'
import { useEffect, useState } from 'react'

export function fieldError(error: unknown, field: string) { return error instanceof ApiError ? error.fields[field]?.[0] : undefined }

export function errorMessage(error: unknown) {
  if (!(error instanceof ApiError)) return t.common.unknownError
  switch (error.code) {
    case 'validation_failed': return Object.keys(error.fields).length ? '' : error.message
    case 'forbidden': return t.common.noPermission
    case 'organization_required': return t.errors.organizationMissing
    case 'stateful_origin_required': return t.errors.origin
    case 'service_unavailable': return t.errors.maintenance
    case 'server_error': return t.errors.server
    case 'plan_limit_reached': return error.message || t.billing.limitReached
    case 'subscription_inactive': return error.message || t.billing.inactive
    case 'too_many_requests': return error.retryAfter > 0 ? `${t.common.rateLimit} ${error.retryAfter} ${t.common.seconds}` : error.message
    default:
      if (error.status === 403) return t.common.noPermission
      if (error.status === 404) return t.errors.notFound
      if (error.status === 500) return t.errors.server
      if (error.status === 503) return t.errors.maintenance
      return error.message || t.common.unknownError
  }
}

export function useRetryCooldown(error: unknown) {
  const [remaining, setRemaining] = useState(0)
  useEffect(() => {
    if (!(error instanceof ApiError) || error.status !== 429 || error.retryAfter <= 0) { setRemaining(0); return }
    const until = Date.now() + error.retryAfter * 1000
    const update = () => setRemaining(Math.max(0, Math.ceil((until - Date.now()) / 1000)))
    update()
    const timer = window.setInterval(update, 500)
    return () => window.clearInterval(timer)
  }, [error])
  return remaining
}
