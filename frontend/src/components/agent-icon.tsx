import { Bot } from 'lucide-react'
import chatgpt from '../assets/assistants/openai.svg'
import claude from '../assets/assistants/claude-color.svg'
import muse from '../assets/assistants/muse-color.svg'
import gemini from '../assets/assistants/gemini-color.svg'

/** Logo do assistente conhecido, pelo nome da conexão; os demais ficam com o robô. */
function logoFor(name: string, prefix: string) {
  if (/chat\s?gpt|openai/i.test(name)) return chatgpt
  if (/claude/i.test(name)) return claude
  if (/\bmuse\b/i.test(name)) return muse
  // O app do Gemini se cadastra como "Google" no login.
  if (/gemini/i.test(name) || (prefix === 'oauth' && /^google/i.test(name))) return gemini
  return null
}

export function AgentIcon({ name, prefix }: { name: string; prefix: string }) {
  const logo = logoFor(name, prefix)
  return logo ? <img src={logo} alt="" width={26} height={26} style={{ background: '#fff', borderRadius: 7, padding: 2 }} /> : <Bot size={20} />
}
