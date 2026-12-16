import { zodResolver } from '@hookform/resolvers/zod'
import { useState } from 'react'
import { useForm, useWatch } from 'react-hook-form'
import { z } from 'zod'
import { Button } from '@/shared/ui/Button'
import { CheckboxField, InputField, SelectField, TextAreaField } from '@/shared/ui/FormField'
import { Markdown } from '@/shared/ui/Markdown'
import { KIND_LABELS, type StudioLesson, type LessonInput } from '../api/types'
import { applyServerErrors } from './serverErrors'

const schema = z.object({
  title: z.string().trim().min(3, 'Au moins 3 caractères.').max(160),
  kind: z.enum(['cours', 'exercice', 'atelier', 'cas']),
  durationMinutes: z.coerce.number().int().min(1, 'Au moins 1 minute.').max(600),
  contentMd: z.string().trim().min(1, 'Le contenu est obligatoire.').max(50000),
  published: z.boolean(),
})
type FormInput = z.input<typeof schema>
type FormOutput = z.output<typeof schema>
const FIELDS = ['title', 'kind', 'durationMinutes', 'contentMd', 'published'] as const

/** Leçon : titre, type, durée, contenu Markdown avec aperçu. */
export function LessonForm({
  lesson,
  onSubmit,
  onCancel,
}: {
  lesson: StudioLesson | null
  onSubmit: (input: LessonInput) => Promise<unknown>
  onCancel: () => void
}) {
  const [preview, setPreview] = useState(false)
  const [formError, setFormError] = useState<string | null>(null)
  const {
    register,
    handleSubmit,
    control,
    setError,
    formState: { errors, isSubmitting },
  } = useForm<FormInput, unknown, FormOutput>({
    resolver: zodResolver(schema),
    defaultValues: {
      title: lesson?.title ?? '',
      kind: lesson?.kind ?? 'cours',
      durationMinutes: lesson?.durationMinutes ?? 15,
      contentMd: lesson?.contentMd ?? '',
      published: lesson?.published ?? true,
    },
  })

  const content = useWatch({ control, name: 'contentMd' })

  const submit = handleSubmit(async (values) => {
    setFormError(null)
    try {
      await onSubmit(values)
      onCancel()
    } catch (error) {
      setFormError(applyServerErrors(error, setError, FIELDS))
    }
  })

  return (
    <form
      onSubmit={submit}
      noValidate
      className="flex flex-col gap-4"
      aria-label={lesson ? `Modifier la leçon ${lesson.position}` : 'Nouvelle leçon'}
    >
      <InputField label="Titre de la leçon" error={errors.title?.message} {...register('title')} />
      <div className="grid gap-4 sm:grid-cols-2">
        <SelectField
          label="Type"
          hint="Exercice et atelier comptent comme de la pratique."
          error={errors.kind?.message}
          {...register('kind')}
        >
          {Object.entries(KIND_LABELS).map(([id, label]) => (
            <option key={id} value={id}>
              {label}
            </option>
          ))}
        </SelectField>
        <InputField
          label="Durée (minutes)"
          type="number"
          inputMode="numeric"
          min={1}
          error={errors.durationMinutes?.message}
          {...register('durationMinutes')}
        />
      </div>
      <div className="flex flex-col gap-2">
        <div className="flex gap-2" role="group" aria-label="Mode du contenu">
          <button
            type="button"
            aria-pressed={!preview}
            onClick={() => setPreview(false)}
            className={`h-9 rounded-full px-4 text-sm font-bold ${!preview ? 'bg-fg text-bg' : 'bg-surface-2'}`}
          >
            Écrire
          </button>
          <button
            type="button"
            aria-pressed={preview}
            onClick={() => setPreview(true)}
            className={`h-9 rounded-full px-4 text-sm font-bold ${preview ? 'bg-fg text-bg' : 'bg-surface-2'}`}
          >
            Aperçu
          </button>
        </div>
        {preview ? (
          <div className="bg-bg min-h-48 rounded-[14px] p-4">
            <Markdown source={content ?? ''} />
          </div>
        ) : (
          <TextAreaField
            label="Contenu (Markdown)"
            hint="Titres ##, listes -, `code`, **gras**, blocs ```sql, tableaux."
            className="min-h-64 font-mono text-sm"
            error={errors.contentMd?.message}
            {...register('contentMd')}
          />
        )}
      </div>
      <CheckboxField
        label="Leçon publiée"
        hint="Une leçon non publiée est masquée dans les révisions."
        {...register('published')}
      />
      {formError && (
        <p role="alert" className="text-danger text-sm font-semibold">
          {formError}
        </p>
      )}
      <div className="flex gap-2">
        <Button type="submit" disabled={isSubmitting}>
          {isSubmitting ? 'Enregistrement…' : 'Enregistrer la leçon'}
        </Button>
        <Button type="button" variant="ghost" onClick={onCancel}>
          Annuler
        </Button>
      </div>
    </form>
  )
}
