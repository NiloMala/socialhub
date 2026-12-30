// Páginas do Facebook não têm @: mostra o nome. YouTube já devolve o usuário com @.
export function accountLabel(account?: { username: string; display_name?: string | null }) {
  if (!account) return ''
  if (/^\d+$|\s/.test(account.username)) return account.display_name || account.username
  return `@${account.username.replace(/^@/, '')}`
}
