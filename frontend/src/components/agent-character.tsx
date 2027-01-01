import { useId } from 'react'
import muse from '../assets/assistants/muse.webp'
import chatgpt from '../assets/assistants/chatgpt.webp'
import gemini from '../assets/assistants/gemini.webp'
import claude from '../assets/assistants/claude.webp'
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

// Coordinates follow the 1024 × 1024 artwork. The desk stays fixed as the head dips.
const portraits = {
  muse: {
    arm: ['#77e0ff', '#1171dc'], deskY: 687, laptop: [410, 706],
    prop: 'M0 295H259L265 350H307L357 627L317 673H0Z',
    wood: null,
    src: muse, eyeY: 322, eyes: [{ x: 410, lid: '#4ab6f2' }, { x: 576, lid: '#6ae0ea' }],
    head: 'M0 0H1024V473H711Q638 563 495 556H352L305 350L258 346V300H0Z',
    base: 'M0 300H252V349H305L330 478H1024V807H888L898 955Q892 973 860 960L851 929H822L805 807H223L202 929H172L163 964H130L126 955L141 807H0Z',
  },
  claude: {
    arm: ['#ff9e6c', '#c65037'], deskY: 684, laptop: [438, 738],
    prop: 'M70 496H374L405 589L441 596L422 704L293 722L130 706Z',
    wood: 'M59 748L127 684H398V748Z',
    src: claude, eyeY: 350, eyes: [{ x: 432, lid: '#e99072' }, { x: 576, lid: '#ed9979' }],
    head: 'M0 0H1024V500H690Q512 629 339 500H188V488H0Z',
    base: 'M0 500H1024V806H898L909 955Q899 972 871 960L864 929H833L814 806H212L191 929H159L152 962H119L115 955L129 806H0Z',
  },
  chatgpt: {
    arm: ['#30d6b5', '#01686d'], deskY: 685, laptop: [425, 723],
    prop: 'M80 355H200L275 538L368 501V672L398 677V700L357 759L151 751L192 682H80Z',
    wood: 'M140 762V685H401L367 762Z',
    src: chatgpt, eyeY: 341, eyes: [{ x: 441, lid: '#0fb399' }, { x: 582, lid: '#25c799' }],
    head: 'M0 0H1024V490H690Q512 641 342 501L279 473L213 433V327H0Z',
    base: 'M0 682H276L298 643L269 547L339 505V489H1024V807H890L902 955Q896 971 862 960L857 929H827L805 807H216L196 929H163L155 962H122L119 955L131 807H0Z',
  },
  gemini: {
    arm: ['#e49af9', '#4838da'], deskY: 702, laptop: [399, 681],
    prop: 'M78 480H332L368 718V733L164 755L105 732Z',
    wood: 'M93 755L148 702H370V755Z',
    src: gemini, eyeY: 386, eyes: [{ x: 432, lid: '#614aec' }, { x: 586, lid: '#a060ef' }],
    head: 'M0 0H1024V483H713L600 587H429L335 480H0Z',
    base: 'M0 482H1024V818H866L876 958Q869 978 840 965L833 934H807L784 818H231L209 934H182L173 966H144L141 960L152 818H0Z',
  },
}

// The original artwork is winking. Cover both eyes so they blink in sync.
function CharacterEyes({ kind }: { kind: IllustratedKind }) {
  const { eyes, eyeY } = portraits[kind]
  const color = kind === 'claude' ? '#805752' : '#092958'
  return eyes.map(({ x, lid }) => (
    <g key={x} transform={`translate(${x} ${eyeY})`}>
      <ellipse rx="37" ry="34" fill={lid} />
      <g className="character-pupil">
        <ellipse rx="22" ry="28" fill={color} />
        <ellipse cx="8" cy="-12" rx="6" ry="8" fill="white" />
      </g>
      <path className="character-lid" d="M-20 5Q0 -18 20 5" stroke={color} strokeWidth="11" strokeLinecap="round" fill="none" />
    </g>
  ))
}

function TypingPose({ kind, id }: { kind: IllustratedKind; id: string }) {
  const { arm, wood, deskY, laptop: [left, right] } = portraits[kind]
  return <>
    <defs>
      <radialGradient id={`${id}-arm`} cx=".6" cy=".2" r=".82">
        <stop stopColor={arm[0]} />
        <stop offset="1" stopColor={arm[1]} />
      </radialGradient>
      <linearGradient id={`${id}-wood`} x2="0" y2="1">
        <stop stopColor="#f9b870" />
        <stop offset="1" stopColor="#ffcb91" />
      </linearGradient>
    </defs>
    {/* Fill the space normally hidden behind the notebook or clipboard. */}
    {wood && <path d={wood} fill={`url(#${id}-wood)`} />}
    <g clipPath={`url(#${id}-prop)`}>
      <path d="M354 498Q319 566 345 689H448V498Z" fill={`url(#${id}-arm)`} />
    </g>
    {kind === 'muse' && <path d="M265 340Q252 459 351 551L354 439L303 348Z" fill="#368eed" />}
    <g className="typing-pose" fill={`url(#${id}-arm)`}>
      <path d={`M${left} 501C${left - 92} 468 ${left - 182} 668 ${left - 125} 695Q${left - 57} 724 ${left} 673Z`} />
      <ellipse className="typing-hand" cx={left - 26} cy={deskY - 44} rx="74" ry="56" />
      <ellipse className="typing-hand" cx={right - 12} cy={deskY - 44} rx="71" ry="54" />
    </g>
  </>
}

