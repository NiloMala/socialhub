import { ProviderIcon } from '../components/brand-icons'
import { accountLabel } from '../lib/account-label'
import { useRef, useState } from 'react'
import { Link } from 'react-router-dom'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { CalendarDays, ChevronLeft, ChevronRight } from 'lucide-react'
import { allBrands, allConnectedAccounts, type Scope } from '../lib/modules'
import { operations } from '../lib/operations'
import { useSession } from '../lib/session'
import type { Post, PostStatus } from '../lib/types'
import { t } from '../i18n/pt-BR'
import { DataState, Dialog, MutationNotice } from '../components/data'
import { postStatusClass, postStatusLabels } from './posts'
import { Alert, Button, Card, Field } from '../components/ui'

type View = 'month' | 'week' | 'day' | 'list' | 'kanban'
const viewLabels: Record<View, string> = { month: t.calendar.month, week: t.calendar.week, day: t.calendar.day, list: t.calendar.list, kanban: t.calendar.kanban }
function isoDay(date: Date) { return date.toISOString().slice(0, 10) }
function dateAt(value: string) { return new Date(`${value}T12:00:00Z`) }
function addDays(value: string, days: number) { const date = dateAt(value); date.setUTCDate(date.getUTCDate() + days); return isoDay(date) }
function addMonths(value: string, months: number) { const date = dateAt(value); date.setUTCDate(1); date.setUTCMonth(date.getUTCMonth() + months); return isoDay(date) }
function weekStart(value: string) { const date = dateAt(value); const day = (date.getUTCDay() + 6) % 7; return addDays(value, -day) }
function monthStart(value: string) { return value.slice(0, 7) + '-01' }
function monthEnd(value: string) { return addDays(addMonths(value, 1), -1) }
function formatDate(value: string, options: Intl.DateTimeFormatOptions = { dateStyle: 'long' }) { return new Intl.DateTimeFormat('pt-BR', { ...options, timeZone: 'UTC' }).format(dateAt(value)) }
function localDay(iso: string, timezone: string) { return new Intl.DateTimeFormat('en-CA', { year: 'numeric', month: '2-digit', day: '2-digit', timeZone: timezone }).format(new Date(iso)) }
function localTime(iso: string, timezone: string) { return new Intl.DateTimeFormat('en-GB', { hour: '2-digit', minute: '2-digit', hourCycle: 'h23', timeZone: timezone }).format(new Date(iso)) }
function zonedLocalToUtc(value: string, timezone: string) { const match = value.match(/^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})$/); if (!match) return ''; const desired = Date.UTC(Number(match[1]), Number(match[2]) - 1, Number(match[3]), Number(match[4]), Number(match[5])); let guess = desired; for (let i = 0; i < 3; i++) { const parts = Object.fromEntries(new Intl.DateTimeFormat('en-US', { timeZone: timezone, year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).formatToParts(new Date(guess)).map((part) => [part.type, part.value])); guess += desired - Date.UTC(Number(parts.year), Number(parts.month) - 1, Number(parts.day), Number(parts.hour), Number(parts.minute)) } return new Date(guess).toISOString() }

