import { Link, useParams } from 'react-router'
import { errorMessage } from '@/shared/api/errors'
import { ButtonLink } from '@/shared/ui/Button'
import { GlassIllustration } from '@/shared/ui/GlassIllustration'
import { GRADIENT_CLASS } from '@/shared/ui/gradients'
import { Icon } from '@/shared/ui/Icon'
import { IconLink } from '@/shared/ui/IconButton'
import { ProgressBar } from '@/shared/ui/ProgressBar'
import { ErrorState, Loading } from '@/shared/ui/States'
import { formatDuration, LESSON_KIND_LABELS, plural } from '@/shared/lib/format'
import type { LessonSummary } from '../api/types'
import { useLessons, useWorkshop } from '../api/useWorkshops'

/** US-WS-02 : en-tête en dégradé, progression, leçons avec statut, quiz et pas à pas. */
export function WorkshopDetailPage() {
  const { slug = '' } = useParams()
  const workshop = useWorkshop(slug)
  const lessons = useLessons(slug)

  if (workshop.isPending) return <Loading />
  if (workshop.isError)
    return (
      <div className="p-6">
        <ErrorState message={errorMessage(workshop.error, 'Workshop introuvable.')} />
      </div>
    )

  const w = workshop.data
  const items = lessons.data ?? []
  const done = items.filter((l) => l.status === 'done').length
  const current = items.find((l) => l.status === 'current')

  return (
    <div className="pb-40 md:pb-16">
      <header
        className={`text-on-grad relative h-[340px] rounded-b-[36px] md:mx-10 md:mt-8 md:h-[300px] md:rounded-[36px] ${GRADIENT_CLASS[w.gradient]}`}
      >
        <div className="absolute top-12 left-5 flex gap-2 md:top-6 md:left-6">
          <IconLink
            to={w.author && !w.isMine ? '/espace-public' : '/workshops'}
            icon="arrowLeft"
            label={w.author && !w.isMine ? 'Retour à l’espace public' : 'Retour aux workshops'}
            onGradient
          />
          {w.isMine && (
            <IconLink
              to={`/mes-workshops/${w.id}`}
              icon="pencil"
              label="Modifier ce cours"
              onGradient
            />
          )}
        </div>
        <GlassIllustration
          kind={w.illustration}
          className="absolute top-12 right-1.5 size-[190px] md:top-6 md:right-10"
        />
        <div className="absolute right-5 bottom-6 left-5 flex flex-col gap-2 md:left-8">
          <span className="inline-flex items-center gap-2 self-start rounded-full bg-white/60 px-3.5 py-2 text-[13px] font-semibold">
            <Icon name="book" size={15} />
            {plural(w.lessonsCount, 'leçon')} · {formatDuration(w.durationMinutes)}
          </span>
          <h1 className="text-[30px] font-extrabold tracking-tight">{w.title}</h1>
          {!w.isMine && w.author && (
            <p className="text-[13px] font-semibold">Cours partagé par {w.author}</p>
          )}
          <p className="text-on-grad-muted max-w-xl text-[15px] leading-snug">{w.description}</p>
        </div>
      </header>

      <div className="mx-auto flex max-w-3xl flex-col gap-4 px-5 pt-6 md:px-10">
        {w.lessonsCount > 0 && (
          <>
            <div className="flex justify-between text-sm font-semibold">
              <span>Ta progression</span>
              <span className="text-muted">
                {done}/{items.length || w.lessonsCount} leçons
              </span>
            </div>
            <ProgressBar
              value={done}
              max={items.length || w.lessonsCount}
              label="Progression du workshop"
              fillClass={GRADIENT_CLASS[w.gradient]}
            />
          </>
        )}

        {w.qaCardsCount > 0 && (
          <Link
            to={`/workshops/${slug}/pas-a-pas`}
            className="border-surface-2 flex items-center gap-3.5 rounded-[22px] border-2 p-3.5"
          >
            <span
              className={`text-on-grad flex size-12 shrink-0 items-center justify-center rounded-2xl ${GRADIENT_CLASS[w.gradient]}`}
            >
              <Icon name="chat" />
            </span>
            <span className="flex min-w-0 flex-1 flex-col">
              <span className="font-bold">Questions-réponses pas à pas</span>
              <span className="text-muted text-sm">Révèle la réponse, puis évalue-toi</span>
            </span>
            <Icon name="chevronRight" />
          </Link>
        )}

        {w.lessonsCount > 0 && <h2 className="mt-3 text-xl font-extrabold">Leçons</h2>}
        {lessons.isPending && <Loading />}
        {lessons.isError && (
          <ErrorState
            message={errorMessage(lessons.error)}
            onRetry={() => void lessons.refetch()}
          />
        )}
        <ol className="flex flex-col gap-2.5">
          {items.map((l) => (
            <li key={l.id}>
              <LessonRow lesson={l} slug={slug} />
            </li>
          ))}
        </ol>
      </div>

      <div className="from-bg via-bg fixed inset-x-0 bottom-0 bg-gradient-to-t to-transparent px-5 pt-10 pb-7 md:static md:mx-auto md:max-w-3xl md:bg-none md:px-10 md:pt-6">
        <div className="flex flex-col gap-2.5 md:flex-row">
          {current && (
            <ButtonLink
              to={`/workshops/${slug}/lecons/${current.position}`}
              variant="secondary"
              size="lg"
              className="md:flex-1"
            >
              {done === 0 ? 'Commencer' : 'Reprendre'} : leçon {current.position}
            </ButtonLink>
          )}
          {w.quizQuestionsCount > 0 && (
            <ButtonLink to={`/workshops/${slug}/quiz`} size="lg" className="md:flex-1">
              Lancer le quiz du workshop
            </ButtonLink>
          )}
        </div>
      </div>
    </div>
  )
}

function LessonRow({ lesson, slug }: { lesson: LessonSummary; slug: string }) {
  const meta = `${lesson.durationMinutes} min · ${LESSON_KIND_LABELS[lesson.kind] ?? lesson.kind}`
  const icon =
    lesson.status === 'done' ? (
      <span className="bg-success text-on-status flex size-11 shrink-0 items-center justify-center rounded-full">
        <Icon name="check" size={18} strokeWidth={2.6} label="Terminée" />
      </span>
    ) : lesson.status === 'current' ? (
      <span className="bg-fg text-bg flex size-11 shrink-0 items-center justify-center rounded-full">
        <Icon name="play" size={16} label="En cours" />
      </span>
    ) : (
      <span className="bg-surface-2 text-muted flex size-11 shrink-0 items-center justify-center rounded-full">
        <Icon name="lock" size={17} label="Verrouillée" />
      </span>
    )
  const body = (
    <>
      {icon}
      <span className="flex min-w-0 flex-col gap-0.5">
        <span className="font-bold">
          {lesson.position}. {lesson.title}
        </span>
        <span className="text-muted text-sm">
          {lesson.status === 'locked' ? `Termine la leçon précédente · ${meta}` : meta}
        </span>
      </span>
    </>
  )
  if (lesson.status === 'locked') {
    return (
      <div className="bg-surface text-muted flex items-center gap-3.5 rounded-[20px] p-3.5">
        {body}
      </div>
    )
  }
  return (
    <Link
      to={`/workshops/${slug}/lecons/${lesson.position}`}
      className="bg-surface flex items-center gap-3.5 rounded-[20px] p-3.5 transition-transform hover:-translate-y-0.5"
    >
      {body}
    </Link>
  )
}
