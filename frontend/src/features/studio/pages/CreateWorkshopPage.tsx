import { useRef, useState, type DragEvent } from 'react'
import { useNavigate, useSearchParams } from 'react-router'
import { errorMessage, fieldErrorList } from '@/shared/api/errors'
import { plural } from '@/shared/lib/format'
import { Button } from '@/shared/ui/Button'
import { SelectField, TextAreaField, InputField } from '@/shared/ui/FormField'
import { Icon } from '@/shared/ui/Icon'
import { Page, PageTitle } from '@/shared/ui/Page'
import {
  buildPrompt,
  FORMATS,
  isTpMarkdown,
  LEVELS,
  type Level,
  type WorkshopFormat,
} from '../api/prompts'
import { KIND_LABELS, type ImportPreview, type TpImportPreview } from '../api/types'
import {
  useImportTp,
  useImportWorkshop,
  usePreviewImport,
  usePreviewTpImport,
} from '../api/useStudio'
import { WorkshopPreview } from '../components/WorkshopPreview'

const MAX_BYTES = 500_000

const DIFFICULTY = ['', 'Facile', 'Moyen', 'Difficile']

/**
 * Créer un cours (ou un TP SQL) en 3 étapes : 1. copier le prompt du format choisi dans une IA,
 * 2. déposer le fichier .md obtenu (ou coller son texte), 3. vérifier l'aperçu et créer.
 */
