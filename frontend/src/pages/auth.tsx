import { useState, type FormEvent, type ReactNode } from 'react'
import { Link, useLocation, useNavigate, useSearchParams } from 'react-router-dom'
import { useMutation, useQuery } from '@tanstack/react-query'
import { ArrowLeft, ArrowRight, CheckCircle2, LockKeyhole, Network, Sparkles } from 'lucide-react'
import { api, ApiError } from '../lib/api'
import { errorMessage, fieldError, useRetryCooldown } from '../lib/form'
import { useSession } from '../lib/session'
import { t } from '../i18n/pt-BR'
import { Alert, Button, Field } from '../components/ui'

function AuthFrame({ title, subtitle, children }: { title: string; subtitle: string; children: ReactNode }) {
  return <div className="auth-layout"><aside className="auth-side"><Link to="/login" className="auth-brand"><span className="brand-mark">S</span><span>SocialHub <strong>AI</strong></span></Link><div className="auth-art"><div className="orbit orbit-one" /><div className="orbit orbit-two" /><div className="art-core"><Sparkles size={32} /></div><div className="art-node art-node-a"><Network size={22} /></div><div className="art-node art-node-b"><CheckCircle2 size={22} /></div><div className="art-node art-node-c"><LockKeyhole size={22} /></div></div><div className="auth-side-copy"><h2>{t.auth.tagline}</h2><p>{t.auth.description}</p></div><div className="auth-side-foot">{t.auth.footer}</div></aside><main className="auth-main"><div className="auth-main-top"><span className="brand-mark">S</span><span>SocialHub AI</span></div><div className="auth-form-wrap"><div className="auth-heading"><h1>{title}</h1><p>{subtitle}</p></div>{children}</div></main></div>
}

function FormError({ error }: { error: unknown }) {
  if (!error) return null
  const message = errorMessage(error)
  return message ? <Alert>{message}{error instanceof ApiError && error.requestId && error.status >= 500 && <small className="request-id">{t.common.request}: {error.requestId}</small>}</Alert> : null
}

function GoogleButton() {
  const providers = useQuery({ queryKey: ['auth-providers'], queryFn: async () => (await api.authProviders()).data, staleTime: 300_000 })
  if (!providers.data?.google) return null
  return <div className="google-login"><span className="google-or">{t.auth.or}</span><a className="button button-secondary google-button" href="/auth/google/redirect">{t.auth.google}</a><small>{t.auth.googleTerms} <Link to="/termos" target="_blank">{t.auth.termsLink}</Link> {t.auth.and} <Link to="/privacidade" target="_blank">{t.auth.privacyLink}</Link>.</small></div>
}

export function Login() {
  const navigate = useNavigate()
  const location = useLocation()
  const session = useSession()
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [remember, setRemember] = useState(true)
  const mutation = useMutation({ mutationFn: api.login, onSuccess: ({ data }) => { session.establish(data); const origin = (location.state as { from?: string } | null)?.from; navigate(origin?.startsWith('/') && !origin.startsWith('//') ? origin : '/painel', { replace: true }) } })
  const cooldown = useRetryCooldown(mutation.error)
  const erro = new URLSearchParams(location.search).get('erro')
  const googleError = erro === 'google_conta' ? t.auth.googleAccountError : erro === 'google' ? t.auth.googleError : ''
  function submit(event: FormEvent) { event.preventDefault(); mutation.mutate({ email, password, remember }) }
  return <AuthFrame title={t.auth.loginTitle} subtitle={t.auth.loginSubtitle}><form className="form-stack" onSubmit={submit}><FormError error={mutation.error} />{googleError && <Alert>{googleError}</Alert>}<Field label={t.common.email} name="email" type="email" autoComplete="email" value={email} onChange={(event) => setEmail(event.target.value)} error={fieldError(mutation.error, 'email')} required /><Field label={t.common.password} name="password" type="password" autoComplete="current-password" value={password} onChange={(event) => setPassword(event.target.value)} error={fieldError(mutation.error, 'password')} required /><div className="form-between"><label className="check-label"><input type="checkbox" checked={remember} onChange={(event) => setRemember(event.target.checked)} />{t.auth.remember}</label><Link to="/esqueci-senha">{t.auth.forgotLink}</Link></div><Button type="submit" className="wide-button" busy={mutation.isPending} disabled={cooldown > 0}>{mutation.isPending ? t.auth.loginBusy : t.auth.loginAction}<ArrowRight size={17} /></Button></form><GoogleButton /><p className="auth-alternate">{t.auth.noAccount} <Link to="/cadastro">{t.auth.registerLink}</Link></p></AuthFrame>
}

