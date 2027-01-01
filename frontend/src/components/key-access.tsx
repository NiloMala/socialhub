import { useState } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { Pencil } from 'lucide-react'
import { operations } from '../lib/operations'
import { useSession } from '../lib/session'
import type { ApiKey } from '../lib/types'
import { Dialog, MutationNotice } from './data'
import { Button } from './ui'

/** Caixas dos workspaces que a chave vai acessar. */
export function WorkspaceChecks({ value, onChange }: { value: string[]; onChange: (ids: string[]) => void }) {
  const session = useSession()
  return <div className="workspace-checks">
    <strong>Workspaces que este agente acessa</strong>
    {session.organization?.workspaces.map((item) => <label className="check-label" key={item.id}>
      <input type="checkbox" checked={value.includes(item.id)} onChange={(e) => onChange(e.target.checked ? [...value, item.id] : value.filter((id) => id !== item.id))} />{item.name}
    </label>)}
    {!value.length && <p className="field-error">Marque pelo menos um.</p>}
  </div>
}

export function accessLabel(key: ApiKey) {
  return key.all_workspaces ? 'todos os workspaces (chave antiga)' : key.workspaces.map((item) => item.name).join(', ')
}

export function EditKeyAccess({ item }: { item: ApiKey }) {
  const session = useSession()
  const scope = { organizationId: session.organization?.id ?? '' }
  const mine = session.organization?.workspaces.map((workspace) => workspace.id) ?? []
  const queryClient = useQueryClient()
  const [open, setOpen] = useState(false)
  const [ids, setIds] = useState<string[]>([])
  const save = useMutation({ mutationFn: () => operations.updateApiKey(scope, item.id, ids), onSuccess: async () => { setOpen(false); await queryClient.invalidateQueries({ queryKey: ['api-keys', scope.organizationId] }) } })
  function start() { save.reset(); setIds(item.all_workspaces ? mine : item.workspaces.map((workspace) => workspace.id).filter((id) => mine.includes(id))); setOpen(true) }
  return <>
    <Button variant="secondary" onClick={start}><Pencil size={15} />Editar acesso</Button>
    <Dialog open={open} title={`Acesso de ${item.name}`} onClose={() => setOpen(false)}>
      <div className="form-stack">
        <MutationNotice error={save.error} />
        <WorkspaceChecks value={ids} onChange={setIds} />
        <p className="muted-copy">O que o agente pode fazer continua igual em todos os workspaces marcados. Para cortar todo o acesso, revogue a chave.</p>
        <div className="dialog-actions in-form">
          <Button variant="secondary" onClick={() => setOpen(false)}>Cancelar</Button>
          <Button busy={save.isPending} disabled={!ids.length} onClick={() => save.mutate()}>Salvar</Button>
        </div>
      </div>
    </Dialog>
  </>
}
