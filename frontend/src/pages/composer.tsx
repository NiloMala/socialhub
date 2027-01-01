import { PostWhatsApp } from '../components/post-whatsapp'
import { WhatsAppTracking } from '../components/whatsapp-tracking'
import { AdaptNetworks } from '../components/adapt-networks'
import { ApprovalLink } from '../components/approval-link'
import { CopyCaption } from '../components/copy-caption'
import { accountLabel } from '../lib/account-label'
import { useEffect, useMemo, useRef, useState, type FormEvent } from 'react'
import { Link, useLocation, useNavigate, useParams } from 'react-router-dom'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { ArrowLeft, CalendarDays, Copy, ExternalLink, Plus, Send, Trash2 } from 'lucide-react'
import { fieldError } from '../lib/form'
import { allBrands, allConnectedAccounts, modules, type Scope } from '../lib/modules'
import { operations } from '../lib/operations'
import { useSession } from '../lib/session'
import type { ApiData, Post, PostInput, PostStatus } from '../lib/types'
import { t } from '../i18n/pt-BR'
import { ProviderIcon } from '../components/brand-icons'
import { DataState, Dialog, MutationNotice } from '../components/data'
import { MediaPicker } from '../components/media-picker'
import { postStatusClass, postStatusLabels } from './posts'
import { Alert, Button, Card, Field } from '../components/ui'

const emptyPost: PostInput = { format: 'feed', brand_id: null, title: null, text: '', whatsapp: null, link: null, utm: null, media_ids: [], targets: [] }
const editableStatuses: PostStatus[] = ['draft', 'pending_approval', 'approved', 'cancelled', 'failed']
function linkWithUtm(link: string | null, utm: PostInput['utm']) { if (!link) return ''; try { const url = new URL(link); if (utm?.source) url.searchParams.set('utm_source', utm.source); if (utm?.medium) url.searchParams.set('utm_medium', utm.medium); if (utm?.campaign) url.searchParams.set('utm_campaign', utm.campaign); return url.toString() } catch { return link } }
function graphemes(value: string) { return [...new Intl.Segmenter('pt-BR', { granularity: 'grapheme' }).segment(value)].length }
function zonedLocalToUtc(value: string, timezone: string) { const match = value.match(/^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})$/); if (!match) return ''; const desired = Date.UTC(Number(match[1]), Number(match[2]) - 1, Number(match[3]), Number(match[4]), Number(match[5])); let guess = desired; for (let i = 0; i < 3; i++) { const parts = Object.fromEntries(new Intl.DateTimeFormat('en-US', { timeZone: timezone, year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).formatToParts(new Date(guess)).map((part) => [part.type, part.value])); const actual = Date.UTC(Number(parts.year), Number(parts.month) - 1, Number(parts.day), Number(parts.hour), Number(parts.minute)); guess += desired - actual } return new Date(guess).toISOString() }
function postToInput(post: Post): PostInput { return { format: post.format, brand_id: post.brand_id, title: post.title, text: post.text, whatsapp: post.whatsapp ?? null, link: post.link, utm: post.utm, media_ids: post.media.map((item) => item.id), targets: post.targets.map((item) => ({ account_id: item.account_id, text: item.text })) } }

