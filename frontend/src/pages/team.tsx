import { useState, type FormEvent } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { ArrowLeft, Check, Mail, Plus, Trash2, Users } from 'lucide-react'
import { api, ApiError } from '../lib/api'
import { fieldError } from '../lib/form'
import { modules, type Scope } from '../lib/modules'
import { useSession } from '../lib/session'
import type { Invitation, Member, Permission, Role, RoleInfo } from '../lib/types'
import { t } from '../i18n/pt-BR'
import { DataState, Dialog, MutationNotice, Pager } from '../components/data'
import { Alert, Button, Card, Field } from '../components/ui'

function useOrganizationScope() { const session = useSession(); return { session, scope: { organizationId: session.organization?.id ?? '' } as Scope } }
function workspaceAccess(role: Role, all: boolean) { if (role === 'owner' || role === 'admin') return true; if (role === 'client' || role === 'creator') return false; return all }

export function TeamPage() {
  const { session, scope } = useOrganizationScope()
  const queryClient = useQueryClient()
  const [page, setPage] = useState(1)
  const [invitePage, setInvitePage] = useState(1)
  const [mode, setMode] = useState<'invite' | 'edit' | 'remove' | 'revoke' | null>(null)
  const [member, setMember] = useState<Member | null>(null)
  const [invitation, setInvitation] = useState<Invitation | null>(null)
  const [email, setEmail] = useState('')
  const [role, setRole] = useState<Role>('editor')
  const [all, setAll] = useState(true)
  const [workspaceIds, setWorkspaceIds] = useState<string[]>([])
  const [success, setSuccess] = useState('')
  const canManage = session.can('members.manage')
  const members = useQuery({ queryKey: ['members', scope.organizationId, page], queryFn: () => modules.members(scope, page), enabled: Boolean(scope.organizationId && session.can('members.view')) })
  const roles = useQuery({ queryKey: ['roles', scope.organizationId], queryFn: () => modules.roles(scope), enabled: Boolean(scope.organizationId && session.can('members.view')) })
  const invitations = useQuery({ queryKey: ['invitations', scope.organizationId, invitePage], queryFn: () => modules.invitations(scope, invitePage), enabled: Boolean(scope.organizationId && canManage) })
  const action = useMutation({ mutationFn: async () => {
    if (mode === 'invite') return modules.createInvitation(scope, { email, role, all_workspaces: workspaceAccess(role, all), workspace_ids: workspaceAccess(role, all) || role === 'creator' ? [] : workspaceIds })
    if (mode === 'edit' && member) return modules.updateMember(scope, member.id, { role, all_workspaces: workspaceAccess(role, all), workspace_ids: workspaceAccess(role, all) || role === 'creator' ? [] : workspaceIds })
    if (mode === 'remove' && member) return modules.deleteMember(scope, member.id)
    if (mode === 'revoke' && invitation) return modules.deleteInvitation(scope, invitation.id)
  }, onSuccess: async () => { setSuccess(mode === 'invite' ? t.team.invited : mode === 'edit' ? t.team.updated : mode === 'remove' ? t.team.removed : t.team.revoked); setMode(null); await Promise.all([queryClient.invalidateQueries({ queryKey: ['members', scope.organizationId] }), queryClient.invalidateQueries({ queryKey: ['invitations', scope.organizationId] })]); await session.refreshMe() } })
  const resend = useMutation({ mutationFn: (id: string) => modules.resendInvitation(scope, id), onSuccess: async () => { setSuccess(t.team.resent); await queryClient.invalidateQueries({ queryKey: ['invitations', scope.organizationId] }) } })
  function openInvite() { action.reset(); setEmail(''); setRole('editor'); setAll(true); setWorkspaceIds([]); setMode('invite') }
  function openEdit(value: Member) { action.reset(); setMember(value); setRole(value.role); setAll(value.all_workspaces); setWorkspaceIds(value.workspace_ids); setMode('edit') }
  function changeRole(next: Role) { setRole(next); if (next === 'owner' || next === 'admin') { setAll(true); setWorkspaceIds([]) } if (next === 'client') setAll(false); if (next === 'creator') { setAll(false); setWorkspaceIds([]) } }
  function toggleWorkspace(id: string) { setWorkspaceIds((current) => current.includes(id) ? current.filter((value) => value !== id) : [...current, id]) }
  function submit(event: FormEvent) { event.preventDefault(); action.mutate() }
  const selectedAll = workspaceAccess(role, all)
  const showWorkspaceChoice = role !== 'creator' && !selectedAll
  if (!session.can('members.view')) return <div className="state-card"><h1>{t.common.noPermission}</h1></div>
  return <><div className="page-header"><div><h1>{t.team.title}</h1><p>{t.team.subtitle}</p></div>{canManage && <Button onClick={openInvite}><Plus size={16} />{t.team.invite}</Button>}</div>{success && <div className="page-flash"><Alert tone="success">{success}</Alert></div>}{resend.error && <div className="page-flash"><MutationNotice error={resend.error} /></div>}
    <h2 className="list-heading">{t.team.members}</h2><DataState loading={members.isPending || roles.isPending} error={members.error || roles.error} empty={!members.data?.data.length} emptyTitle={t.team.noMembers} onRetry={() => { void members.refetch(); void roles.refetch() }}><div className="resource-list">{members.data?.data.map((item) => <Card key={item.id} className="resource-row"><div className="resource-icon"><Users size={19} /></div><div className="resource-main"><strong>{item.user.name} {item.is_you && <span className="inline-you">{t.team.you}</span>}</strong><span>{item.user.email}</span></div><div className="member-access"><strong>{item.role_label}</strong><span>{item.all_workspaces ? t.team.allWorkspaces : item.workspace_ids.length ? `${item.workspace_ids.length} ${t.workspaces.title.toLowerCase()}` : t.team.noWorkspace}</span></div>{canManage && !item.is_you && <div className="row-actions"><Button variant="secondary" onClick={() => openEdit(item)}>{t.common.edit}</Button><button className="icon-button danger-icon" aria-label={`${t.team.remove}: ${item.user.name}`} onClick={() => { action.reset(); setMember(item); setMode('remove') }}><Trash2 size={17} /></button></div>}</Card>)}</div><Pager page={page} lastPage={members.data?.meta.last_page ?? 1} onChange={setPage} /></DataState>
    {canManage && <><h2 className="list-heading second-heading">{t.team.invitations}</h2><DataState loading={invitations.isPending} error={invitations.error} empty={!invitations.data?.data.length} emptyTitle={t.team.noInvitations} onRetry={() => invitations.refetch()}><div className="resource-list">{invitations.data?.data.map((item) => <Card key={item.id} className="resource-row"><div className="resource-icon blue-icon"><Mail size={19} /></div><div className="resource-main"><strong>{item.email}</strong><span>{item.role_label} · {t.team.expires} {new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeZone: session.me?.user.timezone }).format(new Date(item.expires_at))}</span></div>{item.expired && <span className="status-pill status-expired">{t.invite.invalid}</span>}<div className="row-actions"><Button variant="secondary" busy={resend.isPending} onClick={() => resend.mutate(item.id)}>{t.team.resend}</Button><button className="icon-button danger-icon" aria-label={`${t.team.revoke}: ${item.email}`} onClick={() => { action.reset(); setInvitation(item); setMode('revoke') }}><Trash2 size={17} /></button></div></Card>)}</div><Pager page={invitePage} lastPage={invitations.data?.meta.last_page ?? 1} onChange={setInvitePage} /></DataState></>}
    <Dialog open={mode !== null} title={mode === 'invite' ? t.team.invite : mode === 'edit' ? t.team.edit : mode === 'remove' ? t.team.remove : t.team.revoke} onClose={() => setMode(null)}><form className="form-stack" onSubmit={submit}><MutationNotice error={action.error} />{action.error instanceof ApiError && action.error.code === 'already_member' && <Alert>{t.team.alreadyMember}</Alert>}{action.error instanceof ApiError && action.error.code === 'invitation_pending' && <Alert>{t.team.pending}</Alert>}{mode === 'remove' || mode === 'revoke' ? <p className="dialog-copy">{mode === 'remove' ? t.team.removeText : t.team.revokeText}</p> : <>{mode === 'invite' && <Field label={t.team.email} name="email" type="email" value={email} onChange={(e) => setEmail(e.target.value)} error={fieldError(action.error, 'email')} required />}<div className="field"><label htmlFor="role">{t.team.role}</label><select id="role" value={role} onChange={(e) => changeRole(e.target.value as Role)}>{roles.data?.data.filter((item: RoleInfo) => item.assignable || item.value === role).map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}</select>{fieldError(action.error, 'role') && <p className="field-error">{fieldError(action.error, 'role')}</p>}</div>{role !== 'client' && role !== 'creator' && role !== 'owner' && role !== 'admin' && <label className="check-label"><input type="checkbox" checked={all} onChange={(e) => setAll(e.target.checked)} />{t.team.allWorkspaces}</label>}{showWorkspaceChoice && <div className="workspace-checks"><strong>{t.team.selectedWorkspaces}</strong>{session.organization?.workspaces.map((workspace) => <label className="check-label" key={workspace.id}><input type="checkbox" checked={workspaceIds.includes(workspace.id)} onChange={() => toggleWorkspace(workspace.id)} />{workspace.name}</label>)}{fieldError(action.error, 'workspace_ids') && <p className="field-error">{fieldError(action.error, 'workspace_ids')}</p>}</div>}</>}<div className="dialog-actions in-form"><Button type="button" variant="secondary" onClick={() => setMode(null)}>{t.common.cancel}</Button><Button type="submit" variant={mode === 'remove' || mode === 'revoke' ? 'danger' : 'primary'} busy={action.isPending}>{mode === 'invite' ? t.team.invite : mode === 'edit' ? t.common.save : t.common.confirmDelete}</Button></div></form></Dialog></>
}

