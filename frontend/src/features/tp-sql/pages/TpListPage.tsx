import { useState } from 'react'
import { Link } from 'react-router'
import { errorMessage } from '@/shared/api/errors'
import { Badge } from '@/shared/ui/Badge'
import { ButtonLink } from '@/shared/ui/Button'
import { GlassIllustration } from '@/shared/ui/GlassIllustration'
import { Icon } from '@/shared/ui/Icon'
import { Page, PageTitle } from '@/shared/ui/Page'
import { ProgressBar } from '@/shared/ui/ProgressBar'
import { EmptyState, ErrorState, Loading } from '@/shared/ui/States'
import { useTps } from '../api/useTps'
import type { TpSummary } from '../api/types'

type Filter = 'all' | 'todo' | 'done'
const FILTERS: { id: Filter; label: string }[] = [
  { id: 'all', label: 'Tous' },
  { id: 'todo', label: 'À faire' },
  { id: 'done', label: 'Terminés' },
]

const DIFFICULTY: Record<number, string> = { 1: 'Facile', 2: 'Intermédiaire', 3: 'Avancé' }

const STATUS_LABEL: Record<TpSummary['status'], string> = {
  done: 'Terminé',
  in_progress: 'En cours',
  todo: 'À faire',
  locked: 'Verrouillé',
}

/** « TP2 », « Ton TP » ou « par Inès Roy ». */
function origin(tp: TpSummary) {
  if (tp.isMine) return 'Ton TP'
  return tp.author ? `par ${tp.author}` : tp.code
}

function exerciseLink(tp: TpSummary) {
  const position = Math.min(tp.completedExercises + 1, tp.exercisesCount)
  return `/tp/${tp.slug}/exercices/${tp.status === 'done' ? 1 : position}`
}

/** US-TP-01 : TP de la plateforme, puis les miens (US-CRE-05). */
export function TpListPage() {
  const tps = useTps()
  const [filter, setFilter] = useState<Filter>('all')

  const list = (tps.data ?? []).filter((t) =>
    filter === 'all' ? true : filter === 'done' ? t.status === 'done' : t.status !== 'done',
  )
  const current =
    tps.data?.find((t) => t.status === 'in_progress') ?? tps.data?.find((t) => t.status === 'todo')

  return (
    <Page wide>
      <PageTitle
        eyebrow="Pratique"
        actions={
          <ButtonLink
            to="/creer?format=tp"
            aria-label="Créer un TP SQL"
            className="max-sm:w-11 max-sm:px-0"
          >
            <Icon name="plus" size={18} /> <span className="hidden sm:inline">Créer un TP</span>
          </ButtonLink>
        }
      >
        TP SQL
      </PageTitle>
      {tps.isPending && <Loading />}
      {tps.isError && (
        <ErrorState message={errorMessage(tps.error)} onRetry={() => void tps.refetch()} />
      )}
      {tps.data && (
        <div className="flex flex-col gap-4">
          {current && (
            <Link
              to={exerciseLink(current)}
              className="bg-grad-green text-on-grad relative flex flex-col gap-2 overflow-hidden rounded-[28px] p-5 pt-6"
            >
              <GlassIllustration kind="db" className="absolute -top-2 -right-2 size-32" />
              <Badge tone="onGradient" className="self-start">
                {current.status === 'in_progress' ? 'Continuer' : 'Commencer'}
              </Badge>
              <span className="text-[22px] font-extrabold">
                {current.isMine ? current.title : `${current.code} · ${current.title}`}
              </span>
              <span className="text-on-grad-muted max-w-[260px] text-sm">{current.summary}</span>
              <ProgressBar
                value={current.completedExercises}
                max={current.exercisesCount}
                label={`Progression du ${current.code}`}
                fillClass="bg-on-grad"
                trackClass="bg-white/55"
                className="mt-2 h-2"
              />
              <span className="text-[13px] font-semibold">
                {current.completedExercises}/{current.exercisesCount} exercices ·{' '}
                {current.durationMinutes} min
              </span>
            </Link>
          )}

          <div role="group" aria-label="Filtrer les TP" className="flex gap-2">
            {FILTERS.map((f) => (
              <button
                key={f.id}
                type="button"
                aria-pressed={filter === f.id}
                onClick={() => setFilter(f.id)}
                className={`h-11 rounded-full px-4 text-sm font-bold ${filter === f.id ? 'bg-fg text-bg' : 'bg-surface-2'}`}
              >
                {f.label}
              </button>
            ))}
          </div>

          {list.length === 0 ? (
            <EmptyState
              title={
                filter === 'done' ? 'Aucun TP terminé pour l’instant' : 'Tout est fait, bravo !'
              }
            />
          ) : (
            <ul className="flex flex-col gap-2.5">
              {list.map((tp) => {
                const locked = tp.status === 'locked'
                const body = (
                  <>
                    <span
                      className={`flex size-12 shrink-0 items-center justify-center rounded-2xl ${tp.status === 'done' ? 'bg-success text-on-status' : 'bg-surface-2'}`}
                    >
                      <Icon
                        name={locked ? 'lock' : tp.status === 'done' ? 'check' : 'database'}
                        size={20}
                      />
                    </span>
                    <span className="flex min-w-0 flex-1 flex-col">
                      <span className="text-muted text-xs font-bold">
                        {origin(tp)} · {DIFFICULTY[tp.difficulty] ?? `Niveau ${tp.difficulty}`}
                      </span>
                      <span className="truncate font-extrabold">{tp.title}</span>
                      <span className="text-muted text-[13px]">
                        {tp.completedExercises}/{tp.exercisesCount} exercices · {tp.durationMinutes}{' '}
                        min
                      </span>
                    </span>
                    <span className="flex flex-col items-end gap-1">
                      <Badge tone={tp.status === 'done' ? 'success' : 'neutral'}>
                        {STATUS_LABEL[tp.status]}
                      </Badge>
                      {tp.grade !== null && <span className="text-sm font-bold">{tp.grade}</span>}
                    </span>
                  </>
                )
                return (
                  <li key={tp.id}>
                    {locked ? (
                      <div
                        className="bg-surface flex items-center gap-3.5 rounded-3xl p-4 opacity-70"
                        aria-label={`${tp.code} ${tp.title}, verrouillé : termine d’abord le TP précédent`}
                      >
                        {body}
                      </div>
                    ) : (
                      <Link
                        to={exerciseLink(tp)}
                        className="bg-surface flex items-center gap-3.5 rounded-3xl p-4"
                      >
                        {body}
                      </Link>
                    )}
                  </li>
                )
              })}
            </ul>
          )}
        </div>
      )}
    </Page>
  )
}
