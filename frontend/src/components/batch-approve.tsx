import { useState } from 'react'
import { useMutation } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { CheckCheck } from 'lucide-react'
import type { Scope } from '../lib/modules'
import { operations } from '../lib/operations'
import type { Post } from '../lib/types'
import { Dialog } from './data'
import { Button } from './ui'

/** Aprova de uma vez o que está aguardando, mostrando cada texto antes. */
export function BatchApprove({ scope, posts, onDone }: { scope: Scope; posts: Post[]; onDone: () => void }) {
  const [open, setOpen] = useState(false)
  const [skipped, setSkipped] = useState<string[]>([])
  const pending = posts.filter((post) => post.status === 'pending_approval')
  const selected = pending.filter((post) => !skipped.includes(post.id))
  const approve = useMutation({
    mutationFn: async () => {
      // Uma por vez: se uma falhar, as anteriores continuam aprovadas.
      for (const post of selected) await operations.approvePost(scope, post.id)
    },
    onSuccess: () => setOpen(false),
    onSettled: onDone,
  })

  if (!pending.length && !open) return null

  return <>
    <div className="page-flash"><Button variant="secondary" onClick={() => { approve.reset(); setSkipped([]); setOpen(true) }}><CheckCheck size={16} />Aprovar em lote ({pending.length})</Button></div>
    <Dialog open={open} title="Aprovar publicações" onClose={() => setOpen(false)}>
      <div className="form-stack">
        <p className="field-help">Desmarque o que não quiser aprovar agora. Aprovar não publica.</p>
        {pending.map((post) => <div key={post.id} className="batch-row">
          <label className="check-label"><input type="checkbox" checked={!skipped.includes(post.id)} onChange={() => setSkipped((ids) => ids.includes(post.id) ? ids.filter((id) => id !== post.id) : [...ids, post.id])} />{post.title || post.text.slice(0, 80) || 'Sem texto'}</label>
          <p className="field-help">{post.targets.map((target) => target.account.display_name || target.account.username).join(', ')}{post.media.length ? ` · ${post.media.length} mídia(s)` : ''}</p>
          <p className="batch-text">{post.text}</p>
          <Link to={`/publicacoes/${post.id}`}>Abrir publicação</Link>
        </div>)}
        {approve.isError && <p className="field-help" role="alert">{approve.error.message}</p>}
        <Button busy={approve.isPending} disabled={!selected.length} onClick={() => approve.mutate()}>Aprovar {selected.length}</Button>
      </div>
    </Dialog>
  </>
}
