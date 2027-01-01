import type { AiProvider } from './types'

/** Na ordem em que aparecem nas listas. */
export const AI_PROVIDERS: Record<AiProvider, { name: string; does: string; url: string; site: string }> = {
  claude: { name: 'Claude (Anthropic)', does: 'Gera textos.', url: 'https://platform.claude.com/settings/keys', site: 'platform.claude.com' },
  gpt: { name: 'GPT (OpenAI)', does: 'Gera textos.', url: 'https://platform.openai.com/api-keys', site: 'platform.openai.com' },
  muse: { name: 'Muse (Meta)', does: 'Gera textos e imagens.', url: 'https://dev.meta.ai', site: 'dev.meta.ai' },
  gemini: { name: 'Gemini (Google)', does: 'Gera textos.', url: 'https://aistudio.google.com/apikey', site: 'aistudio.google.com' },
}