function CalendarPreview({ post, timezone, refresh, close, reschedule }: {
  post: Post
  timezone: string
  refresh: () => Promise<boolean>
  close: () => void
  reschedule?: () => void
}) {
  const retried = useRef(false)
  const [mediaFailed, setMediaFailed] = useState(false)
  async function reloadMedia() {
    if (retried.current) {
      setMediaFailed(true)
      return
    }
    retried.current = true
    if (!await refresh()) setMediaFailed(true)
  }
  const date = post.published_at || post.scheduled_at || post.created_at
  const formatted = new Intl.DateTimeFormat('pt-BR', {
    dateStyle: 'long', timeStyle: 'short', timeZone: timezone,
  }).format(new Date(date))

  return <Dialog open title={post.title || t.posts.preview} onClose={close}>
    <div className="calendar-preview">
      {post.media.map((asset) => (
        <div key={asset.url} className="calendar-preview-media">
          {asset.kind === 'video'
            ? <video controls playsInline preload="metadata" src={asset.url} poster={asset.thumbnail_url ?? undefined}
                aria-label={asset.alt_text || t.accounts.video} onError={reloadMedia} />
            : <img src={asset.url} alt={asset.alt_text || t.accounts.images} onError={reloadMedia} />}
        </div>
      ))}
      {mediaFailed && <p className="field-error">{t.calendar.mediaError}</p>}
      <div className="calendar-preview-meta">
        <time dateTime={date}>{formatted} ({timezone})</time>
        <span className={`status-pill ${postStatusClass(post.status)}`}>{postStatusLabels[post.status]}</span>
      </div>
      {post.text && <p>{post.text}</p>}
      {post.link && <a href={post.link} target="_blank" rel="noopener noreferrer">{post.link}</a>}
      {!post.targets.length && <p className="muted-copy">Sem destino: escolha as contas antes de agendar ou publicar.</p>}
      {post.targets.map((target) => (
        <article key={target.id}>
          <div className="calendar-preview-meta">
            <ProviderIcon provider={target.account.provider} />
            <strong>{target.account.provider} · {accountLabel(target.account)}</strong>
            <span className={`status-pill ${postStatusClass(target.status)}`}>{postStatusLabels[target.status]}</span>
          </div>
          {target.text && target.text !== post.text && <p>{target.text}</p>}
          {target.error_message && <p className="field-error">{target.error_message}</p>}
          {target.external_url && <a href={target.external_url} target="_blank" rel="noopener noreferrer">{t.calendar.viewPost}</a>}
        </article>
      ))}
      <div className="dialog-actions in-form">
        <Button variant="secondary" onClick={close}>{t.calendar.close}</Button>
        {reschedule && <Button variant="secondary" onClick={reschedule}>{t.calendar.reschedule}</Button>}
        <Link className="button button-primary" to={`/publicacoes/${post.id}`}>{t.calendar.openPost}</Link>
      </div>
    </div>
  </Dialog>
}

