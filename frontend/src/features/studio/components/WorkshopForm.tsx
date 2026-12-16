import { zodResolver } from '@hookform/resolvers/zod'
import { useState } from 'react'
import { useForm, useWatch } from 'react-hook-form'
import { z } from 'zod'
import { Button } from '@/shared/ui/Button'
import { CheckboxField, InputField, SelectField, TextAreaField } from '@/shared/ui/FormField'
import { GlassIllustration } from '@/shared/ui/GlassIllustration'
import { GRADIENT_CLASS } from '@/shared/ui/gradients'
import { Icon } from '@/shared/ui/Icon'
import {
  CATEGORY_LABELS,
  GRADIENTS,
  ILLUSTRATIONS,
  type StudioWorkshop,
  type WorkshopInput,
} from '../api/types'
import { applyServerErrors } from './serverErrors'
import { WorkshopPreview } from './WorkshopPreview'

const schema = z.object({
  title: z.string().trim().min(3, 'Au moins 3 caractères.').max(120, 'Au plus 120 caractères.'),
  slug: z
    .string()
    .trim()
    .max(80)
    .regex(/^([a-z0-9]+(-[a-z0-9]+)*)?$/, 'Lettres minuscules, chiffres et tirets uniquement.'),
  description: z
    .string()
    .trim()
    .min(10, 'Au moins 10 caractères.')
    .max(500, 'Au plus 500 caractères.'),
  category: z.enum(['donnees', 'algo', 'reseaux', 'ia', 'securite']),
  gradient: z.enum(['blue', 'pink', 'green', 'orange', 'violet']),
  illustration: z.enum(['db', 'cube', 'planet', 'bulb', 'shield']),
  durationMinutes: z.coerce.number().int('Nombre entier.').min(5, 'Au moins 5 minutes.').max(6000),
  published: z.boolean(),
  isPublic: z.boolean(),
})
type FormInput = z.input<typeof schema>
type FormOutput = z.output<typeof schema>
const FIELDS = [
  'title',
  'slug',
  'description',
  'category',
  'gradient',
  'illustration',
  'durationMinutes',
  'published',
  'isPublic',
] as const

interface Props {
  workshop?: StudioWorkshop
  onSubmit: (input: WorkshopInput) => Promise<unknown>
  submitLabel: string
}

