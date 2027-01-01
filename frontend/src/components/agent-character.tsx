/** Personagens originais do SocialHub, um por assistente. Desenhados aqui, em SVG. */
export type CharacterKind = 'claude' | 'chatgpt' | 'muse' | 'gemini' | 'other' | 'person'

export function kindOf(name: string | null): CharacterKind {
  if (!name) return 'person'
  if (/claude/i.test(name)) return 'claude'
  if (/chat\s?gpt|openai/i.test(name)) return 'chatgpt'
  if (/\bmuse\b/i.test(name)) return 'muse'
  if (/gemini/i.test(name)) return 'gemini'
  return 'other'
}

const colors: Record<CharacterKind, [string, string]> = {
  claude: ['#f2926b', '#b9542f'],
  chatgpt: ['#3ec7a8', '#147d68'],
  muse: ['#5aa6f5', '#1f62b8'],
  gemini: ['#a98bf5', '#5f3fbf'],
  other: ['#a6b2c6', '#5b6880'],
  person: ['#f6c453', '#a9740f'],
}

const bodies: Record<CharacterKind, string> = {
  claude: 'M14 30c0-11 8-18 26-18s26 7 26 18v26c0 9-8 14-26 14s-26-5-26-14z',
  chatgpt: 'M40 12c17 0 28 12 28 29S57 70 40 70 12 58 12 41s11-29 28-29z',
  muse: 'M40 8c8 12 27 22 27 38 0 15-12 24-27 24S13 61 13 46C13 30 32 20 40 8z',
  gemini: 'M14 12l14 10c7-3 17-3 24 0l14-10-3 20c3 4 5 9 5 15 0 15-12 23-28 23S12 62 12 47c0-6 2-11 5-15z',
  other: 'M18 18h44a6 6 0 0 1 6 6v40a6 6 0 0 1-6 6H18a6 6 0 0 1-6-6V24a6 6 0 0 1 6-6z',
  person: 'M40 14a20 20 0 0 1 11 37c10 3 17 10 17 19H12c0-9 7-16 17-19a20 20 0 0 1 11-37z',
}

function Accessory({ kind, dark }: { kind: CharacterKind; dark: string }) {
  const line = { fill: 'none', stroke: dark, strokeWidth: 3, strokeLinecap: 'round' as const }
  if (kind === 'claude') return <g {...line}><circle cx="30" cy="37" r="9" /><circle cx="50" cy="37" r="9" /><path d="M39 36h2" /></g>
  if (kind === 'chatgpt') return <g><path d="M15 38a25 25 0 0 1 50 0" {...line} strokeWidth={4} /><rect x="9" y="34" width="9" height="16" rx="4" fill={dark} /><rect x="62" y="34" width="9" height="16" rx="4" fill={dark} /></g>
  if (kind === 'muse') return <path d="M61 10l2.6 6.4L70 19l-6.4 2.6L61 28l-2.6-6.4L52 19l6.4-2.6z" fill="#f6c453" />
  if (kind === 'gemini') return <g fill={dark}><circle cx="34" cy="26" r="2.5" /><circle cx="46" cy="26" r="2.5" /></g>
  if (kind === 'other') return <g {...line}><path d="M40 18V9" /><circle cx="40" cy="7" r="3" fill={dark} /></g>
  return <path d="M22 28c2-12 12-18 22-16 9 2 15 8 14 18-9-1-18-5-23-11-2 5-7 8-13 9z" fill={dark} />
}

export function TypingHands({ kind }: { kind: CharacterKind }) {
  const [fill, dark] = colors[kind]
  return <g fill={fill} stroke={dark} strokeWidth="1.5">
    <ellipse className="typing-hand" cx="104" cy="8" rx="10" ry="7" />
    <ellipse className="typing-hand" cx="58" cy="8" rx="10" ry="7" />
  </g>
}

