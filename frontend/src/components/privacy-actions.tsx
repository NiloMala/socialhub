import { useState, type FormEvent } from 'react'
import { useMutation } from '@tanstack/react-query'
import { useNavigate } from 'react-router-dom'
import { Download, Trash2 } from 'lucide-react'
import { api } from '../lib/api'
import { fieldError, useRetryCooldown } from '../lib/form'
import { useSession } from '../lib/session'
import { t } from '../i18n/pt-BR'
import { Dialog, MutationNotice } from './data'
import { Alert, Button, Card, Field } from './ui'

function downloadJson(data: unknown) {
  const url = URL.createObjectURL(new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' }))
  const link = document.createElement('a')
  link.href = url
  link.download = 'meus-dados.json'
  document.body.append(link)
  link.click()
  link.remove()
  setTimeout(() => URL.revokeObjectURL(url), 60_000)
}

export function AccountPrivacy() {
  const session = useSession()
  const navigate = useNavigate()
  const [exportPassword, setExportPassword] = useState('')
  const [deletePassword, setDeletePassword] = useState('')
  const [open, setOpen] = useState(false)
  const [confirmed, setConfirmed] = useState(false)
  const exportData = useMutation({ mutationFn: api.exportMe, onSuccess: (response) => { downloadJson(response.data); setExportPassword('') } })
  const remove = useMutation({ mutationFn: api.deleteMe, onSuccess: () => { session.clear(); navigate('/login', { replace: true }) } })
  const exportCooldown = useRetryCooldown(exportData.error)
  const deleteCooldown = useRetryCooldown(remove.error)
  function submitExport(event: FormEvent) { event.preventDefault(); exportData.mutate(exportPassword) }
  function submitDelete(event: FormEvent) { event.preventDefault(); if (confirmed) remove.mutate(deletePassword) }
  function close() { setOpen(false); setDeletePassword(''); setConfirmed(false); remove.reset() }
  return <Card className="settings-card privacy-card"><div className="section-heading"><h2>{t.privacy.myData}</h2><p>{t.privacy.myDataText}</p></div><form className="form-stack" onSubmit={submitExport}><MutationNotice error={exportData.error} /><Field label={t.privacy.password} name="export-password" type="password" autoComplete="current-password" value={exportPassword} onChange={(event) => setExportPassword(event.target.value)} error={fieldError(exportData.error, 'password')} required /><Button type="submit" variant="secondary" busy={exportData.isPending} disabled={exportCooldown > 0}><Download size={16} />{t.privacy.export}</Button></form><div className="privacy-danger"><h3>{t.privacy.deleteAccount}</h3><p>{t.privacy.deleteAccountText}</p><Button variant="danger" onClick={() => setOpen(true)}><Trash2 size={16} />{t.privacy.deleteAccount}</Button></div><Dialog open={open} title={t.privacy.deleteAccount} onClose={close}><form className="form-stack" onSubmit={submitDelete}><Alert>{t.privacy.deleteWarning}</Alert><MutationNotice error={remove.error} /><Field label={t.privacy.password} name="password" type="password" autoComplete="current-password" value={deletePassword} onChange={(event) => setDeletePassword(event.target.value)} error={fieldError(remove.error, 'password')} required /><label className="check-label"><input type="checkbox" checked={confirmed} onChange={(event) => setConfirmed(event.target.checked)} />{t.privacy.confirmPermanent}</label><div className="dialog-actions in-form"><Button type="button" variant="secondary" onClick={close}>{t.common.cancel}</Button><Button type="submit" variant="danger" busy={remove.isPending} disabled={!confirmed || deleteCooldown > 0}>{t.common.confirmDelete}</Button></div></form></Dialog></Card>
}

export function OrganizationPrivacy({ organizationId, organizationName }: { organizationId: string; organizationName: string }) {
  const session = useSession()
  const navigate = useNavigate()
  const [open, setOpen] = useState(false)
  const [name, setName] = useState('')
  const [password, setPassword] = useState('')
  const [confirmed, setConfirmed] = useState(false)
  const remove = useMutation({ mutationFn: () => api.deleteOrganization(organizationId, { name, password }), onSuccess: async () => {
    const fresh = await session.refreshMe()
    if (!fresh?.organizations.length) navigate('/organizacoes/nova', { replace: true })
    else { session.selectOrganization(fresh.organizations[0].id); navigate('/painel', { replace: true }) }
  } })
  const cooldown = useRetryCooldown(remove.error)
  function submit(event: FormEvent) { event.preventDefault(); if (confirmed && name === organizationName) remove.mutate() }
  function close() { setOpen(false); setName(''); setPassword(''); setConfirmed(false); remove.reset() }
  return <Card className="settings-card privacy-card"><div className="section-heading"><h2>{t.privacy.dangerZone}</h2><p>{t.privacy.deleteOrganizationText}</p></div><Button variant="danger" onClick={() => setOpen(true)}><Trash2 size={16} />{t.privacy.deleteOrganization}</Button><Dialog open={open} title={t.privacy.deleteOrganization} onClose={close}><form className="form-stack" onSubmit={submit}><Alert>{t.privacy.deleteWarning}</Alert><MutationNotice error={remove.error} /><Field label={t.privacy.organizationName} name="name" value={name} onChange={(event) => setName(event.target.value)} error={fieldError(remove.error, 'name')} required /><Field label={t.privacy.password} name="password" type="password" autoComplete="current-password" value={password} onChange={(event) => setPassword(event.target.value)} error={fieldError(remove.error, 'password')} required /><label className="check-label"><input type="checkbox" checked={confirmed} onChange={(event) => setConfirmed(event.target.checked)} />{t.privacy.confirmPermanent}</label><div className="dialog-actions in-form"><Button type="button" variant="secondary" onClick={close}>{t.common.cancel}</Button><Button type="submit" variant="danger" busy={remove.isPending} disabled={!confirmed || name !== organizationName || cooldown > 0}>{t.common.confirmDelete}</Button></div></form></Dialog></Card>
}