/** Infos du cours, publication et partage, avec l'aperçu de sa carte. */
export function WorkshopForm({ workshop, onSubmit, submitLabel }: Props) {
  const [formError, setFormError] = useState<string | null>(null)
  const [saved, setSaved] = useState(false)
  const {
    register,
    handleSubmit,
    setValue,
    setError,
    reset,
    control,
    formState: { errors, isSubmitting, isDirty },
  } = useForm<FormInput, unknown, FormOutput>({
    resolver: zodResolver(schema),
    defaultValues: {
      title: workshop?.title ?? '',
      slug: workshop?.slug ?? '',
      description: workshop?.description ?? '',
      category: workshop?.category ?? 'donnees',
      gradient: workshop?.gradient ?? 'blue',
      illustration: workshop?.illustration ?? 'db',
      durationMinutes: workshop?.durationMinutes ?? 60,
      published: workshop?.published ?? false,
      isPublic: workshop?.isPublic ?? false,
    },
  })
  const v = useWatch({ control })

  const submit = handleSubmit(async (values) => {
    setFormError(null)
    setSaved(false)
    try {
      await onSubmit({ ...values, slug: values.slug === '' ? null : values.slug })
      reset(values)
      setSaved(true)
    } catch (error) {
      setFormError(applyServerErrors(error, setError, FIELDS))
    }
  })

  return (
    <form
      onSubmit={submit}
      noValidate
      className="grid gap-6 lg:grid-cols-[1fr_320px] lg:items-start"
    >
      <div className="flex flex-col gap-4">
        <InputField
          label="Titre"
          placeholder="ex. Docker et conteneurs"
          error={errors.title?.message}
          {...register('title')}
        />
        <InputField
          label="Lien (optionnel)"
          placeholder="docker-et-conteneurs"
          hint={
            workshop
              ? `Adresse : /workshops/${workshop.slug}`
              : 'Laisse vide : il sera créé à partir du titre.'
          }
          error={errors.slug?.message}
          {...register('slug')}
        />
        <TextAreaField
          label="Description"
          hint="Une ou deux phrases, visibles sur la carte."
          error={errors.description?.message}
          {...register('description')}
        />
        <div className="grid gap-4 sm:grid-cols-2">
          <SelectField label="Catégorie" error={errors.category?.message} {...register('category')}>
            {Object.entries(CATEGORY_LABELS).map(([id, label]) => (
              <option key={id} value={id}>
                {label}
              </option>
            ))}
          </SelectField>
          <InputField
            label="Durée estimée (minutes)"
            type="number"
            inputMode="numeric"
            min={5}
            error={errors.durationMinutes?.message}
            {...register('durationMinutes')}
          />
        </div>

        <fieldset>
          <legend className="mb-2 text-sm font-bold">Dégradé de la carte</legend>
          <div
            className="flex flex-wrap gap-2.5"
            role="radiogroup"
            aria-label="Dégradé de la carte"
          >
            {GRADIENTS.map((g) => (
              <button
                key={g.id}
                type="button"
                role="radio"
                aria-checked={v.gradient === g.id}
                aria-label={g.label}
                onClick={() => setValue('gradient', g.id, { shouldDirty: true })}
                className={`text-on-grad flex size-12 items-center justify-center rounded-2xl ${GRADIENT_CLASS[g.id]} ${v.gradient === g.id ? 'ring-fg ring-offset-bg ring-[3px] ring-offset-2' : ''}`}
              >
                {v.gradient === g.id && <Icon name="check" size={20} />}
              </button>
            ))}
          </div>
        </fieldset>

        <fieldset>
          <legend className="mb-2 text-sm font-bold">Illustration</legend>
          <div className="flex flex-wrap gap-2.5" role="radiogroup" aria-label="Illustration">
            {ILLUSTRATIONS.map((il) => (
              <button
                key={il.id}
                type="button"
                role="radio"
                aria-checked={v.illustration === il.id}
                aria-label={il.label}
                onClick={() => setValue('illustration', il.id, { shouldDirty: true })}
                className={`bg-surface-2 flex size-14 items-center justify-center rounded-2xl ${v.illustration === il.id ? 'ring-fg ring-offset-bg ring-[3px] ring-offset-2' : ''}`}
              >
                <GlassIllustration kind={il.id} className="size-12" />
              </button>
            ))}
          </div>
        </fieldset>

        <CheckboxField
          label="Publié"
          hint="Décoché, le cours est mis de côté : tu ne le vois plus dans tes révisions."
          {...register('published')}
        />
        <CheckboxField
          label="Partager dans l’espace public"
          hint="Tous les utilisateurs pourront le trouver et le réviser. Ton nom s’affiche comme auteur."
          {...register('isPublic')}
        />

        {formError && (
          <p role="alert" className="text-danger text-sm font-semibold">
            {formError}
          </p>
        )}
        {errors.published?.message && (
          <p role="alert" className="text-danger text-sm font-semibold">
            {errors.published.message}
          </p>
        )}
        <div className="flex items-center gap-3">
          <Button type="submit" size="lg" disabled={isSubmitting || (!!workshop && !isDirty)}>
            {isSubmitting ? 'Enregistrement…' : submitLabel}
          </Button>
          {saved && !isDirty && (
            <p role="status" className="text-success flex items-center gap-1 text-sm font-bold">
              <Icon name="check" size={16} /> Enregistré
            </p>
          )}
        </div>
      </div>

      <aside className="lg:sticky lg:top-6">
        <p className="text-muted mb-2 text-sm font-bold">Aperçu de la carte</p>
        <WorkshopPreview
          title={v.title ?? ''}
          description={v.description ?? ''}
          gradient={v.gradient ?? 'blue'}
          illustration={v.illustration ?? 'db'}
          lessonsCount={workshop?.lessonsCount ?? 0}
          durationMinutes={Number(v.durationMinutes) || 0}
        />
      </aside>
    </form>
  )
}
