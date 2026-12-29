import { useState, type FormEvent } from 'react'
import { Link } from 'react-router-dom'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { Image } from 'lucide-react'
import { errorMessage, useRetryCooldown } from '../lib/form'
import type { Scope } from '../lib/modules'
import { operations } from '../lib/operations'
import { useSession } from '../lib/session'
import type { AiStatus, ImageFormat } from '../lib/types'
import { t } from '../i18n/pt-BR'
import { Alert, Button, Card } from './ui'

export function ImageCard({ scope, brand, status }: { scope: Scope; brand: string; status: AiStatus }) {
  const session = useSession()
  const queryClient = useQueryClient()
  const [prompt, setPrompt] = useState('')
  const [format, setFormat] = useState<ImageFormat>('square')
  const generate = useMutation({ mutationFn: () => operations.generateImage(scope, { brand_id: brand, prompt, format }), onSuccess: () => queryClient.invalidateQueries({ queryKey: ['ai-status', scope.organizationId] }) })
  const cooldown = useRetryCooldown(generate.error)
  const allowed = status.images.configured && session.can('posts.create') && session.can('media.manage')
  function submit(event: FormEvent) { event.preventDefault(); if (allowed && brand && prompt.trim()) generate.mutate() }
  const media = generate.data?.data.media
  return <Card className="settings-card"><div className="section-heading"><h2>{t.ai.image}</h2></div>
    {!status.images.configured && <Alert tone="info">{t.ai.imageNotConfigured}</Alert>}
    <form className="form-stack" onSubmit={submit}>
      {generate.error && <Alert>{errorMessage(generate.error)}</Alert>}
      <div className="field"><label htmlFor="ai-image-prompt">{t.ai.imagePrompt}</label><textarea id="ai-image-prompt" value={prompt} onChange={(e) => setPrompt(e.target.value)} maxLength={2000} required /></div>
      <div className="field"><label htmlFor="ai-image-format">{t.ai.imageFormat}</label><select id="ai-image-format" value={format} onChange={(e) => setFormat(e.target.value as ImageFormat)}>{status.images.formats.map((value) => <option key={value} value={value}>{t.ai[value]}</option>)}</select></div>
      <Button type="submit" busy={generate.isPending} disabled={!allowed || !brand || !prompt.trim() || cooldown > 0}><Image size={16} />{generate.isPending ? t.ai.imageGenerating : t.ai.image}</Button>
    </form>
    {media && <div className="ai-image-result"><Alert tone="success">{t.ai.imageSaved}</Alert><img src={media.url} alt={media.name} /><Link className="button button-secondary" to="/midia">{t.ai.openLibrary}</Link></div>}
  </Card>
}