type ActionName = 'save' | 'submit' | 'approve' | 'reject' | 'publish' | 'schedule' | 'cancel' | 'retry' | 'duplicate' | 'delete'
export function ComposerPage() {
  const { id } = useParams()
  const isNew = !id
  const navigate = useNavigate()
  const location = useLocation()
  const session = useSession()
  const scope: Scope = { organizationId: session.organization?.id ?? '', workspaceId: session.workspace?.id }
  const queryClient = useQueryClient()
  const [form, setForm] = useState<PostInput>(() => ({ ...emptyPost, text: (location.state as { draftText?: string } | null)?.draftText ?? '' }))
  const [original, setOriginal] = useState<PostInput>(emptyPost)
  const [mediaOpen, setMediaOpen] = useState(false)
  const [pinterestImageId, setPinterestImageId] = useState<string | null>(null)
  const [pendingAction, setPendingAction] = useState<ActionName | null>(null)
  const [comment, setComment] = useState('')
  const [scheduleAt, setScheduleAt] = useState('')
  const [success, setSuccess] = useState('')
  const pollStart = useRef(0)
  const postQuery = useQuery({ queryKey: ['post', scope.organizationId, scope.workspaceId, id], queryFn: () => operations.post(scope, id!), enabled: Boolean(id && scope.workspaceId && session.can('posts.view')), refetchInterval: (query) => { const status = (query.state.data as ApiData<Post> | undefined)?.data.status; return (status === 'queued' || status === 'processing') && pollStart.current > 0 && Date.now() - pollStart.current < 120_000 ? 3000 : false } })
  const validation = useQuery({ queryKey: ['post-validation', scope.organizationId, scope.workspaceId, id], queryFn: () => operations.validation(scope, id!), enabled: Boolean(id && scope.workspaceId && session.can('posts.view')) })
  const events = useQuery({ queryKey: ['post-events', scope.organizationId, scope.workspaceId, id], queryFn: () => operations.postEvents(scope, id!), enabled: Boolean(id && scope.workspaceId && session.can('posts.view')) })
  const accounts = useQuery({ queryKey: ['all-connected-accounts', scope.organizationId, scope.workspaceId], queryFn: () => allConnectedAccounts(scope), enabled: Boolean(scope.workspaceId && session.can('accounts.view')) })
  const brands = useQuery({ queryKey: ['all-brands', scope.organizationId, scope.workspaceId], queryFn: () => allBrands(scope), enabled: Boolean(scope.workspaceId && session.can('brands.view')) })
  const brandKit = useQuery({
    queryKey: ['brand-kit', scope.organizationId, scope.workspaceId, form.brand_id],
    queryFn: () => modules.brandKit(scope, form.brand_id!),
    enabled: Boolean(form.whatsapp && form.brand_id && scope.workspaceId && session.can('brands.view')),
  })
  const templates = useQuery({ queryKey: ['templates', scope.organizationId, scope.workspaceId], queryFn: () => operations.templates(scope), enabled: Boolean(scope.workspaceId && session.can('posts.view')) })
  useEffect(() => { if (postQuery.data?.data) { const next = postToInput(postQuery.data.data); setForm(next); setOriginal(next) } }, [postQuery.data])
  useEffect(() => { const status = postQuery.data?.data.status; if (status === 'queued' || status === 'processing') { if (!pollStart.current) pollStart.current = Date.now() } else pollStart.current = 0 }, [postQuery.data?.data.status])
  const formRef = useRef<HTMLFormElement>(null)
  const savedId = useRef<string | undefined>(undefined)
  const scopeKey = [scope.organizationId, scope.workspaceId]
  const action = useMutation({
    mutationFn: async (name: ActionName) => {
      let key = id ?? savedId.current
      if (['save', 'publish', 'schedule', 'submit'].includes(name) && (!key || dirty)) {
        const saved = await persistDraft(key)
        key = saved.data.id
        savedId.current = key
        queryClient.setQueryData(['post', ...scopeKey, key], saved)
        const next = postToInput(saved.data)
        setOriginal(next)
        setForm(next)
      }
      if (!key) throw new Error(t.common.unavailable)
      switch (name) {
        case 'save': return
        case 'submit': return operations.submitPost(scope, key)
        case 'approve': return operations.approvePost(scope, key)
        case 'reject': return operations.rejectPost(scope, key, comment)
        case 'publish': return operations.publishPost(scope, key)
        case 'schedule': return operations.schedulePost(scope, key, scheduledUtc)
        case 'cancel': return operations.cancelPost(scope, key)
        case 'retry': return operations.retryPost(scope, key)
        case 'duplicate': return operations.duplicatePost(scope, key)
        case 'delete': return operations.deletePost(scope, key)
      }
    },
    onSuccess: (result, name) => {
      setComment('')
      const messages: Record<ActionName, string> = {
        save: isNew ? t.posts.created : t.posts.saved,
        submit: t.posts.submitted, approve: t.posts.approvedDone, reject: t.posts.rejected,
        publish: t.posts.publishedQueued, schedule: t.posts.scheduledDone, cancel: t.posts.cancelledDone,
        retry: t.posts.retried, duplicate: t.posts.duplicated, delete: t.posts.delete,
      }
      setSuccess(messages[name])
      if (name === 'delete') navigate('/publicacoes', { replace: true })
      else if (name === 'duplicate' && result) navigate(`/publicacoes/${result.data.id}`)
      else if (result) queryClient.setQueryData(['post', ...scopeKey, result.data.id], result)
    },
    onSettled: async (_, error, name) => {
      const key = savedId.current ?? id
      if (error && !savedId.current) return
      savedId.current = undefined
      setPendingAction(null)
      if (isNew && key) navigate(`/publicacoes/${key}`, { replace: true })
      const lists = ['posts', 'calendar'].map((resource) =>
        queryClient.invalidateQueries({ queryKey: [resource, ...scopeKey] }))
      if (key && name !== 'delete' && name !== 'duplicate') {
        for (const resource of ['post', 'post-events', 'post-validation']) {
          lists.push(queryClient.invalidateQueries({ queryKey: [resource, ...scopeKey, key] }))
        }
      }
      await Promise.all(lists)
    },
  })
  const post = postQuery.data?.data
  const targetProvider = (accountId: string) => accounts.data?.find((item) => item.id === accountId)?.provider ?? post?.targets.find((item) => item.account_id === accountId)?.account.provider
  const hasPinterestTarget = form.targets.some((target) => targetProvider(target.account_id) === 'pinterest')
  const canEdit = session.can('posts.create') && (isNew || Boolean(post && editableStatuses.includes(post.status)))
  const canPublish = session.can('posts.publish')
  const dirty = JSON.stringify(form) !== JSON.stringify(original)
  const whatsappEnabled = Boolean(form.whatsapp)
  const whatsappNumber = brandKit.data?.data.whatsapp_number ?? null
  const whatsappReady = Boolean(form.brand_id && whatsappNumber && !brandKit.isError && !brandKit.isFetching)
  const whatsappBlocked = whatsappEnabled && (!form.brand_id || (session.can('brands.view') && !whatsappReady))
  const previewLink = whatsappEnabled ? '' : linkWithUtm(form.link, form.utm)
  const activeTarget = form.targets[0]
  const previewText = activeTarget?.text ?? form.text
  const fullPreview = previewLink && !previewText.includes(previewLink) ? `${previewText}\n${previewLink}` : previewText
  const characterCount = useMemo(() => graphemes(fullPreview) + (whatsappEnabled ? 40 : 0), [fullPreview, whatsappEnabled])
  const activeProvider = activeTarget ? targetProvider(activeTarget.account_id) : undefined
  const characterLimit = activeProvider === 'telegram' ? (form.media_ids.length ? 1024 : 4096) : activeProvider === 'instagram' ? 2200 : activeProvider === 'linkedin' ? 3000 : activeProvider === 'threads' ? 500 : activeProvider === 'youtube' ? 5000 : activeProvider === 'pinterest' ? 800 : activeProvider === 'facebook' ? Infinity : 300
  const pinterestCounts = form.targets.filter((target) => targetProvider(target.account_id) === 'pinterest').map((target) => { const text = target.text ?? form.text; return graphemes(previewLink && !text.includes(previewLink) ? `${text}\n${previewLink}` : text) + (whatsappEnabled ? 40 : 0) })
  const pinterestCount = Math.max(0, ...pinterestCounts)
  const pinterestPickerIds = form.media_ids.filter((mediaId) => mediaId === pinterestImageId || post?.media.some((item) => item.id === mediaId && item.kind === 'image')).slice(0, 1)
  const pinterestMediaInvalid = hasPinterestTarget && (form.media_ids.length !== 1 || pinterestPickerIds.length !== 1)
  function setField<K extends keyof PostInput>(key: K, value: PostInput[K]) { setForm((current) => ({ ...current, [key]: value })) }
  function toggleAccount(accountId: string) { setForm((current) => ({ ...current, targets: current.targets.some((item) => item.account_id === accountId) ? current.targets.filter((item) => item.account_id !== accountId) : [...current.targets, { account_id: accountId, text: null }] })) }
  const showPublish = canPublish && (isNew || Boolean(post && ['draft', 'approved', 'scheduled', 'cancelled', 'failed'].includes(post.status)))
  const timezone = session.me?.user.timezone ?? 'America/Sao_Paulo'
  const scheduledUtc = zonedLocalToUtc(scheduleAt, timezone)
  const [now, setNow] = useState(Date.now)
  useEffect(() => {
    if (!scheduledUtc) return
    const delay = Date.parse(scheduledUtc) - Date.now()
    if (delay <= 0) return
    const timer = window.setTimeout(() => setNow(Date.now()), Math.min(delay + 1, 2_147_483_647))
    return () => window.clearTimeout(timer)
  }, [scheduledUtc, now])
  const dateError = !scheduleAt ? 'Escolha a data e a hora.' :
    !scheduledUtc || Date.parse(scheduledUtc) <= now ? 'Escolha uma data e hora no futuro.' : ''
  const missingAccount = !form.targets.length
  const missingContent = !form.media_ids.length && !form.text.trim() && !form.targets.some((item) => item.text?.trim())
  const blocked = missingAccount || missingContent || whatsappBlocked
  const busy = action.isPending

  async function persistDraft(key?: string) {
    if (!key) return operations.createPost(scope, form)
    const changes: Partial<PostInput> = {}
    for (const field of Object.keys(form) as (keyof PostInput)[]) {
      if (JSON.stringify(form[field]) !== JSON.stringify(original[field])) {
        Object.assign(changes, { [field]: form[field] })
      }
    }
    return operations.updatePost(scope, key, changes)
  }

  function saveSubmit(event: FormEvent) {
    event.preventDefault()
    if (canEdit && !missingAccount && (isNew || dirty)) runAction('save')
  }

  function runAction(name: ActionName) {
    if (busy) return
    if (name === 'schedule' && !(Date.parse(scheduledUtc) > Date.now())) {
      setNow(Date.now())
      return
    }
    if (['publish', 'schedule', 'approve', 'retry'].includes(name) && whatsappBlocked) return
    if (['publish', 'schedule', 'submit', 'save'].includes(name) && !formRef.current?.reportValidity()) return
    setSuccess('')
    action.reset()
    if (['publish', 'reject', 'delete'].includes(name)) setPendingAction(name)
    else action.mutate(name)
  }

  const actions = (canEdit || showPublish) && (
    <div className="kit-section">
      <div className="section-heading"><h2>Ações da publicação</h2></div>
      <div className="post-actions" aria-live="polite">
        {showPublish && <>
          <Field label={`${t.posts.scheduleAt} (${timezone})`} name="schedule_at" type="datetime-local"
            style={{ minWidth: 0, maxWidth: '100%' }} value={scheduleAt} disabled={busy}
            onChange={(event) => { setNow(Date.now()); setScheduleAt(event.target.value) }}
            error={scheduleAt ? dateError : undefined} hint={!scheduleAt ? dateError : undefined} />
          <Button type="button" disabled={busy || blocked || !!dateError} onClick={() => runAction('schedule')}>
            <CalendarDays size={15} />{t.posts.schedule}
          </Button>
          <Button type="button" variant="secondary" disabled={busy || blocked} onClick={() => runAction('publish')}>
            <Send size={15} />{t.posts.publish}
          </Button>
        </>}
        {canEdit && <Button type="button" variant={showPublish ? 'secondary' : 'primary'}
          disabled={busy || missingAccount || missingContent} onClick={() => runAction('submit')}>
          <Send size={15} />{t.posts.submit}
        </Button>}
        {missingContent && <p className="field-hint">Para enviar, adicione texto ou mídia.</p>}
        {canEdit && <Button type="submit" variant="secondary" disabled={busy || missingAccount || (!isNew && !dirty)}>
          {t.posts.saveDraft}
        </Button>}
        {missingAccount && <p className="field-hint">Selecione uma conta de destino.</p>}
        {canEdit && !isNew && !dirty && <p className="field-hint">Nenhuma alteração para salvar.</p>}
        {busy && <p className="field-hint">Aguarde a conclusão da ação.</p>}
        {!pendingAction && <MutationNotice error={action.error} />}
      </div>
    </div>
  )

  const canReview = session.can('posts.approve') && post?.status === 'pending_approval'
  const canCancel = canPublish && (post?.status === 'scheduled' || post?.status === 'queued')
  const canRetry = canPublish && (post?.status === 'failed' || post?.status === 'partially_published')
  const canDuplicate = session.can('posts.create')
  const otherActions = post && (canReview || canCancel || canRetry || canDuplicate || canEdit) && (
    <Card className="settings-card action-card">
      <div className="section-heading"><h2>{t.common.continue}</h2></div>
      <fieldset className="post-actions" disabled={busy} style={{ border: 0, padding: 0, margin: 0, minWidth: 0 }}>
        {canReview && <>
          <Button disabled={whatsappBlocked} onClick={() => runAction('approve')}>{t.posts.approve}</Button>
          <Button variant="secondary" onClick={() => runAction('reject')}>{t.posts.reject}</Button>
        </>}
        {post && session.can('posts.approve') && (post.status === 'draft' || post.status === 'pending_approval') &&
          <ApprovalLink scope={scope} postId={post.id} dirty={dirty} canSchedule={canPublish} onCreated={() => queryClient.invalidateQueries({ predicate: (query) => String(query.queryKey[0]).startsWith('post') })} />}
        {canCancel && <Button variant="secondary" onClick={() => runAction('cancel')}>{t.posts.cancel}</Button>}
        {canRetry && <Button variant="secondary" disabled={whatsappBlocked} onClick={() => runAction('retry')}>{t.posts.retry}</Button>}
        {canDuplicate && <Button variant="secondary" onClick={() => runAction('duplicate')}><Copy size={15} />{t.posts.duplicate}</Button>}
        {canEdit && <Button variant="danger" onClick={() => runAction('delete')}><Trash2 size={15} />{t.posts.delete}</Button>}
      </fieldset>
    </Card>
  )
  if (!session.can('posts.view') && !isNew) return <div className="state-card"><h1>{t.common.noPermission}</h1></div>
  if (isNew && !session.can('posts.create')) return <div className="state-card"><h1>{t.common.noPermission}</h1></div>
  if (!scope.workspaceId) return <div className="state-card"><h1>{t.workspaces.noAccess}</h1></div>
  return <><Link className="back-link page-back" to="/publicacoes"><ArrowLeft size={16} />{t.posts.title}</Link><DataState loading={!isNew && postQuery.isPending} error={!isNew && postQuery.error} empty={!isNew && !post} emptyTitle={t.common.unavailable} onRetry={() => postQuery.refetch()}><div className="page-header"><div><h1>{isNew ? t.posts.create : post?.title || t.posts.edit}</h1><p>{post ? postStatusLabels[post.status] : t.posts.draft}{post?.agent_name && <span className="agent-pill">Criado por {post.agent_name}</span>}</p></div>{post && <span className={`status-pill ${postStatusClass(post.status)}`}>{postStatusLabels[post.status]}</span>}</div>{success && <div className="page-flash"><Alert tone="success">{success}</Alert></div>}{!actions && !pendingAction && <MutationNotice error={action.error} />}{post && (post.status === 'queued' || post.status === 'processing') && pollStart.current > 0 && Date.now() - pollStart.current >= 120_000 && <Alert tone="info">{t.posts.stillProcessing}</Alert>}
    <div className="composer-grid"><div className="composer-main"><Card className="settings-card"><div className="section-heading"><h2>{t.posts.edit}</h2></div><form className="form-stack" ref={formRef} onSubmit={saveSubmit}><fieldset className="form-stack" disabled={busy} style={{ minWidth: 0, padding: 0, border: 0, margin: 0 }}><Field label={t.posts.titleField} name="title" value={form.title ?? ''} onChange={(e) => setField('title', e.target.value || null)} hint={t.posts.titleHint} error={fieldError(action.error, 'title')} disabled={!canEdit} /><div className="field"><label htmlFor="post-brand">{t.accounts.brand}</label><select id="post-brand" value={form.brand_id ?? ''} onChange={(e) => setField('brand_id', e.target.value || null)} disabled={!canEdit}><option value="">{t.accounts.noBrand}</option>{brands.data?.map((brand) => <option key={brand.id} value={brand.id}>{brand.name}</option>)}</select>{fieldError(action.error, 'brand_id') && <p className="field-error">{fieldError(action.error, 'brand_id')}</p>}</div><div className="field"><label htmlFor="post-template">{t.posts.useTemplate}</label><select id="post-template" defaultValue="" disabled={!canEdit} onChange={(e) => { const template = templates.data?.data.find((item) => item.id === e.target.value); if (template) setField('text', template.text) }}><option value="">{t.posts.noTemplate}</option>{templates.data?.data.map((template) => <option key={template.id} value={template.id}>{template.name}</option>)}</select></div><div className="field"><label htmlFor="post-format">{t.posts.format}</label><select id="post-format" value={form.format} onChange={(e) => setField('format', e.target.value as PostInput['format'])} disabled={!canEdit}><option value="feed">{t.posts.formatFeed}</option><option value="story">{t.posts.formatStory}</option></select>{form.format === 'story' && <p className="field-hint">{t.posts.storyHint}</p>}</div><div className="field"><label htmlFor="post-text">{t.posts.text}</label><textarea id="post-text" value={form.text} onChange={(e) => setField('text', e.target.value)} disabled={!canEdit} />{fieldError(action.error, 'text') && <p className="field-error">{fieldError(action.error, 'text')}</p>}{hasPinterestTarget && <><p className="field-hint">{t.posts.pinterestTextHint}</p><p className={pinterestCount > 800 ? 'field-error' : 'field-hint'}>{t.posts.pinterestCount}: {pinterestCount} / 800</p></>}</div><div className="target-selector"><h3>{t.posts.target}</h3>{accounts.data?.length ? accounts.data.map((account) => <label className="check-label account-check" key={account.id}><input type="checkbox" checked={form.targets.some((target) => target.account_id === account.id)} onChange={() => toggleAccount(account.id)} disabled={!canEdit} /><ProviderIcon provider={account.provider} size={14} />{accountLabel(account)}</label>) : <p className="muted-copy">{t.posts.noAccounts} <Link to="/contas">{t.accounts.connect}</Link></p>}{fieldError(action.error, 'targets') && <p className="field-error">{fieldError(action.error, 'targets')}</p>}</div>{form.targets.map((target, index) => <div className="field" key={target.account_id}><label htmlFor={`target-${target.account_id}`}>{t.posts.variation}: {accountLabel(accounts.data?.find((item) => item.id === target.account_id) ?? post?.targets.find((item) => item.account_id === target.account_id)?.account)}</label><textarea id={`target-${target.account_id}`} value={target.text ?? ''} onChange={(e) => setField('targets', form.targets.map((item) => item.account_id === target.account_id ? { ...item, text: e.target.value || null } : item))} disabled={!canEdit} placeholder={t.posts.text} />{fieldError(action.error, `targets.${index}.text`) && <p className="field-error">{fieldError(action.error, `targets.${index}.text`)}</p>}</div>)}<div className="kit-section"><div className="kit-section-head"><h3>{t.posts.media}</h3>{canEdit && session.can('media.view') && <Button type="button" variant="secondary" onClick={() => setMediaOpen(true)}><Plus size={15} />{t.brands.chooseMedia}</Button>}</div><div className="post-media-list">{post?.media.filter((item) => form.media_ids.includes(item.id)).map((item) => item.kind === 'video' ? <video key={item.id} src={item.url} preload="metadata" muted controls /> : <img key={item.id} src={item.thumbnail_url || item.url} alt={item.alt_text || item.name} />)}{form.media_ids.some((mediaId) => !post?.media.some((item) => item.id === mediaId)) && <span>{t.media.selected}: {form.media_ids.length}</span>}</div>{hasPinterestTarget && <p className={pinterestMediaInvalid ? 'field-error' : 'field-hint'}>{t.posts.pinterestMediaHint}</p>}{canEdit && form.media_ids.length > 0 && <button type="button" className="text-button" onClick={() => setField('media_ids', [])}>{t.brands.removeMedia}</button>}</div><PostWhatsApp form={form} onChange={setForm} disabled={!canEdit} error={action.error}
  number={whatsappNumber} loading={brandKit.isPending} kitError={brandKit.error} retry={() => void brandKit.refetch()} canViewKit={session.can('brands.view')}
  networks={Array.from(new Set(form.targets.map((target) => targetProvider(target.account_id)).filter((provider) => provider === 'instagram' || provider === 'tiktok'))).map((provider) => provider === 'instagram' ? 'Instagram' : 'TikTok')} /><Field label={t.posts.link} name="link" type="url" value={form.link ?? ''} onChange={(e) => setField('link', e.target.value || null)} error={fieldError(action.error, 'link')} disabled={!canEdit || whatsappEnabled} /><div className="kit-section"><h3>{t.posts.utm}</h3><div className="form-grid utm-grid"><Field label={t.posts.source} name="utm.source" value={form.utm?.source ?? ''} onChange={(e) => setField('utm', { ...form.utm, source: e.target.value })} disabled={!canEdit || whatsappEnabled} /><Field label={t.posts.medium} name="utm.medium" value={form.utm?.medium ?? ''} onChange={(e) => setField('utm', { ...form.utm, medium: e.target.value })} disabled={!canEdit || whatsappEnabled} /><Field label={t.posts.campaign} name="utm.campaign" value={form.utm?.campaign ?? ''} onChange={(e) => setField('utm', { ...form.utm, campaign: e.target.value })} disabled={!canEdit || whatsappEnabled} /></div></div></fieldset>{actions}</form></Card>{post && <Card className="settings-card"><div className="section-heading"><h2>{t.posts.validation}</h2></div><DataState loading={validation.isPending} error={validation.error} empty={!validation.data?.data.length} emptyTitle={t.common.unavailable} onRetry={() => validation.refetch()}><div className="validation-list">{validation.data?.data.map((item) => <div className="validation-row" key={item.target_id}><strong>{accountLabel(post.targets.find((target) => target.id === item.target_id)?.account) || item.account_id}</strong>{item.errors.map((message, index) => <Alert key={`e-${index}`}>{message}</Alert>)}{item.warnings.map((message, index) => <Alert key={`w-${index}`} tone="info">{message}</Alert>)}{!item.errors.length && !item.warnings.length && <span className="status-pill status-active">{t.accounts.supported}</span>}</div>)}</div></DataState></Card>}{post && <Card className="settings-card"><div className="section-heading"><h2>{t.posts.events}</h2></div><DataState loading={events.isPending} error={events.error} empty={!events.data?.data.length} emptyTitle={t.dashboardReal.noActivity} onRetry={() => events.refetch()}><div className="event-list">{events.data?.data.map((event) => <div className="event-row" key={event.id}><strong>{event.type}</strong><span>{event.message}</span><small>{new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short', timeZone: session.me?.user.timezone }).format(new Date(event.created_at))}</small></div>)}</div></DataState></Card>}</div><aside className="composer-side"><Card className="settings-card preview-card"><div className="section-heading"><h2>{t.posts.preview}</h2></div><div className="preview-account">{activeTarget ? accountLabel(accounts.data?.find((item) => item.id === activeTarget.account_id) ?? post?.targets.find((item) => item.account_id === activeTarget.account_id)?.account) : t.posts.selectAccount}</div><div className="preview-text">{fullPreview || t.posts.text}{whatsappEnabled && <><br /><span className="whatsapp-preview-link">[Link para o WhatsApp · 40 caracteres]</span></>}</div><div className="preview-counter">{characterCount} {t.posts.characters}{activeTarget && Number.isFinite(characterLimit) && <span className={characterCount > characterLimit ? 'over-limit' : ''}> / {characterLimit}</span>}</div>{post && canEdit && form.targets.length > 1 && <AdaptNetworks postId={post.id} disabled={dirty} />}{form.targets.filter((target) => targetProvider(target.account_id) === 'tiktok').slice(0, 1).map((target) => { const text = target.text ?? form.text; return <CopyCaption key={target.account_id} text={previewLink && !text.includes(previewLink) ? `${text}\n${previewLink}` : text} /> })}{whatsappEnabled && <p className="field-hint">A contagem inclui 40 caracteres para o link. Instagram e TikTok recebem apenas a legenda.</p>}{post?.targets.map((target) => <div className="target-status" key={target.id}><span>{accountLabel(target.account)}</span><span className={`status-pill ${postStatusClass(target.status)}`}>{postStatusLabels[target.status]}</span>{target.tracking && <WhatsAppTracking tracking={target.tracking} />}{target.error_message && <p className="field-error">{target.error_message}</p>}{target.error_code && target.status === 'queued' && <p className="muted-copy">{t.posts.automaticRetry}</p>}{target.external_url && <a href={target.external_url} target="_blank" rel="noopener noreferrer"><ExternalLink size={14} />{t.posts.external}</a>}</div>)}</Card>{otherActions}</aside></div><MediaPicker open={mediaOpen} scope={scope} multiple={!hasPinterestTarget} videos={!hasPinterestTarget} requiredSelection={hasPinterestTarget} selectedIds={hasPinterestTarget ? pinterestPickerIds : form.media_ids} onSelect={(ids) => { setField('media_ids', ids); setPinterestImageId(hasPinterestTarget ? ids[0] ?? null : null) }} onClose={() => setMediaOpen(false)} /><Dialog open={pendingAction !== null} title={pendingAction === 'publish' ? t.posts.publish : pendingAction === 'reject' ? t.posts.reject : t.posts.delete} onClose={() => { if (!busy) setPendingAction(null) }}><div className="form-stack"><MutationNotice error={action.error} />{pendingAction === 'publish' && <p className="dialog-copy">{t.posts.publishText}</p>}{pendingAction === 'delete' && <p className="dialog-copy">{t.posts.deleteText}</p>}{pendingAction === 'reject' && <div className="field"><label htmlFor="reject-comment">{t.posts.rejectComment}</label><textarea id="reject-comment" value={comment} onChange={(e) => setComment(e.target.value)} required /></div>}<div className="dialog-actions in-form"><Button disabled={busy} variant="secondary" onClick={() => setPendingAction(null)}>{t.common.cancel}</Button><Button variant={pendingAction === 'delete' ? 'danger' : 'primary'} disabled={pendingAction === 'reject' && !comment.trim()} busy={action.isPending} onClick={() => { if (pendingAction && !busy) action.mutate(pendingAction) }}>{pendingAction === 'publish' ? t.posts.publish : pendingAction === 'reject' ? t.posts.reject : t.common.confirmDelete}</Button></div></div></Dialog></DataState></>
}
