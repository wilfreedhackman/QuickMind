import { useEffect, useRef, useState } from 'react'
import { useParams } from 'react-router'
import { errorMessage } from '@/shared/api/errors'
import { useSession } from '@/shared/auth/useSession'
import { Badge } from '@/shared/ui/Badge'
import { Button, ButtonLink } from '@/shared/ui/Button'
import { GlassIllustration } from '@/shared/ui/GlassIllustration'
import { GRADIENT_CLASS } from '@/shared/ui/gradients'
import { Icon } from '@/shared/ui/Icon'
import { IconLink } from '@/shared/ui/IconButton'
import { ProgressBar } from '@/shared/ui/ProgressBar'
import { ErrorState, Loading } from '@/shared/ui/States'
import { formatClock } from '@/shared/lib/format'
import {
  type Correction,
  type QuizAttempt,
  type QuizResult,
  useAnswer,
  useFinishQuiz,
  useStartQuiz,
} from '../api/useQuiz'
import { QuizOption, type OptionState } from '../components/QuizOption'

const LETTERS = ['A', 'B', 'C', 'D', 'E', 'F']

/** Quiz d'un workshop (/workshops/:slug/quiz). */
export function QuizPage() {
  const { slug = '' } = useParams()
  return <QuizRunner slug={slug} />
}

/** Défi du jour (/defi-du-jour) : même écran, questions de tous les workshops, +25 points. */
export function DailyChallengePage() {
  return <QuizRunner slug={null} />
}

function QuizRunner({ slug }: { slug: string | null }) {
  const start = useStartQuiz()
  const [round, setRound] = useState(0)
  const startRef = useRef(start.mutate)

  useEffect(() => {
    startRef.current(slug)
  }, [slug, round])

  const exit = slug ? `/workshops/${slug}` : '/'
  if (start.isError)
    return (
      <div className="mx-auto max-w-xl p-6 pt-14">
        <ErrorState message={errorMessage(start.error)} />
        <ButtonLink to={exit} className="mt-4">
          Retour
        </ButtonLink>
      </div>
    )
  if (!start.data || start.isPending) return <Loading label="Préparation du quiz…" />
  return (
    <QuizPlay
      key={start.data.id}
      attempt={start.data}
      exit={exit}
      onRetry={() => setRound((r) => r + 1)}
    />
  )
}

function QuizPlay({
  attempt,
  exit,
  onRetry,
}: {
  attempt: QuizAttempt
  exit: string
  onRetry: () => void
}) {
  const [index, setIndex] = useState(0)
  const [picked, setPicked] = useState<number | null>(null)
  const [correction, setCorrection] = useState<Correction | null>(null)
  const [remaining, setRemaining] = useState(attempt.timeLimitSeconds)
  const answer = useAnswer(attempt.id)
  const finish = useFinishQuiz(attempt.id)
  const total = attempt.questions.length
  const question = attempt.questions[index]
  const gradient = attempt.workshop ? GRADIENT_CLASS[attempt.workshop.gradient] : 'bg-grad-violet'

  // Minuteur global : à zéro, le quiz se termine avec les réponses déjà données.
  useEffect(() => {
    if (finish.data || finish.isPending) return
    if (remaining <= 0) {
      finish.mutate()
      return
    }
    const t = setTimeout(() => setRemaining((r) => r - 1), 1000)
    return () => clearTimeout(t)
  }, [remaining, finish])

  if (finish.data) return <Result result={finish.data} attempt={attempt} onRetry={onRetry} />

  const pick = (optionId: number) => {
    if (correction || answer.isPending) return
    setPicked(optionId)
    answer.mutate({ questionId: question.id, optionId }, { onSuccess: setCorrection })
  }
  const next = () => {
    if (index + 1 >= total) {
      finish.mutate()
      return
    }
    setIndex(index + 1)
    setPicked(null)
    setCorrection(null)
  }
  const stateOf = (optionId: number): OptionState => {
    if (!correction) return picked === optionId ? 'selected' : 'idle'
    if (optionId === correction.correctOptionId) return 'correct'
    if (optionId === picked) return 'wrong'
    return 'dimmed'
  }

  return (
    <div className="mx-auto flex min-h-dvh max-w-2xl flex-col gap-4 px-5 pt-12 pb-8 md:pt-10">
      <div className="flex items-center justify-between">
        <IconLink to={exit} icon="close" label="Quitter le quiz" />
        <span className="font-bold" aria-live="polite">
          Question {index + 1}/{total}
        </span>
        <span
          className="bg-surface-2 inline-flex h-10 items-center gap-1.5 rounded-full px-3.5 text-sm font-bold"
          aria-label={`Temps restant : ${formatClock(remaining)}`}
        >
          <Icon name="clock" size={16} />
          {formatClock(remaining)}
        </span>
      </div>
      <ProgressBar
        value={index + (correction ? 1 : 0)}
        max={total}
        label="Progression du quiz"
        fillClass={gradient}
      />

      <div
        className={`text-on-grad relative mt-4 flex min-h-[190px] flex-col justify-end gap-2.5 rounded-[28px] p-5.5 ${gradient}`}
      >
        <GlassIllustration
          kind={attempt.workshop?.illustration ?? 'bulb'}
          className="absolute -top-8 right-0 size-28"
        />
        <Badge tone="onGradient" className="self-start text-xs">
          {attempt.workshop?.title ?? 'Défi du jour'}
        </Badge>
        <h1 className="text-[21px] leading-snug font-extrabold">{question.prompt}</h1>
      </div>

      <div className="flex flex-col gap-2.5" role="group" aria-label="Propositions">
        {question.options.map((o, i) => (
          <QuizOption
            key={o.id}
            letter={LETTERS[i]}
            label={o.label}
            state={stateOf(o.id)}
            disabled={!!correction || answer.isPending}
            onPick={() => pick(o.id)}
          />
        ))}
      </div>

      <div aria-live="polite" className="min-h-[48px] text-sm font-semibold">
        {correction && (
          <p className={correction.isCorrect ? 'text-success' : 'text-danger'}>
            <span className="inline-flex items-center gap-1.5 font-extrabold">
              <Icon name={correction.isCorrect ? 'check' : 'close'} size={16} />
              {correction.isCorrect ? 'Bonne réponse !' : 'Pas tout à fait.'}
            </span>{' '}
            <span className="text-fg font-medium">{correction.explanation}</span>
          </p>
        )}
        {answer.isError && <p className="text-danger">{errorMessage(answer.error)}</p>}
      </div>

      <Button
        size="lg"
        className="mt-auto"
        disabled={!correction}
        loading={finish.isPending}
        onClick={next}
      >
        {index + 1 >= total ? 'Voir mon résultat' : 'Question suivante'}
      </Button>
    </div>
  )
}