export function CalendarPage() {
  const session = useSession()
  const scope: Scope = { organizationId: session.organization?.id ?? '', workspaceId: session.workspace?.id }
  const queryClient = useQueryClient()
  const [view, setView] = useState<View>('month')
  const [focus, setFocus] = useState(() => isoDay(new Date()))
  const [brand, setBrand] = useState('')
  const [account, setAccount] = useState('')
  const [previewId, setPreviewId] = useState<string | null>(null)
  const [moving, setMoving] = useState<Post | null>(null)
  const [newTime, setNewTime] = useState('')
  const [success, setSuccess] = useState('')
  const timezone = session.me?.user.timezone ?? 'America/Sao_Paulo'
  const from = view === 'week' ? weekStart(focus) : view === 'day' ? focus : monthStart(focus)
  const to = view === 'week' ? addDays(from, 6) : view === 'day' ? focus : monthEnd(focus)
  const query = useQuery({ queryKey: ['calendar', scope.organizationId, scope.workspaceId, from, to], queryFn: () => operations.calendar(scope, from, to), enabled: Boolean(scope.workspaceId && session.can('posts.view')) })
  const brands = useQuery({ queryKey: ['all-brands', scope.organizationId, scope.workspaceId], queryFn: () => allBrands(scope), enabled: Boolean(scope.workspaceId && session.can('brands.view')) })
  const accounts = useQuery({ queryKey: ['all-connected-accounts', scope.organizationId, scope.workspaceId], queryFn: () => allConnectedAccounts(scope), enabled: Boolean(scope.workspaceId && session.can('accounts.view')) })
  const move = useMutation({ mutationFn: () => operations.schedulePost(scope, moving!.id, zonedLocalToUtc(newTime, timezone)), onSuccess: async () => { setSuccess(t.posts.scheduledDone); setMoving(null); await Promise.all([queryClient.invalidateQueries({ queryKey: ['calendar', scope.organizationId, scope.workspaceId] }), queryClient.invalidateQueries({ queryKey: ['posts', scope.organizationId, scope.workspaceId] })]) } })
  const posts = (query.data?.data ?? []).filter((post) => (!brand || post.brand_id === brand) && (!account || post.targets.some((target) => target.account_id === account)))
  const days = view === 'week' ? Array.from({ length: 7 }, (_, index) => addDays(from, index)) : view === 'day' ? [focus] : Array.from({ length: Number(monthEnd(focus).slice(-2)) }, (_, index) => addDays(from, index))
  const weekOffset = (dateAt(from).getUTCDay() + 6) % 7
  const heading = view === 'day' ? formatDate(focus) : view === 'week' ? `${formatDate(from, { day: '2-digit', month: 'short' })} – ${formatDate(to, { day: '2-digit', month: 'short', year: 'numeric' })}` : formatDate(from, { month: 'long', year: 'numeric' })
  function shift(delta: number) { setFocus((current) => view === 'day' ? addDays(current, delta) : view === 'week' ? addDays(current, 7 * delta) : addMonths(current, delta)) }
  function startMove(post: Post, day: string) { if (!session.can('posts.publish') || post.status !== 'scheduled' || !post.scheduled_at) return; setMoving(post); setNewTime(`${day}T${localTime(post.scheduled_at, timezone)}`) }
  function dropPost(event: React.DragEvent, day: string) { event.preventDefault(); const post = posts.find((item) => item.id === event.dataTransfer.getData('text/plain')); if (post) startMove(post, day) }
  const preview = posts.find((post) => post.id === previewId)
  const scheduledAt = preview?.scheduled_at
  function openPreview(event: React.MouseEvent<HTMLAnchorElement>, post: Post) {
    if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return
    event.preventDefault()
    if (!moving) setPreviewId(post.id)
  }
  function postCard(post: Post) { return <Link key={post.id} to={`/publicacoes/${post.id}`} className={`calendar-post calendar-${post.status}`} draggable={post.status === 'scheduled' && session.can('posts.publish')} onDragStart={(event) => event.dataTransfer.setData('text/plain', post.id)} aria-haspopup="dialog" onClick={(event) => openPreview(event, post)}><strong>{post.title || post.text || t.posts.draft}</strong><span>{post.scheduled_at ? localTime(post.scheduled_at, timezone) : post.published_at ? localTime(post.published_at, timezone) : ''}</span></Link> }
  if (!session.can('posts.view')) return <div className="state-card"><h1>{t.common.noPermission}</h1></div>
  if (!scope.workspaceId) return <div className="state-card"><h1>{t.workspaces.noAccess}</h1></div>
  return <><div className="page-header"><div><h1>{t.calendar.title}</h1><p>{t.calendar.subtitle}</p></div><Link className="button button-primary" to="/publicacoes/nova">{t.posts.create}</Link></div>{success && <div className="page-flash"><Alert tone="success">{success}</Alert></div>}<div className="calendar-toolbar"><div className="calendar-views">{(Object.keys(viewLabels) as View[]).map((value) => <button className={view === value ? 'active' : ''} key={value} onClick={() => setView(value)}>{viewLabels[value]}</button>)}</div><div className="calendar-nav"><Button variant="secondary" onClick={() => setFocus(isoDay(new Date()))}>{t.calendar.today}</Button><button className="icon-button" aria-label={t.common.previous} onClick={() => shift(-1)}><ChevronLeft size={18} /></button><strong>{heading}</strong><button className="icon-button" aria-label={t.common.next} onClick={() => shift(1)}><ChevronRight size={18} /></button></div></div><div className="filters-bar"><div className="field"><label htmlFor="calendar-brand">{t.accounts.brand}</label><select id="calendar-brand" value={brand} onChange={(e) => setBrand(e.target.value)}><option value="">{t.posts.allBrands}</option>{brands.data?.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}</select></div><div className="field"><label htmlFor="calendar-account">{t.posts.target}</label><select id="calendar-account" value={account} onChange={(e) => setAccount(e.target.value)}><option value="">{t.posts.allAccounts}</option>{accounts.data?.map((item) => <option key={item.id} value={item.id}>{accountLabel(item)}</option>)}</select></div></div><DataState loading={query.isPending} error={query.error} empty={!posts.length} emptyTitle={t.calendar.empty} onRetry={() => query.refetch()}>{view === 'list' ? <Card className="calendar-list">{posts.map((post) => <Link key={post.id} className="calendar-list-row" aria-haspopup="dialog" onClick={(event) => openPreview(event, post)} to={`/publicacoes/${post.id}`}><CalendarDays size={18} /><div><strong>{post.title || post.text}</strong><span>{post.scheduled_at || post.published_at ? new Intl.DateTimeFormat('pt-BR', { dateStyle: 'long', timeStyle: 'short', timeZone: timezone }).format(new Date(post.scheduled_at || post.published_at!)) : t.common.unavailable}</span></div><span className={`status-pill ${postStatusClass(post.status)}`}>{postStatusLabels[post.status]}</span></Link>)}</Card> : view === 'kanban' ? <div className="kanban-grid">{(Object.keys(postStatusLabels) as PostStatus[]).filter((status) => posts.some((post) => post.status === status)).map((status) => <Card className="kanban-column" key={status}><h2>{postStatusLabels[status]}</h2>{posts.filter((post) => post.status === status).map(postCard)}</Card>)}</div> : <Card className={`calendar-grid calendar-${view}`}><div className="calendar-weekdays">{['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'].map((day) => <strong key={day}>{day}</strong>)}</div><div className="calendar-days">{view === 'month' && Array.from({ length: weekOffset }, (_, index) => <div className="calendar-day outside" key={`blank-${index}`} />)}{days.map((day) => <div className={`calendar-day ${day === isoDay(new Date()) ? 'today' : ''}`} key={day} onDragOver={(event) => event.preventDefault()} onDrop={(event) => dropPost(event, day)}><div className="calendar-day-head"><strong>{dateAt(day).getUTCDate()}</strong><small>{view !== 'month' ? formatDate(day, { weekday: 'short' }) : ''}</small></div>{posts.filter((post) => localDay(post.scheduled_at || post.published_at || post.created_at, timezone) === day).map(postCard)}</div>)}</div></Card>}</DataState>
    {preview && <CalendarPreview
      post={preview}
      timezone={timezone}
      refresh={async () => {
        const result = await query.refetch({ cancelRefetch: false })
        const fresh = result.data?.data.find((item) => item.id === preview.id)
        return Boolean(fresh && fresh.media.some((asset, index) => asset.url !== preview.media[index]?.url))
      }}
      close={() => setPreviewId(null)}
      reschedule={preview.status === 'scheduled' && scheduledAt && session.can('posts.publish') ? () => {
        setPreviewId(null)
        startMove(preview, localDay(scheduledAt, timezone))
      } : undefined}
    />}
    <Dialog open={Boolean(moving)} title={t.calendar.move} onClose={() => setMoving(null)}><div className="form-stack"><p className="dialog-copy">{t.calendar.moveText}</p><MutationNotice error={move.error} /><Field label={`${t.posts.scheduleAt} (${timezone})`} name="scheduled_at" type="datetime-local" value={newTime} onChange={(e) => setNewTime(e.target.value)} required /><div className="dialog-actions in-form"><Button variant="secondary" onClick={() => setMoving(null)}>{t.common.cancel}</Button><Button busy={move.isPending} disabled={!newTime} onClick={() => move.mutate()}>{t.posts.schedule}</Button></div></div></Dialog></>
}
