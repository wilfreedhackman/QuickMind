import { zodResolver } from '@hookform/resolvers/zod'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { z } from 'zod'
import { Button } from '@/shared/ui/Button'
import { InputField, TextAreaField } from '@/shared/ui/FormField'
import type { StudioQaCard, QaCardInput } from '../api/types'
import { applyServerErrors } from './serverErrors'

const schema = z.object({
  shortTitle: z.string().trim().min(2, 'Au moins 2 caractères.').max(60, 'Au plus 60 caractères.'),
  question: z.string().trim().min(5, 'Au moins 5 caractères.').max(300),
  hint: z
    .string()
    .trim()
    .min(2, 'Un indice aide à réfléchir avant de révéler la réponse.')
    .max(300),
  answerMd: z.string().trim().min(5, 'Au moins 5 caractères.').max(10000),
  codeExample: z.string().max(5000),
  codeLanguage: z
    .string()
    .trim()
    .max(20)
    .regex(/^[a-z0-9+#-]*$/, 'ex. sql, bash, php'),
})
type FormInput = z.input<typeof schema>
type FormOutput = z.output<typeof schema>
const FIELDS = [
  'shortTitle',
  'question',
  'hint',
  'answerMd',
  'codeExample',
  'codeLanguage',
] as const

/** US-CRE-03 : carte de la série pas à pas (question, indice, réponse, exemple de code). */
export function QaCardForm({
  card,
  onSubmit,
  onCancel,
}: {
  card: StudioQaCard | null
  onSubmit: (input: QaCardInput) => Promise<unknown>
  onCancel: () => void
}) {
  const [formError, setFormError] = useState<string | null>(null)
  const {
    register,
    handleSubmit,
    setError,
    formState: { errors, isSubmitting },
  } = useForm<FormInput, unknown, FormOutput>({
    resolver: zodResolver(schema),
    defaultValues: {
      shortTitle: card?.shortTitle ?? '',
      question: card?.question ?? '',
      hint: card?.hint ?? '',
      answerMd: card?.answerMd ?? '',
      codeExample: card?.codeExample ?? '',
      codeLanguage: card?.codeLanguage ?? '',
    },
  })

  const submit = handleSubmit(async (v) => {
    setFormError(null)
    try {
      await onSubmit({
        ...v,
        codeExample: v.codeExample.trim() === '' ? null : v.codeExample,
        codeLanguage: v.codeLanguage === '' ? null : v.codeLanguage,
      })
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
      aria-label={card ? `Modifier la carte ${card.position}` : 'Nouvelle carte'}
    >
      <InputField
        label="Titre court"
        hint="Affiché dans la liste des cartes (60 caractères max)."
        error={errors.shortTitle?.message}
        {...register('shortTitle')}
      />
      <TextAreaField
        label="Question"
        className="min-h-20"
        error={errors.question?.message}
        {...register('question')}
      />
      <InputField label="Indice" error={errors.hint?.message} {...register('hint')} />
      <TextAreaField
        label="Réponse (Markdown)"
        className="min-h-32"
        error={errors.answerMd?.message}
        {...register('answerMd')}
      />
      <div className="grid gap-4 sm:grid-cols-[1fr_160px]">
        <TextAreaField
          label="Exemple de code (optionnel)"
          className="min-h-24 font-mono text-sm"
          error={errors.codeExample?.message}
          {...register('codeExample')}
        />
        <InputField
          label="Langage"
          placeholder="sql"
          error={errors.codeLanguage?.message}
          {...register('codeLanguage')}
        />
      </div>
      {formError && (
        <p role="alert" className="text-danger text-sm font-semibold">
          {formError}
        </p>
      )}
      <div className="flex gap-2">
        <Button type="submit" disabled={isSubmitting}>
          {isSubmitting ? 'Enregistrement…' : 'Enregistrer la carte'}
        </Button>
        <Button type="button" variant="ghost" onClick={onCancel}>
          Annuler
        </Button>
      </div>
    </form>
  )
}
