import { Link } from 'react-router'
import { plural } from '@/shared/lib/format'
import { Icon } from '@/shared/ui/Icon'
import type { PublicTp } from '../api/types'

const DIFFICULTY: Record<number, string> = { 1: 'Facile', 2: 'Intermédiaire', 3: 'Avancé' }

/** TP SQL partagés : on les ouvre directement sur leur premier exercice non fait. */
export function PublicTpList({ tps }: { tps: PublicTp[] }) {
  return (
    <section aria-labelledby="tp-publics" className="mt-14">
      <h2 id="tp-publics" className="mb-4 text-xl font-extrabold">
        TP SQL partagés
      </h2>
      <ul className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
        {tps.map((tp) => (
          <li key={tp.id}>
            <Link
              to={`/tp/${tp.slug}/exercices/${Math.min(tp.completedExercises + 1, tp.exercisesCount)}`}
              className="bg-surface hover:bg-surface-2 flex items-center gap-3.5 rounded-3xl p-4 transition-colors"
            >
              <span className="bg-grad-violet text-on-grad flex size-12 shrink-0 items-center justify-center rounded-2xl">
                <Icon name="database" size={20} />
              </span>
              <span className="flex min-w-0 flex-1 flex-col">
                <span className="text-muted text-xs font-bold">
                  {tp.isMine ? 'Ton TP' : `par ${tp.author ?? 'un utilisateur'}`} ·{' '}
                  {DIFFICULTY[tp.difficulty] ?? `Niveau ${tp.difficulty}`}
                </span>
                <span className="truncate font-extrabold">{tp.title}</span>
                <span className="text-muted line-clamp-1 text-[13px]">{tp.summary}</span>
                <span className="text-muted text-[13px]">
                  {plural(tp.exercisesCount, 'exercice')} · {tp.durationMinutes} min
                </span>
              </span>
              <Icon name="chevronRight" className="text-muted shrink-0" />
            </Link>
          </li>
        ))}
      </ul>
    </section>
  )
}
