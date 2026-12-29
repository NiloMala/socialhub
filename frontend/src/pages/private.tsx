import { useEffect, useState, type FormEvent } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { useMutation, useQuery } from '@tanstack/react-query'
import { ArrowRight, Building2, Check, Layers3, LockKeyhole, UserRound } from 'lucide-react'
import { api, ApiError } from '../lib/api'
import { errorMessage, fieldError, useRetryCooldown } from '../lib/form'
import { useSession } from '../lib/session'
import type { Locale } from '../lib/types'
import { t } from '../i18n/pt-BR'
import { Alert, Button, Card, Field, SelectField } from '../components/ui'
import { ActiveSessions, LeaveOrganization } from '../components/account-security'
import { AccountPrivacy, OrganizationPrivacy } from '../components/privacy-actions'

function PageHeader({ title, subtitle }: { title: string; subtitle: string }) { return <div className="page-header"><div><h1>{title}</h1><p>{subtitle}</p></div></div> }
function SectionHeading({ title, subtitle }: { title: string; subtitle: string }) { return <div className="section-heading"><h2>{title}</h2><p>{subtitle}</p></div> }
function Notice({ error, success }: { error?: unknown; success?: string }) { return <>{success && <Alert tone="success">{success}</Alert>}{error && errorMessage(error) && <Alert>{errorMessage(error)}{error instanceof ApiError && error.status >= 500 && error.requestId && <small className="request-id">{t.common.request}: {error.requestId}</small>}</Alert>}</> }
function formatDate(date: string, timezone: string) { try { return new Intl.DateTimeFormat('pt-BR', { dateStyle: 'long', timeZone: timezone }).format(new Date(date)) } catch { return t.common.unavailable } }
const timezones = ['America/Sao_Paulo', 'America/Manaus', 'America/Cuiaba', 'America/Recife', 'America/Bahia', 'America/Fortaleza', 'America/Belem', 'America/Porto_Velho', 'America/Rio_Branco', 'America/Noronha', 'UTC']
function TimezoneSelect({ value, onChange, error, disabled }: { value: string; onChange: (value: string) => void; error?: string; disabled?: boolean }) { return <SelectField label={t.common.timezone} name="timezone" value={value} onChange={(e) => onChange(e.target.value)} error={error} disabled={disabled}><option value={value}>{value}</option>{timezones.filter((zone) => zone !== value).map((zone) => <option key={zone} value={zone}>{zone}</option>)}</SelectField> }

export function Dashboard() {
  const { me, organization, workspace, can } = useSession()
  const name = me?.user.name.split(' ')[0] ?? ''
  return <><PageHeader title={`${t.dashboard.greeting}, ${name}`} subtitle={t.dashboard.subtitle} /><div className="dashboard-grid"><Card className="welcome-card"><div className="welcome-icon"><Layers3 size={28} /></div><div className="welcome-copy"><h2>{t.dashboard.startTitle}</h2><p>{t.dashboard.startText}</p></div><div className="welcome-pattern" aria-hidden="true"><span /><span /><span /></div></Card><div className="overview-stack"><Card className="mini-card"><div className="mini-icon"><Building2 size={19} /></div><div><span className="mini-label">{t.dashboard.orgTitle}</span><strong>{organization?.name ?? t.common.unavailable}</strong></div></Card><Card className="mini-card"><div className="mini-icon blue"><Layers3 size={19} /></div><div><span className="mini-label">{t.dashboard.workspaceTitle}</span><strong>{workspace?.name ?? t.common.unavailable}</strong></div></Card></div></div><Card className="next-card"><div><SectionHeading title={t.dashboard.nextTitle} subtitle={t.dashboard.nextText} /><div className="next-actions"><Link className="button button-secondary" to="/configuracoes/perfil"><UserRound size={17} />{t.dashboard.editProfile}</Link>{can('organization.view') && <Link className="button button-secondary" to="/configuracoes/organizacao"><Building2 size={17} />{t.dashboard.editOrganization}</Link>}</div></div><div className="next-illustration" aria-hidden="true"><div><Check size={24} /></div><span /><span /></div></Card></>
}

