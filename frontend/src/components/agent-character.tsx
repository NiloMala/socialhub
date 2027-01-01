import { useId } from 'react'
import robots from '../assets/assistants/robots.webp'
import typing from '../assets/assistants/typing.webp'
import team from '../assets/assistants/team.webp'
import meta from '../assets/assistants/muse-color.svg'

export type CharacterKind = 'claude' | 'chatgpt' | 'muse' | 'gemini' | 'other' | 'person'

export function kindOf(name: string | null): CharacterKind {
  if (!name) return 'person'
  if (/claude/i.test(name)) return 'claude'
  if (/chat\s?gpt|openai/i.test(name)) return 'chatgpt'
  if (/\bmuse\b/i.test(name)) return 'muse'
  if (/gemini/i.test(name)) return 'gemini'
  return 'other'
}

type FallbackKind = 'other' | 'person'
type IllustratedKind = Exclude<CharacterKind, FallbackKind>

// Coordinates are local to each 768 × 512 cell. The desk, laptop and torso never switch frames.
const robotsByKind = {
  muse: {
    x: 0, y: 0, eyes: [[321, 142], [404, 138]],
    helmet: 'M190 0H490V153L468 177L439 207Q348 230 264 201L190 177Z',
    hand: 'M493 130H569V215L531 220Q509 292 475 275Q457 267 468 239L487 200L471 177L475 166L490 162Z',
    pivot: '478px 254px',
  },
  claude: {
    x: 768, y: 0, eyes: [[317, 143], [399, 143]],
    helmet: 'M198 0H510V165L411 214Q355 224 294 209L200 182Z',
    hand: 'M144 186H232L284 214L302 218L325 301L273 309Q268 349 220 333L202 303Z',
    pivot: '244px 309px',
  },
  chatgpt: {
    x: 0, y: 512, eyes: [[320, 132], [406, 132]],
    helmet: 'M200 0H515V165L393 211L310 207L249 169H200Z',
    hand: 'M186 172H246L255 225Q280 267 246 296Q210 315 191 253Z',
    pivot: '237px 276px',
  },
  gemini: {
    x: 768, y: 512, eyes: [[316, 131], [402, 131]],
    helmet: 'M224 0H510V173L410 210H302L224 167Z',
    hand: 'M118 196L209 202L251 232Q279 264 247 291Q212 307 177 250L118 219Z',
    pivot: '235px 268px',
  },
}

// The two poses have slightly different chest positions in the artwork.
function MuseBadge({ avatar = false }: { avatar?: boolean }) {
  return <g transform={avatar ? 'translate(375 273)' : 'translate(373 270)'}>
    <circle r="28" fill="#eefaff" stroke="#55cfff" strokeWidth="2" />
    <image href={meta} x="-24" y="-16" width="48" height="32" />
  </g>
}

