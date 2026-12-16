import { useState } from 'react'
import { useNavigate, useParams } from 'react-router'
import { errorMessage, httpStatus } from '@/shared/api/errors'
import { Badge } from '@/shared/ui/Badge'
import { Button, ButtonLink } from '@/shared/ui/Button'
import { Icon } from '@/shared/ui/Icon'
import { IconLink } from '@/shared/ui/IconButton'
import { Markdown } from '@/shared/ui/Markdown'
import { ErrorState, Loading } from '@/shared/ui/States'
import { plural } from '@/shared/lib/format'
import { useRevealHint, useSubmitAttempt, useTp } from '../api/useTps'
import type { TpExercise, TpVerdict } from '../api/types'
import { ResultTable } from '../components/ResultTable'
import { SchemaCards } from '../components/SchemaCards'
import { SqlEditor } from '../components/SqlEditor'
import { type LocalResult, runQuery, sqlErrorMessage } from '../sql/runQuery'
import { useTpDatabase } from '../sql/useTpDatabase'

/** US-TP-02 à 06 : un exercice de TP SQL. */
export function TpExercisePage() {
  const { slug = '', position = '1' } = useParams()
  const tp = useTp(slug)

  if (tp.isPending) return <Loading label="Chargement du TP…" />
  if (tp.isError)
    return (
      <div className="mx-auto max-w-xl p-6 pt-14">
        <ErrorState
          message={
            httpStatus(tp.error) === 403
              ? 'Termine d’abord le TP précédent.'
              : errorMessage(tp.error)
          }
        />
        <ButtonLink to="/tp" className="mt-4">
          Retour aux TP
        </ButtonLink>
      </div>
    )

  const exercise =
    tp.data.exercises.find((e) => e.position === Number(position)) ?? tp.data.exercises[0]
  return (
    <Exercise
      key={exercise.id}
      slug={slug}
      schemaSql={tp.data.schemaSql}
      seedSql={tp.data.seedSql}
      code={tp.data.author || tp.data.isMine ? null : tp.data.code}
      title={tp.data.title}
      tables={tp.data.tables}
      exercises={tp.data.exercises}
      exercise={exercise}
    />
  )
}

interface ExerciseProps {
  slug: string
  code: string | null
  title: string
  schemaSql: string
  seedSql: string
  tables: Parameters<typeof SchemaCards>[0]['tables']
  exercises: TpExercise[]
  exercise: TpExercise
}

type Output =
  | { kind: 'local'; result: LocalResult }
  | { kind: 'localError'; message: string }
  | { kind: 'verdict'; verdict: TpVerdict }
  | null