export function Profile() {
  const session = useSession()
  const user = session.me!.user
  const [name, setName] = useState(user.name)
  const [locale, setLocale] = useState<Locale>(user.locale)
  const [timezone, setTimezone] = useState(user.timezone)
  const [password, setPassword] = useState({ current_password: '', password: '', password_confirmation: '' })
  const [detailsSuccess, setDetailsSuccess] = useState('')
  const [passwordSuccess, setPasswordSuccess] = useState('')
  useEffect(() => { setName(user.name); setLocale(user.locale); setTimezone(user.timezone) }, [user.name, user.locale, user.timezone])
  const details = useMutation({ mutationFn: api.updateMe, onSuccess: async () => { await session.refreshMe(); setDetailsSuccess(t.profile.saveSuccess) } })
  const security = useMutation({ mutationFn: api.updatePassword, onSuccess: () => { setPassword({ current_password: '', password: '', password_confirmation: '' }); setPasswordSuccess(t.profile.passwordSuccess) } })
  const detailsCooldown = useRetryCooldown(details.error)
  const securityCooldown = useRetryCooldown(security.error)
  function saveDetails(event: FormEvent) { event.preventDefault(); setDetailsSuccess(''); const changes: { name?: string; locale?: Locale; timezone?: string } = {}; if (name !== user.name) changes.name = name; if (locale !== user.locale) changes.locale = locale; if (timezone !== user.timezone) changes.timezone = timezone; if (Object.keys(changes).length) details.mutate(changes) }
  function savePassword(event: FormEvent) { event.preventDefault(); setPasswordSuccess(''); security.mutate(password) }
  return <><PageHeader title={t.profile.title} subtitle={t.profile.subtitle} /><div className="settings-layout"><div className="settings-main"><Card className="settings-card"><SectionHeading title={t.profile.details} subtitle={t.profile.detailsText} /><form className="form-stack" onSubmit={saveDetails}><Notice error={details.error} success={detailsSuccess} /><Field label={t.common.name} name="name" value={name} onChange={(e) => setName(e.target.value)} error={fieldError(details.error, 'name')} minLength={2} maxLength={120} required /><Field label={t.common.email} name="email" type="email" value={user.email} hint={t.profile.emailHint} readOnly /><div className="form-grid"><SelectField label={t.profile.locale} name="locale" value={locale} onChange={(e) => setLocale(e.target.value as Locale)} error={fieldError(details.error, 'locale')}><option value="pt_BR">{t.profile.pt}</option><option value="en">{t.profile.en}</option><option value="es">{t.profile.es}</option></SelectField><TimezoneSelect value={timezone} onChange={setTimezone} error={fieldError(details.error, 'timezone')} /></div><Button type="submit" busy={details.isPending} disabled={detailsCooldown > 0 || name === user.name && locale === user.locale && timezone === user.timezone}>{t.common.save}</Button></form></Card><Card className="settings-card"><SectionHeading title={t.profile.security} subtitle={t.profile.securityText} /><form className="form-stack" onSubmit={savePassword}><Notice error={security.error} success={passwordSuccess} /><Field label={t.profile.currentPassword} name="current_password" type="password" autoComplete="current-password" value={password.current_password} onChange={(e) => setPassword({ ...password, current_password: e.target.value })} error={fieldError(security.error, 'current_password')} required /><div className="form-grid"><Field label={t.profile.newPassword} name="password" type="password" autoComplete="new-password" value={password.password} onChange={(e) => setPassword({ ...password, password: e.target.value })} error={fieldError(security.error, 'password')} minLength={8} required /><Field label={t.common.confirmPassword} name="password_confirmation" type="password" autoComplete="new-password" value={password.password_confirmation} onChange={(e) => setPassword({ ...password, password_confirmation: e.target.value })} error={fieldError(security.error, 'password_confirmation')} required /></div><Button type="submit" busy={security.isPending} disabled={securityCooldown > 0}>{t.profile.changePassword}</Button></form></Card><ActiveSessions /><AccountPrivacy /></div><Card className="info-card"><div className="info-avatar">{user.name.charAt(0).toUpperCase()}</div><strong>{user.name}</strong><span>{user.email}</span><div className="info-divider" /><small>{t.profile.accountCreated}</small><p>{formatDate(user.created_at, user.timezone)}</p></Card></div></>
}