export function PermissionsPage() {
  const { session, scope } = useOrganizationScope()
  const roles = useQuery({ queryKey: ['roles', scope.organizationId], queryFn: () => modules.roles(scope), enabled: Boolean(scope.organizationId && session.can('members.view')) })
  if (!session.can('members.view')) return <div className="state-card"><h1>{t.common.noPermission}</h1></div>
  const permissions = Object.keys(t.permissionNames) as Permission[]
  return <><div className="page-header"><div><h1>{t.team.rolesTitle}</h1><p>{t.team.rolesSubtitle}</p></div></div><DataState loading={roles.isPending} error={roles.error} empty={!roles.data?.data.length} emptyTitle={t.common.unavailable} onRetry={() => roles.refetch()}><Card className="permissions-card"><div className="permissions-scroll"><table><thead><tr><th>{t.team.role}</th>{roles.data?.data.map((role) => <th key={role.value}>{role.label}</th>)}</tr></thead><tbody>{permissions.map((permission) => <tr key={permission}><th>{t.permissionNames[permission]}</th>{roles.data?.data.map((role) => <td key={role.value}>{role.permissions.includes(permission) ? <Check size={17} aria-label="Sim" /> : <span aria-label="Não">—</span>}</td>)}</tr>)}</tbody></table></div></Card></DataState></>
}