export function DeskActivity({ kind }: { kind: CharacterKind }) {
  const [fill, dark] = colors[kind]
  if (kind === 'chatgpt') return <>
    <path d="M14 28l7-12h34l-6 12z" fill="white" stroke="#394365" strokeWidth="2" />
    <path d="M24 20h20m-22 4h15" stroke={fill} strokeWidth="1.5" />
    <g className="writing-hand">
      <circle cx="32" cy="8" r="8" fill={fill} stroke={dark} />
      <path d="M23-8L40 20" stroke="#25395c" strokeWidth="5" strokeLinecap="round" />
      <path d="M31 5l6 10" stroke={fill} strokeWidth="5" />
    </g>
  </>
  if (kind === 'claude') return <g strokeLinejoin="round">
    <path d="M8 6l22 3 21-3-4 22H13z" fill="#fff3df" stroke={dark} strokeWidth="2" />
    <path d="M30 9v18M14 12l12 2m-11 3 11 2m8-5 11-2m-11 7 10-2" stroke="#caa881" strokeWidth="1.6" />
    <path className="book-page" d="M30 9Q40 3 50 4l-4 21q-9-1-16 3z" fill="#fffbef" stroke="#dfc5a6" />
  </g>
  if (kind === 'muse') return <g transform="rotate(-10 31 12)">
    <rect x="14" y="-12" width="32" height="38" rx="4" fill="white" stroke={dark} strokeWidth="3" />
    <rect x="23" y="-16" width="14" height="7" rx="2" fill={fill} />
    {[0, 8, 16].map((y, index) => <g key={y} transform={`translate(20 ${y})`}>
      <path d="M9 0h11" stroke="#bbc7dd" strokeWidth="2" />
      <path className="list-check" style={{ animationDelay: `${index * .5 - 1}s` }}
        d="M0 0l2 2 4-5" fill="none" stroke={dark} strokeWidth="2.5" />
    </g>)}
    <ellipse cx="14" cy="12" rx="6" ry="8" fill={fill} stroke={dark} />
  </g>
  if (kind === 'gemini') return <g>
    <rect x="12" y="-3" width="35" height="31" rx="3" fill="white" stroke={dark} strokeWidth="2" />
    <path d="M12 4v-6h35v6z" fill={dark} />
    <path d="M20 0v-6M39 0v-6" stroke="#939bb9" strokeWidth="3" strokeLinecap="round" />
    {[17, 27, 37].map((x, index) => <rect className="calendar-day" key={x}
      style={{ animationDelay: `${index * .5 - 1}s` }} x={x} y="8" width="6" height="6" rx="1" fill={dark} />)}
    <path d="M17 21h26" stroke={fill} strokeWidth="5" strokeDasharray="6 4" />
  </g>
  return null
}

export function AgentCharacter({ name, size = 80 }: { name: string | null; size?: number }) {
  const kind = kindOf(name)
  const [fill, dark] = colors[kind]
  return <svg className={`character character-${kind}`} width={size} height={size} viewBox="0 0 80 80" aria-hidden="true">
    <path d={bodies[kind]} fill={fill} />
    <path d={bodies[kind]} fill="none" stroke={dark} strokeWidth="1.6" />
    <g fill="#fff" opacity=".38">
      <ellipse cx="23" cy="47" rx="4" ry="2.3" />
      <ellipse cx="57" cy="47" rx="4" ry="2.3" />
    </g>
    <g className="character-gaze">
      <g className="character-eyes" fill="#17213a">
        <circle cx="30" cy="37" r="4" />
        <circle cx="50" cy="37" r="4" />
        <circle cx="31.5" cy="35.5" r="1.4" fill="#fff" />
        <circle cx="51.5" cy="35.5" r="1.4" fill="#fff" />
      </g>
    </g>
    <path d="M33 49q7 6 14 0" fill="none" stroke="#17213a" strokeWidth="2.6" strokeLinecap="round" />
    <Accessory kind={kind} dark={dark} />
  </svg>
}
