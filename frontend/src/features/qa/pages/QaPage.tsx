import { useState } from 'react'
import { useParams } from 'react-router'
import { errorMessage } from '@/shared/api/errors'
import { Badge } from '@/shared/ui/Badge'
import { Button, ButtonLink } from '@/shared/ui/Button'
import { GRADIENT_CLASS } from '@/shared/ui/gradients'
import { Icon } from '@/shared/ui/Icon'
import { IconLink } from '@/shared/ui/IconButton'
import { CodeBlock, Markdown } from '@/shared/ui/Markdown'
import { EmptyState, ErrorState, Loading } from '@/shared/ui/States'
import { plural } from '@/shared/lib/format'
import { type Verdict, useQaCards, useQaWorkshop, useReviewCard } from '../api/useQaCards'

/** US-QA-01 à 04 : questions-réponses pas à pas. */
export function QaPage() {
  const { slug = '' } = useParams()
  const workshop = useQaWorkshop(slug)
  const cards = useQaCards(slug)
  const review = useReviewCard(slug)
  const [index, setIndex] = useState(0)
  const [showHint, setShowHint] = useState(false)
  const [showAnswer, setShowAnswer] = useState(false)
  const [verdicts, setVerdicts] = useState<Record<number, Verdict>>({})
  const [finished, setFinished] = useState(false)

  const exit = `/workshops/${slug}`
  if (cards.isPending || workshop.isPending) return <Loading />
  if (cards.isError)
    return (
      <div className="p-6 pt-14">
        <ErrorState message={errorMessage(cards.error)} onRetry={() => void cards.refetch()} />
      </div>
    )
  const list = cards.data
  if (list.length === 0)
    return (
      <div className="p-6 pt-14">
        <EmptyState title="Aucune question pour ce workshop" />
      </div>
    )

  const gradient = workshop.data ? GRADIENT_CLASS[workshop.data.gradient] : 'bg-grad-blue'

  if (finished) {
    const toReview = list.filter((c) => verdicts[c.id] === 'a_revoir')
    const understood = Object.values(verdicts).filter((v) => v === 'compris').length
    return (
      <div className="mx-auto flex min-h-dvh max-w-xl flex-col gap-4 px-5 pt-14 pb-8">
        <IconLink to={exit} icon="close" label="Fermer" />
        <h1 className="text-[30px] font-extrabold tracking-tight">Série terminée</h1>
        <p className="text-muted">
          {plural(understood, 'question comprise', 'questions comprises')},{' '}
          {plural(toReview.length, 'à revoir', 'à revoir')}.
        </p>
        {toReview.length > 0 && (
          <section aria-labelledby="revoir" className="bg-surface rounded-[28px] p-5">
            <h2 id="revoir" className="mb-3 font-extrabold">
              À revoir demain
            </h2>
            <ul className="flex flex-col gap-2">
              {toReview.map((c) => (
                <li key={c.id} className="flex items-center gap-2 text-sm font-semibold">
                  <Icon name="refresh" size={16} /> {c.shortTitle}
                </li>
              ))}
            </ul>
          </section>
        )}
        <div className="mt-auto flex flex-col gap-2.5">
          <Button
            size="lg"
            onClick={() => {
              setFinished(false)
              setIndex(0)
              setShowAnswer(false)
              setShowHint(false)
            }}
          >
            Recommencer
          </Button>
          <ButtonLink to={exit} variant="outline" size="lg">
            Retour au workshop
          </ButtonLink>
        </div>
      </div>
    )
  }

  const card = list[index]
  const judge = (verdict: Verdict) => {
    review.mutate(
      { cardId: card.id, verdict },
      {
        onSuccess: () => {
          setVerdicts((v) => ({ ...v, [card.id]: verdict }))
          if (index + 1 >= list.length) setFinished(true)
          else {
            setIndex(index + 1)
            setShowAnswer(false)
            setShowHint(false)
          }
        },
      },
    )
  }

  return (
    <div className="mx-auto flex min-h-dvh max-w-2xl flex-col gap-4 px-5 pt-12 pb-8 md:pt-10">
      <div className="flex items-center justify-between gap-3">
        <IconLink to={exit} icon="close" label="Quitter le pas à pas" />
        <span className="font-bold" aria-live="polite">
          Question {index + 1}/{list.length}
        </span>
        <span className="w-12" />
      </div>
      <ol className="flex gap-1.5" aria-label="Étapes">
        {list.map((c, i) => (
          <li
            key={c.id}
            className={`h-2 flex-1 rounded-full ${i < index ? 'bg-fg' : i === index ? gradient : 'bg-surface-2'}`}
          >
            <span className="sr-only">
              {c.shortTitle}
              {i < index ? ' (fait)' : i === index ? ' (en cours)' : ''}
            </span>
          </li>
        ))}
      </ol>

      <div className={`text-on-grad flex flex-col gap-3 rounded-[28px] p-5.5 ${gradient}`}>
        <div className="flex flex-wrap gap-2">
          <Badge tone="onGradient" className="text-xs">
            {workshop.data?.title}
          </Badge>
          {card.dueForReview && (
            <Badge tone="onGradient" className="text-xs">
              À revoir
            </Badge>
          )}
        </div>
        <h1 className="text-[21px] leading-snug font-extrabold">{card.question}</h1>
      </div>

      {card.hint &&
        !showAnswer &&
        (showHint ? (
          <p className="bg-surface flex gap-2 rounded-[20px] p-4 text-sm">
            <Icon name="bulb" size={18} className="shrink-0" /> {card.hint}
          </p>
        ) : (
          <Button variant="ghost" className="self-start" onClick={() => setShowHint(true)}>
            <Icon name="bulb" size={18} /> Indice
          </Button>
        ))}

      {showAnswer ? (
        <section aria-label="Réponse" className="bg-surface flex flex-col gap-3 rounded-[28px] p-5">
          <Markdown source={card.answerMd} />
          {card.codeExample && <CodeBlock code={card.codeExample} lang={card.codeLanguage} />}
        </section>
      ) : (
        <Button size="lg" variant="secondary" onClick={() => setShowAnswer(true)}>
          Voir la réponse
        </Button>
      )}

      {review.isError && (
        <p className="text-danger text-sm font-semibold">{errorMessage(review.error)}</p>
      )}

      {showAnswer && (
        <div className="mt-auto grid grid-cols-2 gap-2.5">
          <Button
            size="lg"
            variant="outline"
            disabled={review.isPending}
            onClick={() => judge('a_revoir')}
          >
            <Icon name="refresh" size={18} /> À revoir
          </Button>
          <Button size="lg" disabled={review.isPending} onClick={() => judge('compris')}>
            <Icon name="check" size={18} /> J’ai compris
          </Button>
        </div>
      )}
    </div>
  )
}
