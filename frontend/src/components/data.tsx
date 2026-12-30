import { useEffect, useRef, type ReactNode } from 'react'
import { AlertTriangle, Inbox, X } from 'lucide-react'
import { Link } from 'react-router-dom'
import { ApiError } from '../lib/api'
import { errorMessage } from '../lib/form'
import { t } from '../i18n/pt-BR'
import { Alert, Button, Card } from './ui'

export function DataState({ loading, error, empty, emptyTitle, emptyText, onRetry, children }: { loading: boolean; error: unknown; empty: boolean; emptyTitle: string; emptyText?: string; onRetry: () => void; children: ReactNode }) {
  if (loading) return <Card className="data-state" aria-live="polite"><div className="state-spinner" />{t.common.loading}</Card>
  if (error) return <Card className="data-state"><AlertTriangle size={24} /><strong>{errorMessage(error)}</strong>{error instanceof ApiError && error.status >= 500 && error.requestId && <small>{t.common.request}: {error.requestId}</small>}<Button variant="secondary" onClick={onRetry}>{t.common.retry}</Button></Card>
  if (empty) return <Card className="data-state"><Inbox size={28} /><strong>{emptyTitle}</strong>{emptyText && <p>{emptyText}</p>}</Card>
  return <>{children}</>
}

export function Pager({ page, lastPage, onChange }: { page: number; lastPage: number; onChange: (page: number) => void }) {
  if (lastPage <= 1) return null
  return <div className="pager"><Button variant="secondary" disabled={page <= 1} onClick={() => onChange(page - 1)}>{t.common.previous}</Button><span>{t.common.page} {page} {t.common.of} {lastPage}</span><Button variant="secondary" disabled={page >= lastPage} onClick={() => onChange(page + 1)}>{t.common.next}</Button></div>
}

export function Dialog({ open, title, children, onClose, actions }: { open: boolean; title: string; children: ReactNode; onClose: () => void; actions?: ReactNode }) {
  const ref = useRef<HTMLDialogElement>(null)
  useEffect(() => { const dialog = ref.current; if (!dialog) return; if (open && !dialog.open) dialog.showModal(); if (!open && dialog.open) dialog.close() }, [open])
  return <dialog ref={ref} className="dialog" onClose={onClose} onCancel={onClose}>{open && <><div className="dialog-head"><h2>{title}</h2><button className="icon-button" aria-label={t.common.cancel} onClick={onClose}><X size={19} /></button></div><div className="dialog-body">{children}</div>{actions && <div className="dialog-actions">{actions}</div>}</>}</dialog>
}

export function BillingErrorLink({ error, code }: { error?: unknown; code?: string }) { return ['plan_limit_reached', 'subscription_inactive'].includes(code ?? (error instanceof ApiError ? error.code : '')) ? <Link className="alert-link" to="/configuracoes/assinatura">{t.billing.title}</Link> : null }

export function MutationNotice({ error, success }: { error: unknown; success?: string }) { return <>{success && <Alert tone="success">{success}</Alert>}{error && <Alert>{errorMessage(error)}<BillingErrorLink error={error} />{error instanceof ApiError && error.status >= 500 && error.requestId && <small className="request-id">{t.common.request}: {error.requestId}</small>}</Alert>}</> }
