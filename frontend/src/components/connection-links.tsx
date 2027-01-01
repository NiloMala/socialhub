import { useEffect, useRef, useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Copy, ExternalLink, Link2, RefreshCw } from 'lucide-react'
import { ApiError } from '../lib/api'
import { allBrands, type Scope } from '../lib/modules'
import { connectionLinks, type ConnectionLink, type ConnectionLinkInput, type ConnectionNetwork, type CreatedConnectionLink } from '../lib/connection-links'
import { errorMessage, useRetryCooldown } from '../lib/form'
import { useSession } from '../lib/session'
import type { Brand } from '../lib/types'
import { ProviderIcon } from './brand-icons'
import { DataState, Dialog, MutationNotice } from './data'
import { Alert, Button, Card, Field, SelectField } from './ui'
import './connection-links.css'

const statusNames: Record<ConnectionLink['status'], string> = { active: 'Ativo', expired: 'Vencido', revoked: 'Revogado', used: 'Usado', gone: 'Marca apagada' }
const eventNames = { opened: 'Aberto', connected: 'Conta conectada', reconnected: 'Conta reconectada' }

export function ConnectionLinks({ scope, open, onClose }: { scope: Scope; open: boolean; onClose: () => void }) {
  const session = useSession()
  const client = useQueryClient()
  const queryKey = ['connection-links', scope.organizationId, scope.workspaceId]
  const list = useQuery({ queryKey, queryFn: () => connectionLinks.list(scope), refetchInterval: 30_000 })
  const brands = useQuery({ queryKey: ['all-brands', scope.organizationId, scope.workspaceId], queryFn: () => allBrands(scope), enabled: session.can('brands.view') })
  const [revoking, setRevoking] = useState<ConnectionLink | null>(null)
  const revoke = useMutation({
    mutationFn: (id: string) => connectionLinks.revoke(scope, id),
    onSuccess: async () => { setRevoking(null); await client.invalidateQueries({ queryKey }) },
  })
  const cooldown = useRetryCooldown(revoke.error)
  function date(value: string) { return new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short', timeZone: session.me?.user.timezone }).format(new Date(value)) }
  function networkName(key: string) { return list.data?.networks.find((network) => network.key === key)?.name ?? key }
  const brandsLoading = session.can('brands.view') && brands.isPending
  return <section className="connection-links" aria-labelledby="connection-links-title">
    <div className="section-heading"><div><h2 id="connection-links-title">Links de conexão</h2><p>Envie um link para o cliente conectar as próprias redes, sem criar conta no SocialHub.</p></div><Button variant="secondary" aria-label="Atualizar links de conexão" busy={list.isFetching} onClick={() => void list.refetch()}><RefreshCw size={16} /></Button></div>
    <DataState loading={list.isPending} error={list.error} empty={!list.data?.data.length} emptyTitle="Nenhum link de conexão" emptyText="Gere um link e envie pelo WhatsApp para receber as contas sociais do cliente neste workspace." onRetry={() => void list.refetch()}>
      <div className="connection-link-list">{list.data?.data.map((item) => <Card className="connection-link-item" key={item.id}>
        <div className="connection-link-heading"><div><strong>{item.brand?.name ?? 'Sem marca'}</strong><span className="connection-link-mode">{item.single_use ? 'Uso único' : 'Reutilizável'}</span></div><span className={`status-pill ${item.status === 'active' ? 'status-active' : item.status === 'expired' ? 'status-expired' : 'status-muted'}`}>{statusNames[item.status]}</span></div>
        <div className="connection-link-networks">{item.providers.map((key) => <span className="provider-tag" key={key}><ProviderIcon provider={key} size={15} />{networkName(key)}</span>)}</div>
        <div className="connection-link-dates"><span>Criado em {date(item.created_at)}</span><span>Vale até {date(item.expires_at)}</span><span>{item.opened_at ? `Aberto em ${date(item.opened_at)}` : 'Ainda não aberto'}</span><strong>{item.connected_count} {item.connected_count === 1 ? 'conta conectada' : 'contas conectadas'}</strong></div>
        <div className="connection-link-bottom"><details><summary>Histórico ({item.events.length})</summary>{item.events.length ? <ol className="connection-link-events">{item.events.map((event, i) => <li key={i}><strong>{eventNames[event.type]}</strong><span>{event.provider && networkName(event.provider)}{event.username && ` · @${event.username.replace(/^@/, '')}`}</span><time dateTime={event.at}>{date(event.at)}</time></li>)}</ol> : <p className="field-hint">Ainda não houve atividade neste link.</p>}</details>{item.status === 'active' && <Button variant="danger" onClick={() => { revoke.reset(); setRevoking(item) }}>Revogar</Button>}</div>
      </Card>)}</div>
    </DataState>
    <Dialog open={open} title="Gerar link de conexão do cliente" onClose={onClose}>
      <DataState loading={list.isPending || brandsLoading} error={(!list.data && list.error) || (session.can('brands.view') && !brands.data && brands.error)} empty={!list.data?.networks.length} emptyTitle="Nenhuma rede disponível para gerar um link." onRetry={() => { void list.refetch(); if (session.can('brands.view')) void brands.refetch() }}>
        {open && list.data && !brandsLoading && <CreateConnectionLink scope={scope} networks={list.data.networks} brands={brands.data ?? []} onClose={onClose} onCreated={() => { void client.invalidateQueries({ queryKey }) }} />}
      </DataState>
    </Dialog>
    <Dialog open={Boolean(revoking)} title="Revogar link de conexão" onClose={() => setRevoking(null)}>
      <p className="dialog-copy">O link de {revoking?.brand?.name ?? 'cliente sem marca'} deixará de aceitar conexões. As contas já conectadas continuam no SocialHub.</p>
      <MutationNotice error={revoke.error} />
      <div className="dialog-actions in-form"><Button variant="secondary" disabled={revoke.isPending} onClick={() => setRevoking(null)}>Cancelar</Button><Button variant="danger" busy={revoke.isPending} disabled={cooldown > 0} onClick={() => { if (revoking) revoke.mutate(revoking.id) }}>Revogar link</Button></div>
    </Dialog>
  </section>
}

function CreateConnectionLink({ scope, networks, brands, onClose, onCreated }: { scope: Scope; networks: ConnectionNetwork[]; brands: Brand[]; onClose: () => void; onCreated: () => void }) {
  const [brandId, setBrandId] = useState(brands.length === 1 ? brands[0].id : '')
  const [providers, setProviders] = useState(networks.map((network) => network.key))
  const [validity, setValidity] = useState<ConnectionLinkInput['expires_in']>('7d')
  const [singleUse, setSingleUse] = useState(false)
  const [result, setResult] = useState<CreatedConnectionLink | null>(null)
  const [message, setMessage] = useState('')
  const [copyState, setCopyState] = useState('')
  const mounted = useRef(false)
  useEffect(() => { mounted.current = true; return () => { mounted.current = false } }, [])
  // Keep the URL only in this dialog's state. Mutation and query caches never receive it.
  const create = useMutation({ mutationFn: async (body: ConnectionLinkInput) => {
    const { data } = await connectionLinks.create(scope, body)
    onCreated()
    if (mounted.current) { setResult(data); setMessage(data.message) }
  } })
  const cooldown = useRetryCooldown(create.error)
  const available = networks.some((network) => network.status === 'available' && providers.includes(network.key))
  const validation = create.error instanceof ApiError ? Object.values(create.error.fields).flat() : []
  async function copy() {
    if (!result) return
    try { await navigator.clipboard.writeText(result.url); setCopyState('Link copiado.') }
    catch { setCopyState('Não foi possível copiar. Selecione o link e copie manualmente.') }
  }
  function submit(event: FormEvent) {
    event.preventDefault()
    if (available) create.mutate({ brand_id: brandId || null, providers, expires_in: validity, single_use: singleUse })
  }
  if (result) return <div className="form-stack connection-link-result">
    <Alert tone="success">Link de conexão gerado.</Alert>
    <p>Copie agora; depois não dá para ver este link de novo. Se perder, gere outro.</p>
    <div className="connection-link-copy"><Field label="Link de conexão" id="client-connection-url" value={result.url} readOnly onFocus={(event) => event.target.select()} /><Button variant="secondary" onClick={() => void copy()}><Copy size={16} />Copiar</Button></div>
    {copyState && <p role="status" className="field-hint">{copyState}</p>}
    <div className="field"><label htmlFor="client-connection-message">Mensagem para o WhatsApp</label><textarea id="client-connection-message" rows={6} value={message} onChange={(event) => setMessage(event.target.value)} /></div>
    {!message.includes(result.url) && <p className="field-hint">A mensagem está sem o link de conexão. Inclua o link para o cliente poder conectar as redes.</p>}
    <div className="dialog-actions in-form"><Button variant="secondary" onClick={onClose}>Fechar</Button><a className="button button-primary" href={`https://wa.me/?text=${encodeURIComponent(message)}`} target="_blank" rel="noopener noreferrer"><ExternalLink size={16} />Abrir no WhatsApp</a></div>
  </div>
  return <form className="form-stack connection-link-form" onSubmit={submit}>
    <p>O cliente conecta as redes pelo próprio celular. As contas ficam neste workspace e, se você escolher, na marca abaixo.</p>
    {create.error && <Alert>{create.error instanceof ApiError && create.error.code === 'no_network_available' ? 'Escolha pelo menos uma rede disponível para gerar o link.' : errorMessage(create.error) || 'Confira os campos e tente novamente.'}{validation.length > 0 && <ul>{validation.map((error, i) => <li key={i}>{error}</li>)}</ul>}</Alert>}
    <SelectField label="Marca (opcional)" id="client-connection-brand" value={brandId} onChange={(event) => setBrandId(event.target.value)}><option value="">Sem marca</option>{brands.map((brand) => <option key={brand.id} value={brand.id}>{brand.name}</option>)}</SelectField>
    <fieldset className="connection-network-options"><legend>Redes</legend>{networks.map((network) => <label className="connection-network-option" key={network.key}>
      <input type="checkbox" checked={providers.includes(network.key)} onChange={(event) => setProviders((current) => event.target.checked ? [...current, network.key] : current.filter((key) => key !== network.key))} />
      <ProviderIcon provider={network.key} size={20} /><span><strong>{network.name}</strong>{network.status !== 'available' && <small>O cliente ainda não consegue conectar.</small>}</span>{network.status !== 'available' && <span className="status-pill status-muted">{network.status === 'pending' ? 'Em aprovação' : 'Em breve'}</span>}
    </label>)}</fieldset>
    {!available && <p className="field-hint">Selecione pelo menos uma rede disponível. As demais poderão ser conectadas com o mesmo link quando forem liberadas.</p>}
    <SelectField label="Validade" id="client-connection-validity" value={validity} onChange={(event) => setValidity(event.target.value as ConnectionLinkInput['expires_in'])}><option value="24h">24 horas</option><option value="7d">7 dias</option><option value="30d">30 dias</option></SelectField>
    <label className="check-label"><input type="checkbox" checked={singleUse} onChange={(event) => setSingleUse(event.target.checked)} /><span>Uso único<small className="field-hint connection-use-hint">O link fecha depois da primeira conexão.</small></span></label>
    <div className="dialog-actions in-form"><Button type="button" variant="secondary" onClick={onClose}>Cancelar</Button><Button type="submit" busy={create.isPending} disabled={!available || cooldown > 0}><Link2 size={16} />Gerar link</Button></div>
  </form>
}