function DeskActivity({ kind, image }: { kind: IllustratedKind; image: string }) {
  if (kind === 'chatgpt') return <>
    <path d="M281 683H337V710L310 701Z" fill="#fff" />
    <g className="writing-hand">
      <clipPath id={`${image}-pen`}>
        <path d="M80 350H199L278 545L327 593L309 624L334 677V710L286 681H80Z" />
      </clipPath>
      <use href={`#${image}`} clipPath={`url(#${image}-pen)`} />
    </g>
  </>
  if (kind === 'claude') return <g className="book-page" opacity="0">
    <path d="M292 695L241 537Q298 486 370 506L423 671Q343 657 292 695Z" fill="#fff8ef" stroke="#dbb89d" strokeWidth="5" />
    <path d="M272 552Q317 523 365 532M280 577Q325 548 373 557M288 602Q333 573 381 582" fill="none" stroke="#e5d5c7" strokeWidth="8" strokeLinecap="round" />
  </g>
  if (kind === 'muse') return <>
    {[[166, 448], [178, 511], [190, 573]].map(([x, y], index) =>
      <g key={y} transform={`translate(${x} ${y}) rotate(-10)`}>
        <rect x="-15" y="-15" width="30" height="32" rx="4" fill="white" stroke="#c4cfdd" strokeWidth="5" />
        <path className="list-check" style={{ animationDelay: `${index * .7 - 1.4}s` }}
          d="M-9 -1L0 9L20 -18" fill="none" stroke="#288cef" strokeWidth="8" strokeLinecap="round" strokeLinejoin="round" />
      </g>)}
  </>
  return <rect className="calendar-day" x="178" y="569" width="40" height="40" rx="7" fill="#7c42e7" stroke="#5027bc" strokeWidth="7" />
}

export function AgentCharacter({ name, size }: { name: string | null; size?: number }) {
  const id = useId()
  const kind = kindOf(name)
  if (kind === 'person' && size) {
    return <img className="team-avatar" src={team} width={size} height={size} alt="" />
  }
  if (kind === 'other' || kind === 'person') return <FallbackCharacter kind={kind} size={size} />
  const { src, head, base, prop, laptop: [left, right], deskY } = portraits[kind]
  const screenWidth = right - left - 10
  if (size) return <svg width={size} height={size} viewBox="174 12 680 600" aria-hidden="true">
    <image href={src} width="1024" height="1024" />
    <CharacterEyes kind={kind} />
  </svg>

  return <svg className={`character character-${kind}`} viewBox="0 0 1024 1024" aria-hidden="true">
    <defs>
      <image id={id} href={src} width="1024" height="1024" />
      <clipPath id={`${id}-head`}><path d={head} /></clipPath>
      <clipPath id={`${id}-base`}><path d={base} /></clipPath>
      <clipPath id={`${id}-prop`}><path d={prop} /></clipPath>
      <clipPath id={`${id}-fixed`}>
        <path clipRule="evenodd" d={`M0 0H1024V1024H0Z ${prop}`} />
      </clipPath>
      <clipPath id={`${id}-screen`}>
        <path d={`M${left + 8} ${deskY - 108}h${screenWidth}l-20 141h-${screenWidth}Z`} />
      </clipPath>
    </defs>
    <ellipse cx="512" cy="949" rx="444" ry="39" fill="#292547" opacity=".13" />
    <g clipPath={`url(#${id}-base)`}>
      <use href={`#${id}`} clipPath={`url(#${id}-fixed)`} />
    </g>
    <TypingPose kind={kind} id={id} />
    <use href={`#${id}`} clipPath={`url(#${id}-screen)`} />
    <g className="character-head">
      <use href={`#${id}`} clipPath={`url(#${id}-head)`} />
      <CharacterEyes kind={kind} />
    </g>
    <g className="prop-pose">
      <g clipPath={`url(#${id}-prop)`}>
        <use href={`#${id}`} clipPath={`url(#${id}-base)`} />
      </g>
      <DeskActivity kind={kind} image={id} />
    </g>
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
