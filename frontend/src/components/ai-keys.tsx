import { useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { AI_PROVIDERS } from '../lib/ai-providers'
import { request } from '../lib/api'
import type { Scope } from '../lib/modules'
import type { AiProvider, ApiData } from '../lib/types'
import { MutationNotice } from './data'
import { Button, Card, Field } from './ui'

type AiKey = { provider: AiProvider; connected: boolean; hint: string | null }

function KeyRow({ item, scope, onChange }: { item: AiKey; scope: Scope; onChange: () => void }) {
  const info = AI_PROVIDERS[item.provider]
  const [value, setValue] = useState('')
  const save = useMutation({
    mutationFn: () => request<ApiData<AiKey[]>>(`/ai/keys/${item.provider}`, { organizationId: scope.organizationId, method: 'PUT', body: { api_key: value.trim() } }),
    onSuccess: () => { setValue(''); onChange() },
  })
  const remove = useMutation({
    mutationFn: () => request<void>(`/ai/keys/${item.provider}`, { organizationId: scope.organizationId, method: 'DELETE' }),
    onSuccess: onChange,
  })
  const submit = (event: FormEvent) => { event.preventDefault(); if (value.trim()) save.mutate() }

  return <form className="form-stack" onSubmit={submit}>
    <div><strong>{info.name}</strong>: {info.does} {item.connected && <span>Chave conectada, final {item.hint}.</span>}</div>
    <Field label={item.connected ? 'Trocar a chave' : 'Chave da API'} name={`ai-key-${item.provider}`} type="password" autoComplete="off" value={value} onChange={(event) => setValue(event.target.value)} hint={`Crie a chave em ${info.site}.`} />
    <p className="field-help"><a href={info.url} target="_blank" rel="noopener noreferrer">Abrir {info.site}</a></p>
    <MutationNotice error={save.error ?? remove.error} />
    <div className="dialog-actions">
      <Button type="submit" busy={save.isPending} disabled={!value.trim()}>Salvar chave</Button>
      {item.connected && <Button type="button" variant="ghost" busy={remove.isPending} onClick={() => remove.mutate()}>Remover</Button>}
    </div>
  </form>
}

/** Chave de IA do próprio cliente, usada pelo Estúdio IA. */
export function AiKeys({ scope }: { scope: Scope }) {
  const client = useQueryClient()
  const keys = useQuery({ queryKey: ['ai-keys', scope.organizationId], queryFn: () => request<ApiData<AiKey[]>>('/ai/keys', { organizationId: scope.organizationId }), enabled: Boolean(scope.organizationId) })
  const [chosen, setChosen] = useState<AiProvider | ''>('')
  // Sem escolha, abre na IA que já tem chave.
  const selected = chosen || keys.data?.data.find((item) => item.connected)?.provider || 'claude'
  const current = keys.data?.data.find((item) => item.provider === selected)
  const refresh = () => {
    void client.invalidateQueries({ queryKey: ['ai-keys', scope.organizationId] })
    void client.invalidateQueries({ queryKey: ['ai-status', scope.organizationId] })
  }

  return <Card className="settings-card">
    <div className="section-heading"><h2>Sua chave de IA</h2></div>
    <p>O Estúdio IA usa a chave da sua empresa, e o uso é cobrado direto pelo fornecedor. É um pagamento à parte: a assinatura do aplicativo do Claude, do ChatGPT ou do Gemini não vale aqui.</p>
    <p className="field-help">Já assina um assistente e não quer pagar por uso? <Link to="/integracoes">Conecte-o ao SocialHub</Link> e peça os textos na conversa.</p>
    {keys.data && <div className="field">
      <label htmlFor="ai-key-provider">Inteligência artificial</label>
      <select id="ai-key-provider" value={selected} onChange={(event) => setChosen(event.target.value as AiProvider)}>
        {(Object.keys(AI_PROVIDERS) as AiProvider[]).map((id) => <option key={id} value={id}>{AI_PROVIDERS[id].name}{keys.data.data.some((item) => item.provider === id && item.connected) ? ' — conectada' : ''}</option>)}
      </select>
    </div>}
    {current && <KeyRow key={current.provider} item={current} scope={scope} onChange={refresh} />}
    <MutationNotice error={keys.error} />
  </Card>
}