export function Register() {
  const navigate = useNavigate()
  const session = useSession()
  const [form, setForm] = useState({ name: '', email: '', organization_name: '', password: '', password_confirmation: '', terms_accepted: false })
  const mutation = useMutation({ mutationFn: api.register, onSuccess: ({ data }) => { session.establish(data); navigate('/painel', { replace: true }) } })
  const cooldown = useRetryCooldown(mutation.error)
  function submit(event: FormEvent) { event.preventDefault(); if (!form.terms_accepted) return; mutation.mutate({ ...form, terms_accepted: true, timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || 'America/Sao_Paulo' }) }
  function update(name: keyof typeof form, value: string | boolean) { setForm((current) => ({ ...current, [name]: value })) }
  return <AuthFrame title={t.auth.registerTitle} subtitle={t.auth.registerSubtitle}><form className="form-stack" onSubmit={submit}><FormError error={mutation.error} /><Field label={t.common.name} name="name" autoComplete="name" value={form.name} onChange={(e) => update('name', e.target.value)} error={fieldError(mutation.error, 'name')} minLength={2} maxLength={120} required /><Field label={t.auth.organizationName} name="organization_name" value={form.organization_name} onChange={(e) => update('organization_name', e.target.value)} error={fieldError(mutation.error, 'organization_name')} minLength={2} maxLength={120} required /><Field label={t.common.email} name="email" type="email" autoComplete="email" value={form.email} onChange={(e) => update('email', e.target.value)} error={fieldError(mutation.error, 'email')} required /><div className="form-grid"><Field label={t.common.password} name="password" type="password" autoComplete="new-password" value={form.password} onChange={(e) => update('password', e.target.value)} error={fieldError(mutation.error, 'password')} minLength={8} maxLength={72} required /><Field label={t.common.confirmPassword} name="password_confirmation" type="password" autoComplete="new-password" value={form.password_confirmation} onChange={(e) => update('password_confirmation', e.target.value)} error={fieldError(mutation.error, 'password_confirmation')} required /></div><label className="check-label terms-check"><input type="checkbox" checked={form.terms_accepted} onChange={(e) => update('terms_accepted', e.target.checked)} required /><span>{t.auth.termsBefore} <Link to="/termos" target="_blank" rel="noopener noreferrer">{t.auth.termsLink}</Link> {t.auth.termsMiddle} <Link to="/privacidade" target="_blank" rel="noopener noreferrer">{t.auth.privacyLink}</Link>.</span></label>{fieldError(mutation.error, 'terms_accepted') && <p className="field-error">{fieldError(mutation.error, 'terms_accepted')}</p>}<Button type="submit" className="wide-button" busy={mutation.isPending} disabled={cooldown > 0}>{mutation.isPending ? t.auth.registerBusy : t.auth.registerAction}<ArrowRight size={17} /></Button></form><GoogleButton /><p className="auth-alternate">{t.auth.hasAccount} <Link to="/login">{t.auth.loginLink}</Link></p></AuthFrame>
}