function Exercise({
  slug,
  code,
  title,
  schemaSql,
  seedSql,
  tables,
  exercises,
  exercise,
}: ExerciseProps) {
  const navigate = useNavigate()
  const storageKey = `rc.tp.${exercise.id}`
  const [sql, setSql] = useState(() => localStorage.getItem(storageKey) ?? '')
  const [output, setOutput] = useState<Output>(null)
  const [running, setRunning] = useState(false)
  const db = useTpDatabase(schemaSql, seedSql)
  const hint = useRevealHint(slug)
  const submit = useSubmitAttempt(slug)
  const next = exercises.find((e) => e.position === exercise.position + 1)
  const hintsLeft = exercise.hintsCount - exercise.revealedHints.length

  const change = (value: string) => {
    setSql(value)
    localStorage.setItem(storageKey, value)
  }

  const run = async () => {
    if (db.status !== 'ready' || !sql.trim()) return
    setRunning(true)
    try {
      setOutput({ kind: 'local', result: await runQuery(db.db, sql) })
    } catch (e) {
      setOutput({ kind: 'localError', message: sqlErrorMessage(e) })
    } finally {
      setRunning(false)
    }
  }

  const validate = () => {
    if (!sql.trim()) return
    submit.mutate(
      { exerciseId: exercise.id, sql },
      { onSuccess: (verdict) => setOutput({ kind: 'verdict', verdict }) },
    )
  }

  return (
    <div className="mx-auto flex min-h-dvh max-w-3xl flex-col gap-4 px-5 pt-12 pb-10 md:pt-10">
      <div className="flex items-center justify-between gap-3">
        <IconLink to="/tp" icon="close" label="Quitter le TP" />
        <span className="truncate font-bold">{code ? `${code} · ${title}` : title}</span>
        <span className="w-12" />
      </div>

      <nav aria-label="Exercices" className="flex gap-2 overflow-x-auto">
        {exercises.map((e) => (
          <button
            key={e.id}
            type="button"
            onClick={() => navigate(`/tp/${slug}/exercices/${e.position}`)}
            aria-current={e.id === exercise.id ? 'step' : undefined}
            aria-label={`Exercice ${e.position}${e.status === 'done' ? ', réussi' : ''}`}
            className={`flex size-11 shrink-0 items-center justify-center rounded-full text-sm font-extrabold ${e.id === exercise.id ? 'bg-fg text-bg' : e.status === 'done' ? 'bg-success text-on-status' : 'bg-surface-2'}`}
          >
            {e.status === 'done' && e.id !== exercise.id ? (
              <Icon name="check" size={16} strokeWidth={3} />
            ) : (
              e.position
            )}
          </button>
        ))}
      </nav>

      <section className="bg-surface flex flex-col gap-2.5 rounded-[28px] p-5">
        <div className="flex flex-wrap items-center gap-2">
          <Badge>Exercice {exercise.position}</Badge>
          <Badge>{exercise.maxPoints} points</Badge>
          {exercise.orderMatters && <Badge>Ordre vérifié</Badge>}
          {exercise.status === 'done' && (
            <Badge tone="success">
              <Icon name="check" size={14} /> Réussi
            </Badge>
          )}
        </div>
        <h1 className="text-[22px] font-extrabold tracking-tight">{exercise.title}</h1>
        <Markdown source={exercise.instructions} />
        {exercise.revealedHints.map((h, i) => (
          <p key={i} className="bg-surface-2 flex gap-2 rounded-2xl p-3 text-sm">
            <Icon name="bulb" size={18} className="shrink-0" /> {h}
          </p>
        ))}
      </section>

      <details className="group" open>
        <summary className="cursor-pointer text-sm font-bold">Schéma de la base</summary>
        <div className="mt-2.5">
          <SchemaCards tables={tables} />
        </div>
      </details>

      <SqlEditor
        value={sql}
        onChange={change}
        onRun={() => void run()}
        label={`Requête SQL pour l’exercice ${exercise.position}`}
      />
      <p className="text-muted -mt-2 text-xs">
        {db.status === 'loading' && 'Préparation de la base locale…'}
        {db.status === 'ready' &&
          'Exécuter teste ta requête dans ton navigateur (Ctrl + Entrée). Valider la corrige sur le serveur.'}
        {db.status === 'error' &&
          `Base locale indisponible : ${db.message}. Tu peux quand même valider.`}
      </p>

      <div className="flex flex-wrap gap-2.5">
        <Button
          variant="secondary"
          onClick={() => void run()}
          disabled={db.status !== 'ready' || !sql.trim()}
          loading={running}
        >
          <Icon name="play" size={18} /> Exécuter
        </Button>
        <Button onClick={validate} disabled={!sql.trim()} loading={submit.isPending}>
          <Icon name="check" size={18} /> Valider
        </Button>
        <Button
          variant="ghost"
          disabled={hintsLeft <= 0 || hint.isPending}
          onClick={() => hint.mutate(exercise.id)}
        >
          <Icon name="bulb" size={18} /> Indice{exercise.hintsCount > 0 ? ` (${hintsLeft})` : ''}
        </Button>
        <Button
          variant="ghost"
          onClick={() => {
            db.reset()
            setOutput(null)
          }}
          aria-label="Réinitialiser la base locale"
        >
          <Icon name="refresh" size={18} /> Réinitialiser
        </Button>
      </div>
      {hintsLeft > 0 && exercise.status !== 'done' && (
        <p className="text-muted -mt-2 text-xs">
          Chaque indice retire 25 % des points de l’exercice.
        </p>
      )}
      {(hint.isError || submit.isError) && (
        <p className="text-danger text-sm font-semibold" role="alert">
          {errorMessage(hint.error ?? submit.error)}
        </p>
      )}

      <div aria-live="polite" className="flex flex-col gap-3">
        {output?.kind === 'localError' && (
          <p className="text-danger text-sm font-semibold">Erreur SQL : {output.message}</p>
        )}
        {output?.kind === 'local' && (
          <>
            <p className="text-muted text-sm">
              {output.result.affectedRows !== undefined
                ? `${plural(output.result.affectedRows, 'ligne modifiée', 'lignes modifiées')} dans ta base locale. Réinitialise pour revenir aux données de départ.`
                : `${plural(output.result.rowCount, 'ligne')} · ${output.result.durationMs} ms (local)`}
            </p>
            <ResultTable
              columns={output.result.columns}
              rows={output.result.rows}
              caption="Résultat local"
            />
          </>
        )}
        {output?.kind === 'verdict' && (
          <VerdictPanel
            verdict={output.verdict}
            nextTo={next ? `/tp/${slug}/exercices/${next.position}` : '/tp'}
            isLast={!next}
          />
        )}
      </div>
    </div>
  )
}

function VerdictPanel({
  verdict,
  nextTo,
  isLast,
}: {
  verdict: TpVerdict
  nextTo: string
  isLast: boolean
}) {
  if (verdict.error)
    return <p className="text-danger text-sm font-semibold">Erreur : {verdict.error.message}</p>

  return (
    <>
      <div
        className={`flex flex-col gap-2 rounded-[20px] p-4 ${verdict.isCorrect ? 'bg-success text-on-status' : 'bg-danger text-on-status'}`}
      >
        <p className="flex items-center gap-2 font-extrabold">
          <Icon name={verdict.isCorrect ? 'check' : 'close'} size={18} strokeWidth={3} />
          {verdict.isCorrect
            ? `Bravo, c’est juste !${verdict.points > 0 ? ` +${verdict.points} points` : ''}`
            : 'Pas encore.'}
        </p>
        {verdict.diff && <p className="text-sm">{diffText(verdict.diff)}</p>}
      </div>
      {verdict.isCorrect && (
        <ButtonLink to={nextTo} className="self-start">
          {isLast ? 'Retour aux TP' : 'Exercice suivant'} <Icon name="chevronRight" size={18} />
        </ButtonLink>
      )}
      <p className="text-muted text-sm">
        {plural(verdict.rowCount, 'ligne')} · {verdict.durationMs} ms (serveur)
      </p>
      <ResultTable columns={verdict.columns} rows={verdict.rows} caption="Résultat de ta requête" />
    </>
  )
}

function diffText(diff: NonNullable<TpVerdict['diff']>): string {
  switch (diff.reason) {
    case 'columns':
      return `Colonnes attendues : ${diff.expected.join(', ')}. Tu renvoies : ${diff.actual.join(', ') || 'aucune'}.`
    case 'row_count':
      return `On attend ${plural(diff.expected, 'ligne')}, ta requête en renvoie ${diff.actual}.`
    case 'order':
      return 'Les bonnes lignes sont là, mais pas dans le bon ordre. Vérifie ton ORDER BY.'
    case 'values':
      return 'Le nombre de lignes est bon, mais certaines valeurs diffèrent. Vérifie tes filtres et tes calculs.'
  }
}
