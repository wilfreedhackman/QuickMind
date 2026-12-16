import { Link, useNavigate, useParams, useSearchParams } from 'react-router'
import { errorMessage } from '@/shared/api/errors'
import { plural } from '@/shared/lib/format'
import { Badge } from '@/shared/ui/Badge'
import { ButtonLink } from '@/shared/ui/Button'
import { Icon } from '@/shared/ui/Icon'
import { Page, PageTitle } from '@/shared/ui/Page'
import { ErrorState, Loading } from '@/shared/ui/States'
import { KIND_LABELS, type StudioWorkshop } from '../api/types'
import { useMyWorkshop, useContentItem, useDeleteWorkshop, useSaveWorkshop } from '../api/useStudio'
import { ConfirmDelete } from '../components/ConfirmDelete'
import { ContentList } from '../components/ContentList'
import { LessonForm } from '../components/LessonForm'
import { QaCardForm } from '../components/QaCardForm'
import { QuizQuestionForm } from '../components/QuizQuestionForm'
import { WorkshopForm } from '../components/WorkshopForm'

const TABS = [
  { id: 'infos', label: 'Infos' },
  { id: 'lecons', label: 'Leçons' },
  { id: 'quiz', label: 'Quiz' },
  { id: 'pas-a-pas', label: 'Pas à pas' },
] as const
type Tab = (typeof TABS)[number]['id']

/** Corriger un cours importé : infos et partage, leçons, questions de quiz, cartes pas à pas. */
export function EditWorkshopPage() {
  const id = Number(useParams().id)
  const {
    data: w,
    isPending,
    isError,
    error,
    refetch,
  } = useMyWorkshop(Number.isFinite(id) ? id : undefined)
  const [params, setParams] = useSearchParams()
  const requested = params.get('onglet')
  const tab: Tab = TABS.find((t) => t.id === requested)?.id ?? 'infos'
  const setTab = (next: Tab) =>
    setParams(next === 'infos' ? {} : { onglet: next }, { replace: true })

  if (isPending) return <Loading />
  if (isError || !w)
    return (
      <Page>
        <ErrorState
          message={errorMessage(error, 'Workshop introuvable.')}
          onRetry={() => void refetch()}
        />
      </Page>
    )

  return (
    <Page wide>
      <BackLink />
      <PageTitle
        eyebrow={
          <span className="flex items-center gap-2">
            <Badge tone={w.published ? 'success' : 'neutral'}>
              {w.published ? 'Publié' : 'Brouillon'}
            </Badge>
            {plural(w.lessonsCount, 'leçon')}
          </span>
        }
        actions={
          w.published ? (
            <ButtonLink variant="secondary" to={`/workshops/${w.slug}`}>
              <Icon name="eye" size={18} /> <span className="hidden sm:inline">Réviser</span>
            </ButtonLink>
          ) : undefined
        }
      >
        {w.title}
      </PageTitle>

      <div
        role="tablist"
        aria-label="Sections du workshop"
        className="bg-surface mb-6 flex [scrollbar-width:none] gap-1 overflow-x-auto rounded-full p-1.5"
      >
        {TABS.map((t) => (
          <button
            key={t.id}
            id={`tab-${t.id}`}
            type="button"
            role="tab"
            aria-selected={tab === t.id}
            aria-controls={`panel-${t.id}`}
            onClick={() => setTab(t.id)}
            className={`h-10 flex-1 shrink-0 rounded-full px-3 text-sm font-bold whitespace-nowrap sm:px-4 ${tab === t.id ? 'bg-fg text-bg' : 'text-muted hover:text-fg'}`}
          >
            {t.label}
            <span className="hidden sm:inline">
              {t.id === 'lecons' && ` · ${w.lessonsCount}`}
              {t.id === 'quiz' && ` · ${w.quizQuestionsCount}`}
              {t.id === 'pas-a-pas' && ` · ${w.qaCardsCount}`}
            </span>
          </button>
        ))}
      </div>

      <div role="tabpanel" id={`panel-${tab}`} aria-labelledby={`tab-${tab}`}>
        {tab === 'infos' && <InfosTab workshop={w} />}
        {tab === 'lecons' && <LessonsTab workshop={w} />}
        {tab === 'quiz' && <QuizTab workshop={w} />}
        {tab === 'pas-a-pas' && <QaTab workshop={w} />}
      </div>
    </Page>
  )
}

