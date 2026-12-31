import { useEffect, useState, type ChangeEvent, type FormEvent } from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { Search, Upload } from 'lucide-react'
import { ApiError } from '../lib/api'
import { errorMessage } from '../lib/form'
import { modules, type Scope } from '../lib/modules'
import { useSession } from '../lib/session'
import { uploadMedia } from '../lib/upload'
import { t } from '../i18n/pt-BR'
import { BillingErrorLink, DataState, Dialog, Pager } from './data'
import { Alert, Button } from './ui'

export function MediaPicker({ open, scope, multiple, videos = false, requiredSelection = false, selectedIds, onSelect, onClose }: { videos?: boolean; requiredSelection?: boolean; open: boolean; scope: Scope; multiple: boolean; selectedIds: string[]; onSelect: (ids: string[]) => void; onClose: () => void }) {
  const [draft, setDraft] = useState<string[]>(selectedIds)
  const [searchInput, setSearchInput] = useState('')
  const [search, setSearch] = useState('')
  const [page, setPage] = useState(1)
  const [progress, setProgress] = useState<number | null>(null)
  const [uploadError, setUploadError] = useState('')
  const [uploadFailure, setUploadFailure] = useState<unknown>(null)
  const session = useSession()
  const queryClient = useQueryClient()
  // Só ao abrir: um novo array vindo da tela não pode apagar o que acabou de ser enviado.
  useEffect(() => { if (open) { setDraft(multiple ? selectedIds : selectedIds.slice(0, 1)); setUploadError(''); setUploadFailure(null) } }, [open])
  const query = useQuery({ queryKey: ['media-picker', scope.organizationId, scope.workspaceId, search, page, videos], queryFn: () => modules.media(scope, { kind: videos ? undefined : 'image', search, page }), enabled: Boolean(open && scope.organizationId && scope.workspaceId), staleTime: 10 * 60_000 })
  function submit(event: FormEvent) { event.preventDefault(); setSearch(searchInput.trim()); setPage(1) }
  function toggle(id: string) { setDraft((current) => multiple ? current.includes(id) ? current.filter((value) => value !== id) : [...current, id] : [id]) }
  async function upload(event: ChangeEvent<HTMLInputElement>) {
    const files = Array.from(event.target.files ?? [])
    event.target.value = ''
    setUploadError('')
    try {
      for (const file of multiple ? files : files.slice(0, 1)) {
        setProgress(0)
        const asset = await uploadMedia({ file, scope, onProgress: setProgress })
        setDraft((current) => multiple ? [...current, asset.id] : [asset.id])
      }
    } catch (error) {
      setUploadError(error instanceof ApiError && error.code === 'file_too_large' ? t.media.tooLarge : error instanceof ApiError && error.code === 'storage_quota_exceeded' ? t.media.quota : error instanceof ApiError && error.fields.file?.[0] ? error.fields.file[0] : errorMessage(error))
    } finally {
      setProgress(null)
      setSearch(''); setSearchInput(''); setPage(1)
      await queryClient.invalidateQueries({ queryKey: ['media-picker'] })
      await queryClient.invalidateQueries({ queryKey: ['media'] })
    }
  }
  const accept = `image/jpeg,image/png,image/webp,image/gif${videos ? ',video/mp4,video/quicktime' : ''}`
  return <Dialog open={open} title={videos ? t.media.chooseFiles : t.media.chooseImages} onClose={onClose}>{session.can('media.manage') && <div className="picker-upload"><label className={`button button-secondary ${progress === null ? '' : 'is-disabled'}`}><Upload size={16} />{progress === null ? t.media.upload : `${t.media.uploading} ${progress}%`}<input className="visually-hidden" type="file" accept={accept} multiple={multiple} disabled={progress !== null} onChange={upload} /></label><span className="muted-copy">{t.media.formats}</span></div>}{uploadError && <Alert>{uploadError}<BillingErrorLink error={uploadFailure} /></Alert>}<form className="list-toolbar" onSubmit={submit}><div className="search-box"><Search size={16} /><input value={searchInput} onChange={(e) => setSearchInput(e.target.value)} aria-label={t.common.search} placeholder={t.common.search} /></div><Button type="submit" variant="secondary">{t.common.search}</Button></form><DataState loading={query.isPending} error={query.error} empty={!query.data?.data.length} emptyTitle={t.media.noImages} onRetry={() => query.refetch()}><div className="media-picker-grid">{query.data?.data.map((item) => <button key={item.id} type="button" className={`media-picker-item ${draft.includes(item.id) ? 'selected' : ''}`} onClick={() => toggle(item.id)} aria-pressed={draft.includes(item.id)}>{item.kind === 'video' ? <video src={item.url} preload="metadata" muted /> : <img src={item.thumbnail_url || item.url} alt={item.alt_text || item.name} />}<span>{item.name}</span></button>)}</div><Pager page={page} lastPage={query.data?.meta.last_page ?? 1} onChange={setPage} /></DataState><div className="dialog-actions in-form"><span className="selection-count">{t.media.selected}: {draft.length}</span><Button variant="secondary" onClick={onClose}>{t.common.cancel}</Button><Button disabled={progress !== null || (requiredSelection && draft.length !== 1)} onClick={() => { onSelect(draft); onClose() }}>{t.media.confirmSelection}</Button></div></Dialog>
}