export function CreateWorkshopPage() {
  const [params] = useSearchParams()
  const [format, setFormat] = useState<WorkshopFormat>(
    () => FORMATS.find((f) => f.id === params.get('format'))?.id ?? 'complet',
  )
  const [subject, setSubject] = useState('')
  const [level, setLevel] = useState<Level>('debutant')
  const [details, setDetails] = useState('')
  const [copied, setCopied] = useState(false)
  const prompt = buildPrompt(format, subject, level, details)

  const [markdown, setMarkdown] = useState('')
  const [fileName, setFileName] = useState<string | null>(null)
  const [fileError, setFileError] = useState<string | null>(null)
  const [dragging, setDragging] = useState(false)
  const inputRef = useRef<HTMLInputElement>(null)
  const preview = usePreviewImport()
  const create = useImportWorkshop()
  const tpPreview = usePreviewTpImport()
  const tpCreate = useImportTp()
  // Le fichier lu décide du type d'import (en-tête « type: tp-sql »), pas le format choisi.
  const isTp = isTpMarkdown(markdown)
  const current = isTp ? tpPreview : preview
  const navigate = useNavigate()

  const copy = async () => {
    try {
      await navigator.clipboard.writeText(prompt)
      setCopied(true)
      setTimeout(() => setCopied(false), 2500)
    } catch {
      setCopied(false)
    }
  }

  const analyse = (text: string) => {
    setMarkdown(text)
    create.reset()
    tpCreate.reset()
    preview.reset()
    tpPreview.reset()
    if (text.trim() === '') return
    if (isTpMarkdown(text)) tpPreview.mutate(text)
    else preview.mutate(text)
  }

  const readFile = (file: File | undefined) => {
    setFileError(null)
    if (!file) return
    if (!/\.(md|markdown|txt)$/i.test(file.name))
      return setFileError('Choisis un fichier .md (ou .txt).')
    if (file.size > MAX_BYTES) return setFileError('Fichier trop lourd : 500 Ko au plus.')
    setFileName(file.name)
    void file.text().then(analyse)
  }

  const onDrop = (e: DragEvent) => {
    e.preventDefault()
    setDragging(false)
    readFile(e.dataTransfer.files[0])
  }

  const errors = fieldErrorList(current.error, 'markdown')

  return (
    <Page wide>
      <PageTitle eyebrow="Mes workshops">Créer un cours</PageTitle>

      <ol className="flex flex-col gap-8">
        <li>
          <Step n={1} title="Choisis un format et copie le prompt" />
          <div
            role="radiogroup"
            aria-label="Format du cours"
            className="mb-4 grid gap-2.5 sm:grid-cols-2 xl:grid-cols-4"
          >
            {FORMATS.map((f) => (
              <button
                key={f.id}
                type="button"
                role="radio"
                aria-checked={format === f.id}
                onClick={() => setFormat(f.id)}
                className={`rounded-3xl border-2 p-4 text-left ${format === f.id ? 'border-fg bg-surface' : 'bg-surface border-transparent'}`}
              >
                <span className="flex items-center justify-between font-extrabold">
                  {f.title}
                  {format === f.id && <Icon name="check" size={18} />}
                </span>
                <span className="text-muted mt-1 block text-sm">{f.text}</span>
              </button>
            ))}
          </div>
          <div className="mb-4 grid gap-4 sm:grid-cols-[1fr_200px]">
            <InputField
              label={format === 'tp' ? 'Thème des données' : 'Sujet'}
              placeholder={
                format === 'tp' ? 'ex. une bibliothèque, des ventes' : 'ex. Docker et conteneurs'
              }
              value={subject}
              onChange={(e) => setSubject(e.target.value)}
            />
            <SelectField
              label="Niveau"
              value={level}
              onChange={(e) => setLevel(e.target.value as Level)}
            >
              {LEVELS.map((l) => (
                <option key={l.id} value={l.id}>
                  {l.label}
                </option>
              ))}
            </SelectField>
          </div>
          <TextAreaField
            label="Consignes (facultatif)"
            placeholder={
              format === 'tp'
                ? 'ex. insiste sur les jointures et GROUP BY'
                : 'ex. suis le programme de mon BTS SIO, insiste sur les volumes'
            }
            className="min-h-16"
            value={details}
            onChange={(e) => setDetails(e.target.value)}
          />
          <details className="bg-surface mt-4 rounded-3xl p-4">
            <summary className="cursor-pointer text-sm font-bold">Voir le prompt</summary>
            <pre className="bg-code-bg text-code-fg mt-3 max-h-80 overflow-auto rounded-2xl p-4 text-xs whitespace-pre-wrap">
              {prompt}
            </pre>
          </details>
          <div className="mt-4 flex flex-wrap items-center gap-3">
            <Button onClick={() => void copy()}>
              <Icon name={copied ? 'check' : 'book'} size={18} />{' '}
              {copied ? 'Prompt copié' : 'Copier le prompt'}
            </Button>
            <a
              href={format === 'tp' ? '/exemple-tp.md' : '/exemple-workshop.md'}
              download
              className="text-muted hover:text-fg text-sm font-bold underline underline-offset-4"
            >
              Télécharger un exemple de fichier
            </a>
          </div>
          <p className="text-muted mt-2 text-sm">
            Colle-le dans l’IA de ton choix, puis enregistre sa réponse dans un fichier .md.
          </p>
        </li>

        <li>
          <Step n={2} title="Dépose le fichier .md généré" />
          <div
            onDragOver={(e) => {
              e.preventDefault()
              setDragging(true)
            }}
            onDragLeave={() => setDragging(false)}
            onDrop={onDrop}
            className={`flex flex-col items-center gap-3 rounded-3xl border-2 border-dashed p-8 text-center ${dragging ? 'border-fg bg-surface-2' : 'border-line bg-surface'}`}
          >
            <Icon name="download" size={28} className="text-muted rotate-180" />
            <p className="font-bold">{fileName ?? 'Glisse ton fichier ici'}</p>
            <input
              ref={inputRef}
              type="file"
              accept=".md,.markdown,.txt,text/markdown,text/plain"
              className="sr-only"
              aria-label="Choisir un fichier .md"
              onChange={(e) => readFile(e.target.files?.[0])}
            />
            <Button variant="secondary" onClick={() => inputRef.current?.click()}>
              Choisir un fichier
            </Button>
          </div>
          {fileError && (
            <p role="alert" className="text-danger mt-2 text-sm font-semibold">
              {fileError}
            </p>
          )}
          <details className="mt-3">
            <summary className="text-muted cursor-pointer text-sm font-bold">
              Ou colle directement le texte
            </summary>
            <TextAreaField
              label="Contenu du fichier"
              className="mt-2 min-h-48 font-mono text-sm"
              value={markdown}
              onChange={(e) => {
                setFileName(null)
                setMarkdown(e.target.value)
              }}
              onBlur={() => analyse(markdown)}
            />
          </details>
        </li>

        <li aria-live="polite">
          <Step n={3} title="Vérifie et crée ton cours" />
          {!markdown && (
            <p className="text-muted text-sm">L’aperçu s’affiche dès que le fichier est lu.</p>
          )}
          {current.isPending && (
            <p className="text-muted text-sm">
              {isTp ? 'Vérification du SQL dans le bac à sable…' : 'Analyse du fichier…'}
            </p>
          )}
          {current.isError && (
            <div role="alert" className="bg-surface rounded-3xl p-4">
              <p className="text-danger mb-2 font-bold">Le fichier ne respecte pas le format :</p>
              {errors.length > 0 ? (
                <ul className="flex list-disc flex-col gap-1 pl-5 text-sm">
                  {errors.map((e) => (
                    <li key={e}>{e}</li>
                  ))}
                </ul>
              ) : (
                <p className="text-sm">{errorMessage(current.error)}</p>
              )}
              <p className="text-muted mt-3 text-sm">
                Corrige ces lignes, ou demande à l’IA de respecter le format, puis redépose le
                fichier.
              </p>
            </div>
          )}
          {isTp && tpPreview.data && (
            <TpImportSummary
              data={tpPreview.data}
              creating={tpCreate.isPending}
              error={tpCreate.isError ? errorMessage(tpCreate.error) : null}
              onCreate={() =>
                tpCreate.mutate(markdown, {
                  onSuccess: (tp) => void navigate(`/tp/${tp.slug}/exercices/1`),
                })
              }
            />
          )}
          {!isTp && preview.data && (
            <ImportSummary
              data={preview.data}
              creating={create.isPending}
              error={create.isError ? errorMessage(create.error) : null}
              onCreate={() =>
                create.mutate(markdown, {
                  onSuccess: (w) =>
                    void navigate(`/workshops/${w.slug}`, { state: { created: true } }),
                })
              }
            />
          )}
        </li>
      </ol>
    </Page>
  )
}