export function ForgotPassword() {
  const [email, setEmail] = useState('')
  const mutation = useMutation({ mutationFn: api.forgotPassword })
  const cooldown = useRetryCooldown(mutation.error)
  function submit(event: FormEvent) { event.preventDefault(); mutation.mutate(email) }
  return <AuthFrame title={t.auth.forgotTitle} subtitle={t.auth.forgotSubtitle}>{mutation.isSuccess ? <Alert tone="success">{t.auth.forgotDone}</Alert> : <form className="form-stack" onSubmit={submit}><FormError error={mutation.error} /><Field label={t.common.email} name="email" type="email" autoComplete="email" value={email} onChange={(e) => setEmail(e.target.value)} error={fieldError(mutation.error, 'email')} required /><Button type="submit" className="wide-button" busy={mutation.isPending} disabled={cooldown > 0}>{t.auth.forgotAction}<ArrowRight size={17} /></Button></form>}<Link className="back-link" to="/login"><ArrowLeft size={16} />{t.auth.goLogin}</Link></AuthFrame>
}

export function ResetPassword() {
  const [params] = useSearchParams()
  const navigate = useNavigate()
  const session = useSession()
  const [password, setPassword] = useState('')
  const [confirmation, setConfirmation] = useState('')
  const [done, setDone] = useState(false)
  const token = params.get('token') ?? ''
  const email = params.get('email') ?? ''
  const mutation = useMutation({ mutationFn: api.resetPassword, onSuccess: () => { session.clear(); setDone(true); window.setTimeout(() => navigate('/login', { replace: true }), 1400) } })
  const cooldown = useRetryCooldown(mutation.error)
  function submit(event: FormEvent) { event.preventDefault(); mutation.mutate({ token, email, password, password_confirmation: confirmation }) }
  return <AuthFrame title={t.auth.resetTitle} subtitle={t.auth.resetSubtitle}>{done ? <Alert tone="success">{t.auth.resetDone}</Alert> : !token || !email ? <Alert>{t.auth.resetInvalid}</Alert> : <form className="form-stack" onSubmit={submit}><FormError error={mutation.error} />{fieldError(mutation.error, 'token') && <Alert>{fieldError(mutation.error, 'token')}</Alert>}<Field label={t.common.email} name="email" type="email" value={email} readOnly /><Field label={t.profile.newPassword} name="password" type="password" autoComplete="new-password" value={password} onChange={(e) => setPassword(e.target.value)} error={fieldError(mutation.error, 'password')} minLength={8} required /><Field label={t.common.confirmPassword} name="password_confirmation" type="password" autoComplete="new-password" value={confirmation} onChange={(e) => setConfirmation(e.target.value)} error={fieldError(mutation.error, 'password_confirmation')} required /><Button type="submit" className="wide-button" busy={mutation.isPending} disabled={cooldown > 0}>{t.auth.resetAction}<ArrowRight size={17} /></Button></form>}<Link className="back-link" to="/esqueci-senha"><ArrowLeft size={16} />{t.auth.newLink}</Link></AuthFrame>
}

export function EmailVerified() {
  const [params] = useSearchParams()
  const session = useSession()
  const success = params.get('status') === 'success'
  const resend = useMutation({ mutationFn: api.resendEmail })
  const cooldown = useRetryCooldown(resend.error)
  return <AuthFrame title={success ? t.auth.emailSuccessTitle : t.auth.emailInvalidTitle} subtitle={success ? t.auth.emailSuccess : t.auth.emailInvalid}><div className="form-stack">{success && <Alert tone="success">{t.auth.emailSuccess}</Alert>}{resend.isSuccess && <Alert tone="success">{t.shell.resent}</Alert>}<FormError error={resend.error} />{!success && session.me && <Button busy={resend.isPending} disabled={cooldown > 0} onClick={() => resend.mutate()}>{t.shell.resend}</Button>}<Link className="back-link" to={session.me ? '/painel' : '/login'}><ArrowLeft size={16} />{session.me ? t.auth.goDashboard : t.auth.goLogin}</Link></div></AuthFrame>
}

export function LegalPage({ kind }: { kind: 'terms' | 'privacy' }) {
  const title = kind === 'terms' ? t.legal.termsTitle : t.legal.privacyTitle
  return <AuthFrame title={title} subtitle={t.legal.draft}><div className="legal-draft"><Sparkles size={24} /><strong>{t.legal.draft}</strong><p>{t.legal.draftText}</p></div><Link className="back-link" to="/cadastro"><ArrowLeft size={16} />{t.legal.back}</Link></AuthFrame>
}
