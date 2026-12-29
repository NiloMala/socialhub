import { useEffect, useState, type FormEvent } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Search } from 'lucide-react'
import { modules, type Scope } from '../lib/modules'
import { t } from '../i18n/pt-BR'
import { DataState, Dialog, Pager } from './data'
import { Button } from './ui'

export function MediaPicker({ open, scope, multiple, videos = false, selectedIds, onSelect, onClose }: { videos?: boolean; open: boolean; scope: Scope; multiple: boolean; selectedIds: string[]; onSelect: (ids: string[]) => void; onClose: () => void }) {
  const [draft, setDraft] = useState<string[]>(selectedIds)
  const [searchInput, setSearchInput] = useState('')
  const [search, setSearch] = useState('')
  const [page, setPage] = useState(1)
  useEffect(() => { if (open) setDraft(selectedIds) }, [open, selectedIds])
  const query = useQuery({ queryKey: ['media-picker', scope.organizationId, scope.workspaceId, search, page, videos], queryFn: () => modules.media(scope, { kind: videos ? undefined : 'image', search, page }), enabled: Boolean(open && scope.organizationId && scope.workspaceId), staleTime: 10 * 60_000 })
  function submit(event: FormEvent) { event.preventDefault(); setSearch(searchInput.trim()); setPage(1) }
  function toggle(id: string) { setDraft((current) => multiple ? current.includes(id) ? current.filter((value) => value !== id) : [...current, id] : [id]) }
  return <Dialog open={open} title={videos ? t.media.chooseFiles : t.media.chooseImages} onClose={onClose}><form className="list-toolbar" onSubmit={submit}><div className="search-box"><Search size={16} /><input value={searchInput} onChange={(e) => setSearchInput(e.target.value)} aria-label={t.common.search} placeholder={t.common.search} /></div><Button type="submit" variant="secondary">{t.common.search}</Button></form><DataState loading={query.isPending} error={query.error} empty={!query.data?.data.length} emptyTitle={t.media.noImages} onRetry={() => query.refetch()}><div className="media-picker-grid">{query.data?.data.map((item) => <button key={item.id} type="button" className={`media-picker-item ${draft.includes(item.id) ? 'selected' : ''}`} onClick={() => toggle(item.id)} aria-pressed={draft.includes(item.id)}>{item.kind === 'video' ? <video src={item.url} preload="metadata" muted /> : <img src={item.thumbnail_url || item.url} alt={item.alt_text || item.name} />}<span>{item.name}</span></button>)}</div><Pager page={page} lastPage={query.data?.meta.last_page ?? 1} onChange={setPage} /></DataState><div className="dialog-actions in-form"><span className="selection-count">{t.media.selected}: {draft.length}</span><Button variant="secondary" onClick={onClose}>{t.common.cancel}</Button><Button onClick={() => { onSelect(draft); onClose() }}>{t.media.confirmSelection}</Button></div></Dialog>
}