export function OrganizationPage() {
  const session = useSession()
  const id = session.organization?.id
  const allowed = session.can('organization.view')
  const editable = session.can('organization.update')
  const query = useQuery({ queryKey: ['organization', id], queryFn: () => api.organization(id!), enabled: Boolean(id && allowed), retry: false })
  const organization = query.data?.data
  const [name, setName] = useState('')
  const [timezone, setTimezone] = useState('')
  const [success, setSuccess] = useState('')
  useEffect(() => { if (organization) { setName(organization.name); setTimezone(organization.timezone) } }, [organization])
  useEffect(() => { if (query.error instanceof ApiError && query.error.code === 'organization_not_found') { void session.refreshMe() } }, [query.error])
  const mutation = useMutation({ mutationFn: (changes: { name?: string; timezone?: string }) => api.updateOrganization(id!, changes), onSuccess: async () => { await session.refreshMe(); await query.refetch(); setSuccess(t.organization.saveSuccess) } })
  const cooldown = useRetryCooldown(mutation.error)
  function submit(event: FormEvent) { event.preventDefault(); if (!organization || !editable) return; setSuccess(''); const changes: { name?: string; timezone?: string } = {}; if (name !== organization.name) changes.name = name; if (timezone !== organization.timezone) changes.timezone = timezone; if (Object.keys(changes).length) mutation.mutate(changes) }
  if (!allowed) return <div className="state-card"><LockKeyhole size={27} /><h1>{t.common.noPermission}</h1></div>
  return <><PageHeader title={t.organization.title} subtitle={t.organization.subtitle} />{query.isPending ? <div className="state-card">{t.common.loading}</div> : query.error ? <div className="state-card"><Alert>{errorMessage(query.error)}{query.error instanceof ApiError && query.error.status >= 500 && query.error.requestId && <small className="request-id">{t.common.request}: {query.error.requestId}</small>}</Alert><Button variant="secondary" onClick={() => query.refetch()}>{t.common.retry}</Button></div> : !organization ? <div className="state-card">{t.common.unavailable}</div> : <div className="settings-layout"><Card className="settings-card"><SectionHeading title={t.organization.details} subtitle={t.organization.detailsText} />{!editable && <Alert tone="info">{t.organization.readOnly}</Alert>}<form className="form-stack" onSubmit={submit}><Notice error={mutation.error} success={success} /><Field label={t.organization.name} name="name" value={name} onChange={(e) => setName(e.target.value)} error={fieldError(mutation.error, 'name')} minLength={2} maxLength={120} disabled={!editable} required /><TimezoneSelect value={timezone} onChange={setTimezone} error={fieldError(mutation.error, 'timezone')} disabled={!editable} />{editable && <Button type="submit" busy={mutation.isPending} disabled={cooldown > 0 || name === organization.name && timezone === organization.timezone}>{t.common.save}</Button>}</form></Card><Card className="info-card"><div className="info-avatar org-avatar"><Building2 size={24} /></div><strong>{organization.name}</strong><span>{organization.slug}</span><div className="info-divider" /><small>{t.organization.slug}</small><p>{organization.slug}</p><small>{t.organization.created}</small><p>{formatDate(organization.created_at, session.me!.user.timezone)}</p></Card></div>}{session.organization?.role === 'owner' && organization && <OrganizationPrivacy organizationId={organization.id} organizationName={organization.name} />}<LeaveOrganization /></>
}

export function CreateOrganization() {
  const session = useSession()
  const navigate = useNavigate()
  const [name, setName] = useState('')
  const [timezone, setTimezone] = useState(Intl.DateTimeFormat().resolvedOptions().timeZone || 'America/Sao_Paulo')
  const mutation = useMutation({ mutationFn: api.createOrganization, onSuccess: async ({ data }) => { await session.refreshMe(); session.selectOrganization(data.id); navigate('/painel', { replace: true }) } })
  const cooldown = useRetryCooldown(mutation.error)
  function submit(event: FormEvent) { event.preventDefault(); mutation.mutate({ name, timezone }) }
  return <><PageHeader title={t.organization.createTitle} subtitle={t.organization.createSubtitle} /><Card className="create-org-card"><div className="create-org-illustration"><Building2 size={28} /></div>{session.me?.organizations.length === 0 && <div className="empty-org-copy"><h2>{t.organization.emptyTitle}</h2><p>{t.organization.emptyText}</p></div>}<form className="form-stack" onSubmit={submit}><Notice error={mutation.error} /><Field label={t.organization.name} name="name" value={name} onChange={(e) => setName(e.target.value)} error={fieldError(mutation.error, 'name')} minLength={2} maxLength={120} required /><TimezoneSelect value={timezone} onChange={setTimezone} error={fieldError(mutation.error, 'timezone')} /><Button type="submit" busy={mutation.isPending} disabled={cooldown > 0}>{t.organization.createAction}<ArrowRight size={17} /></Button></form></Card></>
}