function BackLink() {
  return (
    <Link
      to="/mes-workshops"
      className="text-muted hover:text-fg mb-4 inline-flex items-center gap-1 text-sm font-bold"
    >
      <Icon name="arrowLeft" size={18} /> Mes workshops
    </Link>
  )
}

function InfosTab({ workshop }: { workshop: StudioWorkshop }) {
  const save = useSaveWorkshop(workshop.id)
  const del = useDeleteWorkshop()
  const navigate = useNavigate()
  return (
    <>
      <WorkshopForm
        workshop={workshop}
        submitLabel="Enregistrer"
        onSubmit={(input) => save.mutateAsync(input)}
      />
      <section className="border-line mt-10 border-t pt-6">
        <h2 className="mb-1 font-extrabold">Supprimer le cours</h2>
        <p className="text-muted mb-3 text-sm">
          Leçons, questions, cartes et progression sont supprimées, pour toi comme pour ceux qui le
          révisent depuis l’espace public. Action définitive.
        </p>
        <ConfirmDelete
          label="Supprimer le workshop"
          disabled={del.isPending}
          onConfirm={() =>
            del.mutate(workshop.id, {
              onSuccess: () => void navigate('/mes-workshops', { replace: true }),
            })
          }
        />
      </section>
    </>
  )
}

function LessonsTab({ workshop }: { workshop: StudioWorkshop }) {
  const { save, remove } = useContentItem(workshop.id, 'lessons')
  return (
    <ContentList
      items={workshop.lessons ?? []}
      noun="la leçon"
      addLabel="Ajouter une leçon"
      emptyText="Aucune leçon. Ajoute la première pour pouvoir publier."
      busy={save.isPending || remove.isPending}
      renderSummary={(l) => (
        <>
          <span className="block truncate font-bold">{l.title}</span>
          <span className="text-muted text-xs font-semibold">
            {KIND_LABELS[l.kind]} · {l.durationMinutes} min{!l.published && ' · non publiée'}
          </span>
        </>
      )}
      renderForm={(l, done) => (
        <LessonForm
          lesson={l}
          onCancel={done}
          onSubmit={(input) => save.mutateAsync({ id: l?.id, input })}
        />
      )}
      onMove={(l, to) => save.mutate({ id: l.id, input: { position: to } })}
      onDelete={(l) => remove.mutate(l.id)}
    />
  )
}

function QuizTab({ workshop }: { workshop: StudioWorkshop }) {
  const { save, remove } = useContentItem(workshop.id, 'quiz-questions')
  return (
    <ContentList
      items={workshop.quizQuestions ?? []}
      noun="la question"
      addLabel="Ajouter une question"
      emptyText="Aucune question de quiz."
      busy={save.isPending || remove.isPending}
      renderSummary={(q) => (
        <>
          <span className="block truncate font-bold">{q.prompt}</span>
          <span className="text-muted text-xs font-semibold">
            {plural(q.options.length, 'proposition')} · bonne réponse :{' '}
            {q.options.find((o) => o.isCorrect)?.label ?? '?'}
            {q.isDailyPool && ' · défi du jour'}
          </span>
        </>
      )}
      renderForm={(q, done) => (
        <QuizQuestionForm
          question={q}
          onCancel={done}
          onSubmit={(input) => save.mutateAsync({ id: q?.id, input })}
        />
      )}
      onMove={(q, to) => save.mutate({ id: q.id, input: { position: to } })}
      onDelete={(q) => remove.mutate(q.id)}
    />
  )
}

function QaTab({ workshop }: { workshop: StudioWorkshop }) {
  const { save, remove } = useContentItem(workshop.id, 'qa-cards')
  return (
    <ContentList
      items={workshop.qaCards ?? []}
      noun="la carte"
      addLabel="Ajouter une carte"
      emptyText="Aucune carte pas à pas."
      busy={save.isPending || remove.isPending}
      renderSummary={(c) => (
        <>
          <span className="block truncate font-bold">{c.shortTitle}</span>
          <span className="text-muted block truncate text-xs font-semibold">{c.question}</span>
        </>
      )}
      renderForm={(c, done) => (
        <QaCardForm
          card={c}
          onCancel={done}
          onSubmit={(input) => save.mutateAsync({ id: c?.id, input })}
        />
      )}
      onMove={(c, to) => save.mutate({ id: c.id, input: { position: to } })}
      onDelete={(c) => remove.mutate(c.id)}
    />
  )
}