export function InvitationPage() {
  const [params] = useSearchParams()
  const token = params.get('token') ?? ''
  const session = useSession()
  const navigate = useNavigate()
  const lookup = useQuery({ queryKey: ['invitation-lookup', token], queryFn: () => modules.lookupInvitation(token), enabled: Boolean(token), retry: false, staleTime: 60_000 })
  const [name, setName] = useState('')
  const [password, setPassword] = useState('')
  const [confirmation, setConfirmation] = useState('')
  const [terms, setTerms] = useState(false)
  const accept = useMutation({ mutationFn: () => modules.acceptInvitation(lookup.data?.data.account_exists ? { token } : { token, name, password, password_confirmation: confirmation, terms_accepted: true, timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || 'America/Sao_Paulo' }), onSuccess: ({ data }) => { session.establish(data); const invited = data.organizations.find((item) => item.name === lookup.data?.data.organization_name); if (invited) session.selectOrganization(invited.id); navigate('/painel', { replace: true }) } })
  const logout = useMutation({ mutationFn: api.logout, onSuccess: () => session.clear() })
  const data = lookup.data?.data
  const loggedDifferent = Boolean(session.me && data && session.me.user.email.toLowerCase() !== data.email.toLowerCase())
  function submit(event: FormEvent) { event.preventDefault(); if (!data?.account_exists && !terms) return; accept.mutate() }
  return <div className="invite-layout"><div className="invite-card card"><Link to="/login" className="auth-brand invite-brand"><span className="brand-mark" aria-hidden="true" /><span>SocialHub <strong>AI</strong></span></Link><div className="invite-icon"><Mail size={25} /></div><h1>{t.invite.title}</h1>{!token ? <Alert>{t.invite.invalid}</Alert> : lookup.isPending ? <p>{t.invite.loading}</p> : lookup.error ? <><MutationNotice error={lookup.error} /><Button variant="secondary" onClick={() => lookup.refetch()}>{t.common.retry}</Button></> : data && <><p className="invite-summary">{t.invite.invitedTo} <strong>{data.organization_name}</strong> {t.invite.as} <strong>{data.role_label}</strong>.</p><div className="invite-email"><Mail size={16} />{data.email}</div>{loggedDifferent ? <><Alert>{t.invite.different}</Alert><Button variant="secondary" busy={logout.isPending} onClick={() => logout.mutate()}>{t.nav.logout}</Button></> : data.account_exists && !session.me ? <><p className="muted-copy">{t.invite.existing}</p><Link className="button button-primary" to="/login" state={{ from: `/convite?token=${encodeURIComponent(token)}` }}>{t.invite.login}</Link></> : <form className="form-stack" onSubmit={submit}><MutationNotice error={accept.error} />{accept.error instanceof ApiError && accept.error.code === 'login_required' && <Link className="button button-secondary" to="/login" state={{ from: `/convite?token=${encodeURIComponent(token)}` }}>{t.invite.login}</Link>}{!data.account_exists && <><Field label={t.invite.name} name="name" value={name} onChange={(e) => setName(e.target.value)} error={fieldError(accept.error, 'name')} minLength={2} maxLength={120} required /><Field label={t.common.password} name="password" type="password" autoComplete="new-password" value={password} onChange={(e) => setPassword(e.target.value)} error={fieldError(accept.error, 'password')} minLength={8} required /><Field label={t.common.confirmPassword} name="password_confirmation" type="password" autoComplete="new-password" value={confirmation} onChange={(e) => setConfirmation(e.target.value)} error={fieldError(accept.error, 'password_confirmation')} required /><label className="check-label terms-check"><input type="checkbox" checked={terms} onChange={(e) => setTerms(e.target.checked)} required /><span>{t.auth.termsBefore} <a href="/termos" target="_blank" rel="noopener noreferrer">{t.auth.termsLink}</a> {t.auth.termsMiddle} <a href="/privacidade" target="_blank" rel="noopener noreferrer">{t.auth.privacyLink}</a>.</span></label>{fieldError(accept.error, 'terms_accepted') && <p className="field-error">{fieldError(accept.error, 'terms_accepted')}</p>}</>}<Button type="submit" busy={accept.isPending}>{data.account_exists ? t.invite.accept : t.invite.createAccount}</Button></form>}</>}<Link className="back-link" to="/login"><ArrowLeft size={16} />{t.auth.goLogin}</Link></div></div>
}