function Robot({ kind }: { kind: IllustratedKind }) {
  const id = useId()
  const { x, y, eyes, hand, pivot, helmet } = robotsByKind[kind]
  return <g>
    <defs>
      <image id={id} href={robots} x={-x} y={-y} width="1536" height="1024" />
      <image id={`${id}-keys`} href={typing} x={-x} y={-y} width="1536" height="1024" />
      <clipPath id={`${id}-head`}><path d={helmet} /></clipPath>
      <clipPath id={`${id}-hand`}><path d={hand} /></clipPath>
      <clipPath id={`${id}-shoulder`}>
        <path d="M236 235Q264 208 299 229L313 282Q322 324 286 324Q258 321 245 280Z" />
      </clipPath>
      <clipPath id={`${id}-forearm`}>
        <path d="M292 289Q298 277 325 284L386 300Q419 291 445 319L457 343L415 347L301 343Q275 328 292 289Z" />
      </clipPath>
      <clipPath id={`${id}-torso`}>
        <path d="M290 232Q352 208 421 230L424 292L412 299L350 302L321 286L309 273Z" />
      </clipPath>
      <linearGradient id={`${id}-blend`} x2="0" y2="1">
        <stop offset=".88" stopColor="white" />
        <stop offset="1" stopColor="white" stopOpacity="0" />
      </linearGradient>
      <mask id={`${id}-edge`}>
        <rect x="280" y="220" width="150" height="80" fill={`url(#${id}-blend)`} />
      </mask>
      {kind === 'muse' && <radialGradient id={`${id}-lid`}>
        <stop offset=".68" stopColor="#3b3350" />
        <stop offset="1" stopColor="#3b3350" stopOpacity="0" />
      </radialGradient>}
      <clipPath id={`${id}-right`}>
        <path d="M408 221Q468 227 490 290L483 333L447 337L419 298Z" />
      </clipPath>
      {kind === 'muse' && <clipPath id={`${id}-sleeve`}>
        <path d="M419 222L473 242L492 271L472 296L427 287Z" />
      </clipPath>}
      <clipPath id={`${id}-desk`}>
        <path d="M15 231H179V338H750V377H15Z" />
      </clipPath>
      <clipPath id={`${id}-laptop`}>
        <path d="M443 334H483L521 220H700V349H444Z" />
      </clipPath>
      <radialGradient id={`${id}-shell`} cx=".51" cy=".23" r=".86">
        <stop stopColor="#fffaff" /><stop offset=".48" stopColor="#e2dbf6" /><stop offset=".84" stopColor="#9387bd" /><stop offset="1" stopColor="#41395d" />
      </radialGradient>
    </defs>
    <use href={`#${id}-keys`} clipPath={`url(#${id}-desk)`} />
    {/* Uncovered desktop and lower shell behind the moving arm. */}
    <svg x="262" y="338" width="186" height="12" viewBox="188 338 30 12" preserveAspectRatio="none">
      <use href={`#${id}-keys`} />
    </svg>
    <path d="M309 338Q275 305 287 241Q298 218 349 218Q462 212 411 338Z" fill={`url(#${id}-shell)`} />
    <rect x="326" y="190" width="65" height="43" rx="12" fill="#19182a" />
    <use href={`#${id}-keys`} clipPath={`url(#${id}-torso)`} mask={`url(#${id}-edge)`} />
    {kind === 'muse' && <MuseBadge />}
    <g className="robot-right">
      <use href={`#${id}-keys`} clipPath={`url(#${id}-right)`} />
    </g>
    {kind === 'muse' && <g className="robot-sleeve">
      <use href={`#${id}`} clipPath={`url(#${id}-sleeve)`} />
    </g>}
    <g className="robot-head">
      <use href={`#${id}`} clipPath={`url(#${id}-head)`} />
      <g className="robot-blink">
        {eyes.map(([cx, cy]) => <g key={cx} transform={`translate(${cx} ${cy})`}>
          <ellipse rx="21" ry="25" fill="#090e24" />
          <path d="M-12 1Q0 9 12 1" stroke="var(--led)" strokeWidth="5" strokeLinecap="round" fill="none" />
        </g>)}
      </g>
    </g>
    <g className="robot-arm">
      <use href={`#${id}-keys`} clipPath={`url(#${id}-shoulder)`} />
      <g className="robot-wrist">
        <g className="robot-fingers">
          <use href={`#${id}-keys`} clipPath={`url(#${id}-forearm)`} />
        </g>
      </g>
    </g>
    <g className="robot-reach" style={{ transformOrigin: pivot }}>
      <g className="robot-hand" style={{ transformOrigin: pivot }}>
        <use href={`#${id}`} clipPath={`url(#${id}-hand)`} />
        {kind === 'gemini' && <g className="robot-spark">
          <svg className="robot-star" x="119" y="85" width="103" height="109" viewBox="119 85 103 109">
            <use href={`#${id}`} />
          </svg>
        </g>}
      </g>
    </g>
    <use href={`#${id}-keys`} clipPath={`url(#${id}-laptop)`} />
    {kind === 'muse' && <g transform="translate(598 281) skewX(-16)">
      <ellipse rx="54" ry="47" fill={`url(#${id}-lid)`} />
      <image className="muse-laptop-logo" href={meta} x="-36" y="-24" width="72" height="48" />
    </g>}
  </g>
}

export function AgentCharacter({ name, size }: { name: string | null; size?: number }) {
  const kind = kindOf(name)
  if (kind === 'person' && size) return <img className="team-avatar" src={team} width={size} height={size} alt="" />
  if (kind === 'other' || kind === 'person') return <FallbackCharacter kind={kind} size={size} />
  const { x, y } = robotsByKind[kind]
  if (size) return <svg width={size} height={size} viewBox="205 0 300 300" aria-hidden="true">
    <image href={robots} x={-x} y={-y} width="1536" height="1024" />
    {kind === 'muse' && <MuseBadge avatar />}
  </svg>
  return <svg className="office-robot" viewBox="0 0 768 377" aria-hidden="true">
    <Robot kind={kind} />
  </svg>
}

