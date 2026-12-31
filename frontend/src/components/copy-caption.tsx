import { useState } from 'react'
import { Check, Copy } from 'lucide-react'
import { Button } from './ui'

/** O TikTok recebe só o vídeo como rascunho: a legenda é colada no aplicativo. */
export function CopyCaption({ text }: { text: string }) {
  const [state, setState] = useState<'idle' | 'copied' | 'failed'>('idle')
  async function copy() {
    try {
      await navigator.clipboard.writeText(text)
      setState('copied')
    } catch {
      setState('failed')
    }
  }
  return <div className="form-stack">
    <p className="field-help">No TikTok o vídeo chega como rascunho, sem a descrição. Copie a legenda e cole no aplicativo.</p>
    <Button type="button" variant="secondary" disabled={!text.trim()} onClick={copy}>{state === 'copied' ? <Check size={15} /> : <Copy size={15} />}{state === 'copied' ? 'Legenda copiada' : 'Copiar legenda'}</Button>
    {state === 'failed' && <p className="field-help" role="alert">Não foi possível copiar. Selecione o texto e copie manualmente.</p>}
  </div>
}