function Result({
  result,
  attempt,
  onRetry,
}: {
  result: QuizResult
  attempt: QuizAttempt
  onRetry: () => void
}) {
  const { data: user } = useSession()
  const gradient = attempt.workshop ? GRADIENT_CLASS[attempt.workshop.gradient] : 'bg-grad-violet'
  return (
    <div className="mx-auto flex min-h-dvh max-w-md flex-col items-center gap-3.5 px-6 pt-16 pb-8 text-center">
      <div className="relative flex size-60 items-center justify-center" aria-hidden="true">
        <div className={`absolute inset-8 rounded-full opacity-70 blur-[30px] ${gradient}`} />
        <GlassIllustration kind="planet" className="relative size-48" />
      </div>
      <h1 className="text-[30px] font-extrabold tracking-tight">
        {result.accuracy >= 0.5
          ? `Bien joué, ${user?.name.split(' ')[0] ?? ''} !`
          : 'Continue comme ça !'}
      </h1>
      <p className="text-muted">
        {attempt.workshop ? `Quiz ${attempt.workshop.title} terminé` : 'Défi du jour relevé'}
      </p>
      <p
        className="text-[64px] leading-none font-extrabold tracking-[-0.03em]"
        aria-label={`Score : ${result.score} sur ${result.maxScore}`}
      >
        {result.score}/{result.maxScore}
      </p>
      <Badge>+{result.pointsEarned} points</Badge>
      <dl className="mt-1.5 grid w-full grid-cols-3 gap-2.5">
        {[
          ['Temps', formatClock(result.durationSeconds)],
          ['Précision', `${Math.round(result.accuracy * 100)} %`],
          ['Bonnes', `${result.score}`],
        ].map(([k, v]) => (
          <div key={k} className="bg-surface rounded-[20px] px-2 py-3.5">
            <dd className="text-lg font-extrabold">{v}</dd>
            <dt className="text-muted text-xs">{k}</dt>
          </div>
        ))}
      </dl>
      <div className="mt-auto flex w-full flex-col gap-2.5 pt-6">
        <ButtonLink to={attempt.workshop ? '/workshops' : '/'} size="lg">
          {attempt.workshop ? 'Retour aux workshops' : 'Retour à l’accueil'}
        </ButtonLink>
        {attempt.workshop ? (
          <Button variant="outline" size="lg" onClick={onRetry}>
            Rejouer le quiz
          </Button>
        ) : (
          <ButtonLink to="/classement" variant="outline" size="lg">
            Voir le classement
          </ButtonLink>
        )}
      </div>
    </div>
  )
}
