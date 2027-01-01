import { useId } from 'react'
import robots from '../assets/assistants/robots.webp'
import typing from '../assets/assistants/typing.webp'
import team from '../assets/assistants/team.webp'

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

// Both sheets use the same four 768 × 512 cells. Coordinates are local to a cell.
const robotsByKind = {
  muse: {
    x: 0, y: 0, eyes: [[321, 142], [404, 138]], typingEyes: [[362, 164], [433, 161]],
    gesture: 'M468 125H577V217H529L500 259L462 242L485 194L467 169Z',
    pivot: '494px 232px',
  },
  claude: {
    x: 768, y: 0, eyes: [[317, 143], [399, 143]], typingEyes: [[343, 162], [420, 161]],
    gesture: 'M144 175H237L277 216H301L330 299L260 323L167 301Z',
    pivot: '234px 305px',
  },
  chatgpt: {
    x: 0, y: 512, eyes: [[320, 132], [406, 132]], typingEyes: [[356, 149], [430, 147]],
    gesture: 'M179 172H248L262 232L265 286L194 286Z',
    pivot: '231px 267px',
  },
  gemini: {
    x: 768, y: 512, eyes: [[316, 131], [402, 131]], typingEyes: [[347, 149], [425, 147]],
    gesture: 'M115 86H221V196H115Z',
    pivot: '172px 145px',
  },
}

function RobotPose({ kind, working }: { kind: IllustratedKind; working: boolean }) {
  const id = useId()
  const robot = robotsByKind[kind]
  const eyes = working ? robot.typingEyes : robot.eyes
  const gesture = working ? 'M290 268L395 301L454 288L495 301L477 336L414 346L315 341Z' : robot.gesture
  const head = 'M188 0H510V120L466 175L448 210L368 217L283 210L229 180H188Z'
  return <g className={working ? 'robot-typing' : 'robot-gesture'}>
    <defs>
      <image id={id} href={working ? typing : robots} x={-robot.x} y={-robot.y} width="1536" height="1024" />
      <clipPath id={`${id}-face`}><path d={head} /></clipPath>
      <clipPath id={`${id}-hand`}><path d={gesture} /></clipPath>
      <clipPath id={`${id}-body`}>
        <path clipRule="evenodd" d={`M0 0H768V512H0Z ${head} ${gesture}`} />
      </clipPath>
    </defs>
    <use href={`#${id}`} clipPath={`url(#${id}-body)`} />
    <g className="robot-head">
      <use href={`#${id}`} clipPath={`url(#${id}-face)`} />
      <g className="robot-blink">
        {eyes.map(([x, y]) => <g key={x} transform={`translate(${x} ${y})`}>
          <ellipse rx="21" ry="25" fill="#090e24" />
          <path d="M-12 1Q0 9 12 1" stroke="var(--led)" strokeWidth="5" strokeLinecap="round" fill="none" />
        </g>)}
      </g>
    </g>
    <g className="robot-hand" style={{ transformOrigin: working ? '305px 312px' : robot.pivot }}>
      <use href={`#${id}`} clipPath={`url(#${id}-hand)`} />
    </g>
  </g>
}

export function AgentCharacter({ name, size }: { name: string | null; size?: number }) {
  const kind = kindOf(name)
  if (kind === 'person' && size) return <img className="team-avatar" src={team} width={size} height={size} alt="" />
  if (kind === 'other' || kind === 'person') return <FallbackCharacter kind={kind} size={size} />
  const { x, y } = robotsByKind[kind]
  if (size) return <svg width={size} height={size} viewBox="205 0 300 300" aria-hidden="true">
    <image href={robots} x={-x} y={-y} width="1536" height="1024" />
  </svg>
  return <svg className="office-robot" viewBox="0 0 768 377" aria-hidden="true">
    <RobotPose kind={kind} working={false} />
    <RobotPose kind={kind} working />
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