function TpImportSummary({
  data,
  creating,
  error,
  onCreate,
}: {
  data: TpImportPreview
  creating: boolean
  error: string | null
  onCreate: () => void
}) {
  return (
    <div className="flex flex-col gap-4">
      <div className="bg-surface rounded-3xl p-5">
        <p className="text-muted text-xs font-bold tracking-wide uppercase">
          TP SQL · {DIFFICULTY[data.difficulty]} · {data.durationMinutes} min
        </p>
        <p className="mt-1 text-xl font-extrabold">{data.title}</p>
        <p className="text-muted mt-1 text-sm">{data.summary}</p>
        <p className="mt-3 text-sm font-bold">
          Tables : {data.tables.map((t) => `${t.name} (${t.columns.length})`).join(', ')}
        </p>
      </div>
      <p className="text-success flex items-center gap-2 text-sm font-bold">
        <Icon name="check" size={18} /> Schéma, données et{' '}
        {plural(data.exercises.length, 'solution')} vérifiés dans le bac à sable.
      </p>
      <ol className="bg-surface flex flex-col gap-1 rounded-3xl p-4 text-sm">
        {data.exercises.map((e, i) => (
          <li key={`${i}-${e.title}`} className="flex justify-between gap-3">
            <span className="truncate font-semibold">
              {i + 1}. {e.title}
            </span>
            <span className="text-muted shrink-0">
              {plural(e.hintsCount, 'indice')} · {e.maxPoints} pts
            </span>
          </li>
        ))}
      </ol>
      <p className="text-muted text-sm">
        Ton TP sera privé et apparaîtra dans « TP SQL ». Tu pourras le partager dans l’espace public
        depuis « Mes workshops ».
      </p>
      {error && (
        <p role="alert" className="text-danger text-sm font-semibold">
          {error}
        </p>
      )}
      <Button size="lg" className="self-start" disabled={creating} onClick={onCreate}>
        <Icon name="plus" size={18} /> {creating ? 'Création…' : 'Créer le TP'}
      </Button>
    </div>
  )
}

function Step({ n, title }: { n: number; title: string }) {
  return (
    <h2 className="mb-3 flex items-center gap-3 text-lg font-extrabold">
      <span
        className="bg-fg text-bg flex size-8 shrink-0 items-center justify-center rounded-full text-sm"
        aria-hidden="true"
      >
        {n}
      </span>
      {title}
    </h2>
  )
}

function ImportSummary({
  data,
  creating,
  error,
  onCreate,
}: {
  data: ImportPreview
  creating: boolean
  error: string | null
  onCreate: () => void
}) {
  return (
    <div className="grid gap-6 lg:grid-cols-[320px_1fr] lg:items-start">
      <WorkshopPreview
        title={data.title}
        description={data.description}
        gradient={data.gradient}
        illustration={data.illustration}
        lessonsCount={data.lessons.length}
        durationMinutes={data.durationMinutes}
      />
      <div className="flex flex-col gap-4">
        <p className="font-bold">
          {plural(data.lessons.length, 'leçon')} · {plural(data.quizQuestions.length, 'question')}{' '}
          de quiz · {plural(data.qaCards.length, 'carte')} pas à pas
        </p>
        {data.lessons.length > 0 && (
          <ol className="bg-surface flex flex-col gap-1 rounded-3xl p-4 text-sm">
            {data.lessons.map((l, i) => (
              <li key={`${i}-${l.title}`} className="flex justify-between gap-3">
                <span className="truncate font-semibold">
                  {i + 1}. {l.title}
                </span>
                <span className="text-muted shrink-0">
                  {KIND_LABELS[l.kind]} · {l.durationMinutes} min
                </span>
              </li>
            ))}
          </ol>
        )}
        <p className="text-muted text-sm">
          Ton cours sera privé : toi seul le verras. Tu pourras le partager dans l’espace public
          depuis « Mes workshops ».
        </p>
        {error && (
          <p role="alert" className="text-danger text-sm font-semibold">
            {error}
          </p>
        )}
        <Button size="lg" className="self-start" disabled={creating} onClick={onCreate}>
          <Icon name="plus" size={18} /> {creating ? 'Création…' : 'Créer le cours'}
        </Button>
      </div>
    </div>
  )
}
