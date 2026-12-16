import type { Workshop } from '../api/types'

const GRADIENT_CLASS: Record<Workshop['gradient'], string> = {
  blue: 'bg-grad-blue',
  pink: 'bg-grad-pink',
  green: 'bg-grad-green',
  orange: 'bg-grad-orange',
  violet: 'bg-grad-violet',
}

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
  onOpen: (workshop: Workshop) => void
}

export function WorkshopCard({ workshop, index, onOpen }: Props) {
  return (
    <button
      type="button"
      onClick={() => onOpen(workshop)}
      className={`relative block h-[190px] w-full rounded-[30px] text-left shadow-[0_-6px_24px_rgb(0_0_0/0.18)] transition-transform duration-200 hover:-translate-y-1.5 hover:rotate-0 focus-visible:outline-2 focus-visible:outline-offset-4 ${GRADIENT_CLASS[workshop.gradient]} ${ROTATIONS[index % ROTATIONS.length]} ${index > 0 ? '-mt-3.5' : ''}`}
    >
      {/* TODO(design) : illustration en verre <GlassIllustration kind={workshop.illustration} /> */}
      <span className="absolute top-5 left-5 inline-flex items-center gap-1.5 rounded-full bg-white/60 px-3.5 py-2 text-[13px] font-semibold text-[#17161c]">
        {workshop.lessonsCount} leçons
      </span>
      <span className="absolute right-5 bottom-5 left-5 flex flex-col gap-1.5">
        <span className="text-[23px] font-extrabold tracking-tight text-[#111114]">
          {workshop.title}
        </span>
        <span className="max-w-[300px] text-sm leading-snug text-[#24232a]">
          {workshop.description}
        </span>
      </span>
    </button>
  )
}
