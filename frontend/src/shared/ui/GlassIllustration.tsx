import { useId } from 'react'

export type GlassKind = 'db' | 'cube' | 'planet' | 'bulb' | 'shield'

interface Props {
  kind: GlassKind
  className?: string
}

/**
 * Objets 3D « en verre » des cartes (repris de la maquette, fichier Glass).
 * Purement décoratifs : aria-hidden. Les couleurs font partie de l'illustration
 * (reflets blancs et teintes pastel), identiques dans tous les thèmes.
 */
export function GlassIllustration({ kind, className = '' }: Props) {
  const uid = useId().replace(/:/g, '')
  const id = (n: string) => `${n}-${uid}`
  const url = (n: string) => `url(#${id(n)})`

  return (
    <svg viewBox="0 0 160 160" className={`block overflow-visible ${className}`} aria-hidden="true">
      <defs>
        <linearGradient id={id('body')} x1="0" y1="0" x2="1" y2="1">
          <stop offset="0" stopColor="#FFFFFF" stopOpacity="0.85" />
          <stop offset="0.5" stopColor="#EDE8FF" stopOpacity="0.35" />
          <stop offset="1" stopColor="#FFFFFF" stopOpacity="0.2" />
        </linearGradient>
        <linearGradient id={id('tint')} x1="0" y1="0" x2="1" y2="1">
          <stop offset="0" stopColor="#FFE3F6" stopOpacity="0.75" />
          <stop offset="1" stopColor="#C9E4FF" stopOpacity="0.4" />
        </linearGradient>
        <linearGradient id={id('rim')} x1="0" y1="0" x2="1" y2="1">
          <stop offset="0" stopColor="#FFFFFF" />
          <stop offset="0.6" stopColor="#FFE0F7" stopOpacity="0.95" />
          <stop offset="1" stopColor="#CFE8FF" stopOpacity="0.85" />
        </linearGradient>
        <radialGradient id={id('sphere')} cx="0.35" cy="0.3" r="0.8">
          <stop offset="0" stopColor="#FFFFFF" stopOpacity="0.95" />
          <stop offset="0.45" stopColor="#EAF2FF" stopOpacity="0.5" />
          <stop offset="1" stopColor="#D8C8FF" stopOpacity="0.4" />
        </radialGradient>
        <filter id={id('shadow')} x="-30%" y="-30%" width="160%" height="170%">
          <feDropShadow dx="0" dy="10" stdDeviation="8" floodColor="#2B1A63" floodOpacity="0.28" />
        </filter>
        <filter id={id('soft')} x="-20%" y="-20%" width="140%" height="140%">
          <feGaussianBlur stdDeviation="1.2" />
        </filter>
      </defs>
      <g filter={url('shadow')}>
        {kind === 'db' &&
          [40, 72, 104].map((y) => (
            <g key={y}>
              <path
                d={`M30 ${y} A50 14 0 0 0 130 ${y} L130 ${y + 26} A50 14 0 0 1 30 ${y + 26} Z`}
                fill={url('body')}
                stroke={url('rim')}
                strokeWidth="1.6"
              />
              <ellipse
                cx="80"
                cy={y}
                rx="50"
                ry="14"
                fill={url('tint')}
                stroke={url('rim')}
                strokeWidth="1.6"
              />
              <circle cx="114" cy={y + 18} r="3" fill="#FFFFFF" opacity="0.9" />
              <path
                d={`M38 ${y + 8} Q40 ${y + 22} 60 ${y + 30}`}
                stroke="#FFFFFF"
                strokeWidth="2.5"
                fill="none"
                opacity="0.7"
                strokeLinecap="round"
                filter={url('soft')}
              />
            </g>
          ))}
        {kind === 'cube' && (
          <>
            <polygon
              points="34,56 80,80 80,134 34,108"
              fill={url('body')}
              stroke={url('rim')}
              strokeWidth="1.6"
              strokeLinejoin="round"
            />
            <polygon
              points="80,80 126,56 126,108 80,134"
              fill={url('tint')}
              stroke={url('rim')}
              strokeWidth="1.6"
              strokeLinejoin="round"
            />
            <polygon
              points="80,30 126,56 80,80 34,56"
              fill="#FFFFFF"
              fillOpacity="0.55"
              stroke={url('rim')}
              strokeWidth="1.6"
              strokeLinejoin="round"
            />
            <path
              d="M97 93 l-7 7 l7 7 M111 86 l7 7 l-7 7 M106 84 l-4 22"
              stroke="#FFFFFF"
              strokeWidth="2.6"
              fill="none"
              strokeLinecap="round"
              strokeLinejoin="round"
            />
            <path
              d="M40 64 L40 100"
              stroke="#FFFFFF"
              strokeWidth="3"
              opacity="0.75"
              strokeLinecap="round"
              filter={url('soft')}
            />
          </>
        )}
        {kind === 'planet' && (
          <>
            <path
              transform="rotate(-18 80 84)"
              d="M10 84 A70 18 0 0 1 150 84"
              fill="none"
              stroke={url('rim')}
              strokeWidth="9"
              strokeOpacity="0.5"
            />
            <circle
              cx="80"
              cy="84"
              r="42"
              fill={url('sphere')}
              stroke={url('rim')}
              strokeWidth="1.6"
            />
            <path
              d="M56 64 Q62 52 76 48"
              stroke="#FFFFFF"
              strokeWidth="4"
              strokeLinecap="round"
              fill="none"
              opacity="0.9"
              filter={url('soft')}
            />
            <path
              transform="rotate(-18 80 84)"
              d="M10 84 A70 18 0 0 0 150 84"
              fill="none"
              stroke={url('rim')}
              strokeWidth="9"
              strokeOpacity="0.85"
            />
          </>
        )}
        {kind === 'bulb' && (
          <>
            <path
              d="M80 22 a40 40 0 0 1 24 72 c-4 3 -6 8 -6 13 v5 H62 v-5 c0 -5 -2 -10 -6 -13 A40 40 0 0 1 80 22 Z"
              fill={url('sphere')}
              stroke={url('rim')}
              strokeWidth="1.6"
            />
            <path
              d="M70 108 V86 l5 -8 l5 8 l5 -8 l5 8 V108"
              fill="none"
              stroke="#FFFFFF"
              strokeWidth="2.2"
              opacity="0.9"
              strokeLinejoin="round"
              strokeLinecap="round"
            />
            <rect
              x="62"
              y="114"
              width="36"
              height="8"
              rx="4"
              fill={url('tint')}
              stroke={url('rim')}
              strokeWidth="1.4"
            />
            <rect
              x="65"
              y="124"
              width="30"
              height="8"
              rx="4"
              fill={url('tint')}
              stroke={url('rim')}
              strokeWidth="1.4"
            />
            <path
              d="M60 46 Q66 36 78 33"
              stroke="#FFFFFF"
              strokeWidth="4"
              strokeLinecap="round"
              fill="none"
              opacity="0.9"
              filter={url('soft')}
            />
            <path
              d="M126 20 l3 8 l8 3 l-8 3 l-3 8 l-3 -8 l-8 -3 l8 -3 Z"
              fill="#FFFFFF"
              opacity="0.9"
            />
          </>
        )}
        {kind === 'shield' && (
          <>
            <path
              d="M80 22 L124 38 V78 C124 106 105 126 80 138 C55 126 36 106 36 78 V38 Z"
              fill={url('body')}
              stroke={url('rim')}
              strokeWidth="1.6"
              strokeLinejoin="round"
            />
            <path
              d="M80 34 L113 46 V78 C113 99 99 115 80 125 C61 115 47 99 47 78 V46 Z"
              fill={url('tint')}
              stroke="#FFFFFF"
              strokeOpacity="0.7"
              strokeWidth="1.2"
            />
            <path
              d="M64 80 L76 92 L98 68"
              stroke="#FFFFFF"
              strokeWidth="5"
              strokeLinecap="round"
              strokeLinejoin="round"
              fill="none"
            />
          </>
        )}
      </g>
    </svg>
  )
}