export function DeskLegs({ kind }: { kind: CharacterKind }) {
  if (kind === 'person' || kind === 'other') return null
  const { x, y } = robotsByKind[kind]
  return <svg className="desk-legs" viewBox="0 376 768 121" preserveAspectRatio="none" aria-hidden="true">
    <image href={robots} x={-x} y={-y} width="1536" height="1024" />
  </svg>
}

const colors: Record<FallbackKind, [string, string]> = {
  other: ['#a6b2c6', '#5b6880'],
  person: ['#f6c453', '#a9740f'],
}

const bodies: Record<FallbackKind, string> = {
  other: 'M18 18h44a6 6 0 0 1 6 6v40a6 6 0 0 1-6 6H18a6 6 0 0 1-6-6V24a6 6 0 0 1 6-6z',
  person: 'M40 14a20 20 0 0 1 11 37c10 3 17 10 17 19H12c0-9 7-16 17-19a20 20 0 0 1 11-37z',
}

function Accessory({ kind, dark }: { kind: FallbackKind; dark: string }) {
  const line = { fill: 'none', stroke: dark, strokeWidth: 3, strokeLinecap: 'round' as const }
  if (kind === 'other') return <g {...line}><path d="M40 18V9" /><circle cx="40" cy="7" r="3" fill={dark} /></g>
  return <path d="M22 28c2-12 12-18 22-16 9 2 15 8 14 18-9-1-18-5-23-11-2 5-7 8-13 9z" fill={dark} />
}

function FallbackCharacter({ kind, size }: { kind: FallbackKind; size?: number }) {
  const [fill, dark] = colors[kind]
  return <svg className={`character character-${kind}`} width={size} height={size} viewBox={size ? "0 0 80 80" : "0 -26 160 160"} aria-hidden="true">
    <g transform={size ? undefined : "translate(40 6)"}>
      <path d={bodies[kind]} fill={fill} />
      <path d={bodies[kind]} fill="none" stroke={dark} strokeWidth="1.6" />
      <g fill="#fff" opacity=".38">
        <ellipse cx="23" cy="47" rx="4" ry="2.3" />
        <ellipse cx="57" cy="47" rx="4" ry="2.3" />
      </g>
      <g className="character-eyes" fill="#17213a">
        <circle cx="30" cy="37" r="4" />
        <circle cx="50" cy="37" r="4" />
        <circle cx="31.5" cy="35.5" r="1.4" fill="#fff" />
        <circle cx="51.5" cy="35.5" r="1.4" fill="#fff" />
      </g>
      <path d="M33 49q7 6 14 0" fill="none" stroke="#17213a" strokeWidth="2.6" strokeLinecap="round" />
      <Accessory kind={kind} dark={dark} />
    </g>
    {!size && (
      <g transform="translate(0 66)">
        <ellipse cx="80" cy="61" rx="76" ry="6" fill="#292547" opacity=".14" />
        <path d="M17 35h8v26h-8zm118 0h8v26h-8z" fill="#805443" />
        <rect x="5" y="28" width="150" height="13" rx="5" fill="#aa7053" />
        <rect x="5" y="27" width="150" height="8" rx="4" fill="#edb887" />
        <g fill={fill} stroke={dark} strokeWidth="1.5">
          <ellipse className="typing-hand" cx="104" cy="8" rx="10" ry="7" />
          <ellipse className="typing-hand" cx="58" cy="8" rx="10" ry="7" />
        </g>
        <path d="M51 6h58q4 0 3 5l-4 18H52l-4-18q-1-5 3-5" fill="#394365" />
        <rect x="47" y="28" width="66" height="4" rx="2" fill="#232c49" />
        <circle cx="80" cy="18" r="4" fill="#c6b9ff" />
        <path d="M25 21Q8 17 10 7q12 0 15 14M25 21q-3-12 9-17 4 10-9 17" fill="#43997d" />
        <path d="M25 21Q15 7 22 0q9 6 3 21" fill="#79ca94" />
        <path d="M15 18h20l-3 12H18z" fill="#ce6747" />
        <path d="M138 18q12-2 7 6l-7 2" fill="none" stroke="#ffd478" strokeWidth="3" />
        <rect x="125" y="15" width="15" height="15" rx="4" fill="#ffd478" />
      </g>
    )}
  </svg>
}
