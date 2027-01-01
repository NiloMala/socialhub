import { useState } from 'react'
import { Link } from 'react-router-dom'
import { Copy } from 'lucide-react'
import { Button, Card } from './ui'
import type { Analytics } from '../lib/growth'
import { ProviderIcon } from './brand-icons'

export function WhatsAppTracking({ tracking }: { tracking: { url: string; clicks: number } }) {
  const [copiedUrl, setCopiedUrl] = useState<string | null>(null)
  const [failed, setFailed] = useState(false)
  async function copy() {
    setFailed(false)
    try {
      await navigator.clipboard.writeText(tracking.url)
      setCopiedUrl(tracking.url)
    } catch {
      setFailed(true)
    }
  }
  return <div className="whatsapp-tracking">
    <strong>{tracking.clicks.toLocaleString('pt-BR')} {tracking.clicks === 1 ? 'clique' : 'cliques'} para o WhatsApp</strong>
    <Button type="button" variant="secondary" onClick={() => void copy()}><Copy size={14} />Copiar link</Button>
    <span role="status">{copiedUrl === tracking.url && !failed && 'Link copiado.'}</span>
    {failed && <p role="alert">Selecione e copie o link abaixo.</p>}
    <input aria-label="Link para o WhatsApp" value={tracking.url} readOnly onFocus={(event) => event.target.select()} />
  </div>
}

export function WhatsAppClicks({ data }: { data: Analytics['link_clicks'] }) {
  return <Card className="dashboard-section whatsapp-clicks">
    <h2>Cliques para o WhatsApp</h2>
    <p className="whatsapp-total"><strong>{(data?.total ?? 0).toLocaleString('pt-BR')}</strong> {data?.total === 1 ? 'clique' : 'cliques'} no período</p>
    {data?.posts.length ? data.posts.map((post) => (
      <Link className="dashboard-link-row whatsapp-click-row" to={`/publicacoes/${post.post_id}`} key={post.target_id}>
        <div>
          <strong>{post.text || 'Publicação sem texto'}</strong>
          <span><ProviderIcon provider={post.provider} size={14} />{post.provider} · {post.username}</span>
          <time dateTime={post.published_at}>{new Date(post.published_at).toLocaleDateString('pt-BR')}</time>
        </div>
        <strong>{post.clicks.toLocaleString('pt-BR')} {post.clicks === 1 ? 'clique' : 'cliques'}</strong>
      </Link>
    )) : <p className="muted-copy">Nenhum link para o WhatsApp neste período. Na publicação, ligue “Levar para o WhatsApp” e cadastre o número no kit da marca. Após o envio, os cliques aparecem aqui.</p>}
    <p className="field-hint">Clique não significa que a pessoa enviou mensagem.</p>
  </Card>
}
