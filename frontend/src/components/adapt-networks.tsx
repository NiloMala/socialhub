import { useState } from 'react'
import { Check, Sparkles } from 'lucide-react'
import { Button } from './ui'

/** Quem escreve é o assistente já conectado: aqui só montamos o pedido certo. */
export function AdaptNetworks({ postId, disabled }: { postId: string; disabled: boolean }) {
  const [state, setState] = useState<'idle' | 'copied' | 'failed'>('idle')
  const request = `No SocialHub, adapte o rascunho ${postId} para cada rede de destino.
1. Leia a publicação (get_post) e o kit da marca (get_brand_context).
2. Escreva um texto para cada conta, no jeito da rede dela (tamanho, abertura e hashtags), sem inventar preço, telefone ou promessa.
3. Salve com update_post, reenviando em targets todas as contas, cada uma com o seu account_id e text. Não mude as mídias nem o texto principal.
4. Confira com validate_post e corrija o que aparecer.
Não publique nem agende. No fim, me mostre os textos.`

  async function copy() {
    try {
      await navigator.clipboard.writeText(request)
      setState('copied')
    } catch {
      setState('failed')
    }
  }

  return <div className="form-stack">
    <Button type="button" variant="secondary" disabled={disabled} onClick={copy}>{state === 'copied' ? <Check size={15} /> : <Sparkles size={15} />}{state === 'copied' ? 'Pedido copiado' : 'Adaptar para cada rede com a IA'}</Button>
    <p className="field-help">{disabled ? 'Salve as alterações antes de pedir a adaptação.' : state === 'copied' ? 'Cole no ChatGPT, Claude, Gemini ou Muse conectado ao SocialHub. Quando ele terminar, recarregue esta página.' : 'Copia um pedido pronto para o assistente que você conectou.'}</p>
    {state === 'failed' && <textarea readOnly rows={6} value={request} aria-label="Pedido para o assistente" onFocus={(event) => event.target.select()} />}
  </div>
}
