import { Link } from 'react-router-dom'
import { Alert, Button, Field } from './ui'
import { MutationNotice } from './data'
import { fieldError } from '../lib/form'
import type { PostInput } from '../lib/types'

export function PostWhatsApp({ form, onChange, disabled, error, number, loading, kitError, retry, canViewKit, networks }: {
  form: PostInput
  onChange: (form: PostInput) => void
  disabled: boolean
  error: unknown
  number: string | null
  loading: boolean
  kitError: unknown
  retry: () => void
  canViewKit: boolean
  networks: string[]
}) {
  return <div className="kit-section whatsapp-option">
    <label className="check-label" htmlFor="post-whatsapp">
      <input id="post-whatsapp" type="checkbox" checked={Boolean(form.whatsapp)} disabled={disabled}
        onChange={(event) => onChange({ ...form, whatsapp: event.target.checked ? { message: '' } : null, link: event.target.checked ? null : form.link, utm: event.target.checked ? null : form.utm })} />
      Levar para o WhatsApp
    </label>
    {fieldError(error, 'whatsapp') && <p className="field-error">{fieldError(error, 'whatsapp')}</p>}
    {form.whatsapp && <>
      <Field label="Mensagem que já vai escrita" name="whatsapp.message" value={form.whatsapp.message}
        placeholder="Oi, vi a publicação sobre o plano de 300 Mega" required minLength={1} maxLength={300}
        onChange={(event) => onChange({ ...form, whatsapp: { message: event.target.value } })} disabled={disabled}
        hint={`${[...form.whatsapp.message].length} / 300 caracteres`} error={fieldError(error, 'whatsapp.message')} />
      {!form.brand_id ? <Alert tone="info">Escolha uma marca com WhatsApp cadastrado no kit. Você pode salvar o rascunho antes.</Alert>
        : !canViewKit ? <p className="field-hint">O WhatsApp da marca será conferido ao aprovar, agendar ou publicar.</p>
        : loading ? <p className="field-hint">Consultando o WhatsApp da marca…</p>
        : kitError ? <><MutationNotice error={kitError} /><Button type="button" variant="secondary" onClick={retry}>Consultar kit novamente</Button></>
        : !number && <Alert tone="info">A marca precisa de um número para aprovar, agendar ou publicar. Você pode salvar o rascunho. {canViewKit && <Link to={`/marcas/${form.brand_id}#kit`}>Cadastrar WhatsApp no kit</Link>}</Alert>}
      {networks.map((network) => <Alert tone="info" key={network}><strong>{network}</strong> — Nessa rede o link não é clicável e não será adicionado.</Alert>)}
    </>}
  </div>
}
