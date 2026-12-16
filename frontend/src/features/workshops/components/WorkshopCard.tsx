import { Link } from 'react-router'
import { GlassIllustration } from '@/shared/ui/GlassIllustration'
import { GRADIENT_CLASS } from '@/shared/ui/gradients'
import { Icon } from '@/shared/ui/Icon'
import { plural } from '@/shared/lib/format'
import type { Workshop } from '../api/types'

/** Inclinaisons alternées des cartes empilées (voir maquette, écran Workshops). */
const ROTATIONS = [
  '-rotate-2',
  'rotate-[1.4deg]',
  '-rotate-[1.6deg]',
  'rotate-[1.8deg]',
  '-rotate-[1.2deg]',
]

interface Props {
  workshop: Workshop
  index: number
  stacked?: boolean
}

/** US-WS-01 : carte en dégradé, inclinée, illustration en verre qui dépasse en haut à droite. */
export function WorkshopCard({ workshop, index, stacked = true }: Props) {
  const done = workshop.progress?.completedLessons ?? 0
  return (
    <Link
      to={`/workshops/${workshop.slug}`}
      className={`rc-tilt text-on-grad relative block h-[190px] w-full rounded-[30px] shadow-[0_-6px_24px_rgb(0_0_0/0.18)] transition-transform duration-200 hover:-translate-y-1.5 hover:rotate-0 focus-visible:-translate-y-1.5 focus-visible:rotate-0 ${GRADIENT_CLASS[workshop.gradient]} ${ROTATIONS[index % ROTATIONS.length]} ${stacked && index > 0 ? '-mt-3.5' : ''}`}
    >
      <GlassIllustration
        kind={workshop.illustration}
        className="pointer-events-none absolute -top-7 right-0.5 size-[150px]"
      />
      <span className="absolute top-5 left-5 inline-flex items-center gap-1.5 rounded-full bg-white/60 px-3.5 py-2 text-[13px] font-semibold">
        <Icon name="book" size={15} />
        {plural(workshop.lessonsCount, 'leçon')}
        {done > 0 && <span aria-label={`${done} terminées`}>· {done} ✓</span>}
      </span>
      <span className="absolute right-5 bottom-5 left-5 flex flex-col gap-1.5">
        <span className="text-[23px] font-extrabold tracking-tight">{workshop.title}</span>
        <span className="text-on-grad-muted line-clamp-2 max-w-[300px] text-sm leading-snug">
          {workshop.description}
        </span>
        {(workshop.isMine || workshop.author) && (
          <span className="text-[13px] font-semibold">
            {workshop.isMine ? 'Ton cours' : `par ${workshop.author}`}
          </span>
        )}
      </span>
    </Link>
  )
}
