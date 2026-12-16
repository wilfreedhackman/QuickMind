import { zodResolver } from '@hookform/resolvers/zod'
import { useState } from 'react'
import { useFieldArray, useForm, useWatch } from 'react-hook-form'
import { z } from 'zod'
import { Button } from '@/shared/ui/Button'
import { CheckboxField, TextAreaField } from '@/shared/ui/FormField'
import { Icon } from '@/shared/ui/Icon'
import type { StudioQuizQuestion, QuizQuestionInput } from '../api/types'
import { applyServerErrors } from './serverErrors'

const schema = z.object({
  prompt: z.string().trim().min(5, 'Au moins 5 caractères.').max(300),
  explanation: z
    .string()
    .trim()
    .min(5, 'Explique la bonne réponse (au moins 5 caractères).')
    .max(1000),
  isDailyPool: z.boolean(),
  correct: z.coerce.number().int().min(0),
  options: z
    .array(
      z.object({
        id: z.number().optional(),
        label: z.string().trim().min(1, 'Proposition vide.').max(200),
      }),
    )
    .min(2, 'Au moins 2 propositions.')
    .max(6, 'Au plus 6 propositions.'),
})
type FormInput = z.input<typeof schema>
type FormOutput = z.output<typeof schema>
const FIELDS = ['prompt', 'explanation', 'isDailyPool', 'options'] as const

/** US-CRE-03 : question de QCM, 2 à 6 propositions, une seule bonne réponse. */
export function QuizQuestionForm({
  question,
  onSubmit,
  onCancel,
}: {
  question: StudioQuizQuestion | null
  onSubmit: (input: QuizQuestionInput) => Promise<unknown>
  onCancel: () => void
}) {
  const [formError, setFormError] = useState<string | null>(null)
  const initialOptions = question?.options ?? [
    { label: '' },
    { label: '' },
    { label: '' },
    { label: '' },
  ]
  const {
    register,
    control,
    handleSubmit,
    setValue,
    setError,
    formState: { errors, isSubmitting },
  } = useForm<FormInput, unknown, FormOutput>({
    resolver: zodResolver(schema),
    defaultValues: {
      prompt: question?.prompt ?? '',
      explanation: question?.explanation ?? '',
      isDailyPool: question?.isDailyPool ?? false,
      // Chaîne : les boutons radio comparent leur value (texte) à la valeur du champ.
      correct: String(Math.max(0, question?.options.findIndex((o) => o.isCorrect) ?? 0)),
      options: initialOptions.map((o) =>
        'id' in o ? { id: o.id, label: o.label } : { label: o.label },
      ),
    },
  })
  const { fields, append, remove } = useFieldArray({ control, name: 'options' })
  const correct = Number(useWatch({ control, name: 'correct' }))

  const removeOption = (i: number) => {
    remove(i)
    if (correct === i) setValue('correct', '0')
    else if (correct > i) setValue('correct', String(correct - 1))
  }

  const submit = handleSubmit(async (values) => {
    setFormError(null)
    try {
      await onSubmit({
        prompt: values.prompt,
        explanation: values.explanation,
        isDailyPool: values.isDailyPool,
        options: values.options.map((o, i) => ({
          ...(o.id ? { id: o.id } : {}),
          label: o.label,
          isCorrect: i === values.correct,
        })),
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
      aria-label={question ? `Modifier la question ${question.position}` : 'Nouvelle question'}
    >
      <TextAreaField
        label="Question"
        className="min-h-20"
        error={errors.prompt?.message}
        {...register('prompt')}
      />
      <fieldset className="flex flex-col gap-2">
        <legend className="mb-1 text-sm font-bold">Propositions (coche la bonne réponse)</legend>
        {fields.map((field, i) => (
          <div key={field.id} className="flex items-center gap-2">
            <input
              type="radio"
              value={i}
              aria-label={`Proposition ${i + 1} : bonne réponse`}
              className="accent-fg size-5 shrink-0"
              {...register('correct')}
            />
            <input
              aria-label={`Proposition ${i + 1}`}
              placeholder={`Proposition ${i + 1}`}
              aria-invalid={errors.options?.[i]?.label ? true : undefined}
              className={`bg-surface-2 text-fg placeholder:text-muted h-11 min-w-0 flex-1 rounded-[14px] border-2 px-3 ${errors.options?.[i]?.label ? 'border-danger' : 'border-transparent'} ${correct === i ? 'font-bold' : ''}`}
              {...register(`options.${i}.label`)}
            />
            <button
              type="button"
              disabled={fields.length <= 2}
              onClick={() => removeOption(i)}
              aria-label={`Retirer la proposition ${i + 1}`}
              className="bg-surface-2 flex size-10 shrink-0 items-center justify-center rounded-full disabled:opacity-40"
            >
              <Icon name="close" size={16} />
            </button>
          </div>
        ))}
        {(errors.options?.message || errors.options?.root?.message) && (
          <p className="text-danger text-sm font-semibold">
            {errors.options?.message ?? errors.options?.root?.message}
          </p>
        )}
        {fields.length < 6 && (
          <Button
            type="button"
            variant="ghost"
            className="self-start"
            onClick={() => append({ label: '' })}
          >
            <Icon name="plus" size={16} /> Ajouter une proposition
          </Button>
        )}
      </fieldset>
      <TextAreaField
        label="Explication"
        hint="Affichée après la réponse, juste ou fausse."
        className="min-h-20"
        error={errors.explanation?.message}
        {...register('explanation')}
      />
      <CheckboxField
        label="Utilisable dans le défi du jour"
        hint="Le défi du jour pioche 5 questions parmi celles-ci, tous workshops confondus."
        {...register('isDailyPool')}
      />
      {formError && (
        <p role="alert" className="text-danger text-sm font-semibold">
          {formError}
        </p>
      )}
      <div className="flex gap-2">
        <Button type="submit" disabled={isSubmitting}>
          {isSubmitting ? 'Enregistrement…' : 'Enregistrer la question'}
        </Button>
        <Button type="button" variant="ghost" onClick={onCancel}>
          Annuler
        </Button>
      </div>
    </form>
  )
}
