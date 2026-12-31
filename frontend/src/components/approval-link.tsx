import { useState } from 'react'
import { useMutation } from '@tanstack/react-query'
import { Check, Copy, MessageCircle } from 'lucide-react'
import type { Scope } from '../lib/modules'
import { operations } from '../lib/operations'
import { Dialog } from './data'
import { Button, Field } from './ui'

type Props = { scope: Scope; postId: string; dirty: boolean; canSchedule: boolean; onCreated: () => void }

/** O cliente aprova pelo link, sem conta. A mensagem sai do WhatsApp de quem está usando. */
export function ApprovalLink({ scope, postId, dirty, canSchedule, onCreated }: Props) {
  const [open, setOpen] = useState(false)
  const [date, setDate] = useState('')
  const [copied, setCopied] = useState(false)
  const create = useMutation({
    mutationFn: () => operations.approvalLink(scope, postId, date ? new Date(date).toISOString() : null),
    onSuccess: onCreated,
  })
  const cancel = useMutation({ mutationFn: () => operations.revokeApprovalLink(scope, postId), onSuccess: close })
  const link = create.data?.data

  function close() {
    setOpen(false)
    setDate('')
    setCopied(false)
    create.reset()
  }

  async function copy() {
    try {
      await navigator.clipboard.writeText(link!.url)
      setCopied(true)
    } catch {
      setCopied(false)
    }
  }

  return <>
    <Button type="button" variant="secondary" disabled={dirty} onClick={() => setOpen(true)}><MessageCircle size={15} />Pedir aprovação pelo WhatsApp</Button>
    {dirty && <p className="field-help">Salve as alterações antes de enviar para o cliente.</p>}
    <Dialog open={open} title="Pedir aprovação pelo WhatsApp" onClose={close}>
      {link ? <div className="form-stack">
        <p className="field-help">O cliente vê a publicação e aprova ou pede ajuste, sem criar conta. O link vale por 7 dias, e quem o tiver consegue responder. Ele só aparece agora.</p>
        <input readOnly value={link.url} aria-label="Link de aprovação" onFocus={(event) => event.target.select()} />
        <Button type="button" onClick={() => window.open(`https://wa.me/?text=${encodeURIComponent(link.message)}`, '_blank', 'noopener,noreferrer')}><MessageCircle size={15} />Abrir o WhatsApp</Button>
        <Button type="button" variant="secondary" onClick={copy}>{copied ? <Check size={15} /> : <Copy size={15} />}{copied ? 'Link copiado' : 'Copiar link'}</Button>
        <Button type="button" variant="danger" busy={cancel.isPending} onClick={() => cancel.mutate()}>Cancelar este link</Button>
        {cancel.isError && <p className="field-help" role="alert">{cancel.error.message}</p>}
      </div> : <form className="form-stack" onSubmit={(event) => { event.preventDefault(); create.mutate() }}>
        <p className="field-help">Gera um link para você enviar ao cliente. Um link anterior desta publicação deixa de valer.</p>
        {canSchedule && <Field id="approval-date" type="datetime-local" label="Agendar sozinho quando aprovar (opcional)" value={date} onChange={(event) => setDate(event.target.value)} />}
        <Button type="submit" busy={create.isPending}>Gerar link</Button>
        {create.isError && <p className="field-help" role="alert">{create.error.message}</p>}
      </form>}
    </Dialog>
  </>
}
