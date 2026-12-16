import { useEffect, useRef } from 'react'
import { useNavigate, useParams } from 'react-router'
import { errorMessage } from '@/shared/api/errors'
import { Badge } from '@/shared/ui/Badge'
import { Button, ButtonLink } from '@/shared/ui/Button'
import { GRADIENT_CLASS } from '@/shared/ui/gradients'
import { Icon } from '@/shared/ui/Icon'
import { IconLink } from '@/shared/ui/IconButton'
import { Markdown } from '@/shared/ui/Markdown'
import { ErrorState, Loading } from '@/shared/ui/States'
import { LESSON_KIND_LABELS } from '@/shared/lib/format'
import { useCompleteLesson, useLesson, useLessons } from '../api/useWorkshops'

/** US-WS-03 : contenu Markdown et « Marquer comme terminée ». */
export function LessonPage() {
  const { slug = '', position = '1' } = useParams()
  const navigate = useNavigate()
  const lessons = useLessons(slug)
  const summary = lessons.data?.find((l) => l.position === Number(position))
  const lesson = useLesson(summary && summary.status !== 'locked' ? summary.id : undefined)
  const complete = useCompleteLesson(slug)
  const openedAt = useRef(0)

  useEffect(() => {
    openedAt.current = Date.now()
    window.scrollTo(0, 0)
  }, [position])

  if (lessons.isPending || (summary && summary.status !== 'locked' && lesson.isPending))
    return <Loading />
  if (lessons.isError)
    return (
      <div className="p-6">
        <ErrorState message={errorMessage(lessons.error)} />
      </div>
    )
  if (!summary)
    return (
      <div className="p-6">
        <ErrorState message="Leçon introuvable." />
      </div>
    )
  if (summary.status === 'locked') {
    return (
      <div className="mx-auto flex max-w-xl flex-col gap-4 p-6 pt-14">
        <Icon name="lock" size={32} />
        <h1 className="text-2xl font-extrabold">Leçon verrouillée</h1>
        <p className="text-muted">Termine d’abord la leçon précédente pour débloquer celle-ci.</p>
        <ButtonLink to={`/workshops/${slug}`}>Retour au workshop</ButtonLink>
      </div>
    )
  }
  if (lesson.isError || !lesson.data)
    return (
      <div className="p-6">
        <ErrorState message={errorMessage(lesson.error)} />
      </div>
    )

  const l = lesson.data
  const isDone = l.status === 'done'
  const goNext = () =>
    navigate(l.nextPosition ? `/workshops/${slug}/lecons/${l.nextPosition}` : `/workshops/${slug}`)

  const markDone = () => {
    const seconds = Math.round((Date.now() - openedAt.current) / 1000)
    // Durée mesurée si plausible (≥ 1 min), sinon le serveur retient la durée estimée.
    complete.mutate(
      { id: l.id, timeSpentSeconds: seconds >= 60 ? seconds : undefined },
      { onSuccess: goNext },
    )
  }

  return (
    <article className="mx-auto max-w-3xl px-5 pt-12 pb-40 md:px-10 md:pt-10">
      <div className="mb-6 flex items-center justify-between gap-3">
        <IconLink to={`/workshops/${slug}`} icon="close" label="Retour au workshop" />
        <span className="text-muted min-w-0 truncate text-sm font-semibold">
          {l.workshop.title}
        </span>
        <span className="text-muted text-sm font-bold">
          {l.position}/{lessons.data.length}
        </span>
      </div>
      <div
        className={`text-on-grad mb-8 flex flex-col gap-2 rounded-[28px] p-6 ${GRADIENT_CLASS[l.workshop.gradient]}`}
      >
        <Badge tone="onGradient" className="self-start">
          {LESSON_KIND_LABELS[l.kind] ?? l.kind} · {l.durationMinutes} min
        </Badge>
        <h1 className="text-[28px] leading-tight font-extrabold tracking-tight">{l.title}</h1>
      </div>
      <Markdown source={l.contentMd} />

      <div className="from-bg via-bg fixed inset-x-0 bottom-0 bg-gradient-to-t to-transparent px-5 pt-10 pb-7">
        <div className="mx-auto flex max-w-3xl flex-col gap-2">
          {complete.isError && (
            <p role="alert" className="text-danger text-sm font-semibold">
              {errorMessage(complete.error)}
            </p>
          )}
          {isDone ? (
            <Button size="lg" onClick={goNext}>
              {l.nextPosition ? 'Leçon suivante' : 'Retour au workshop'}
            </Button>
          ) : (
            <Button size="lg" onClick={markDone} loading={complete.isPending}>
              <Icon name="check" /> Marquer comme terminée
            </Button>
          )}
        </div>
      </div>
    </article>
  )
}
