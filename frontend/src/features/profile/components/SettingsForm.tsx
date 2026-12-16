import { zodResolver } from '@hookform/resolvers/zod'
import { useForm } from 'react-hook-form'
import { z } from 'zod'
import { errorMessage } from '@/shared/api/errors'
import type { User } from '@/shared/auth/types'
import { Button } from '@/shared/ui/Button'
import { useUpdateProfile } from '../api/useProfile'

const schema = z.object({
  name: z.string().trim().min(2, 'Au moins 2 caractères.').max(120),
  dailyGoalMinutes: z.coerce
    .number()
    .int()
    .min(5, 'Au moins 5 minutes.')
    .max(240, 'Au plus 240 minutes.'),
  reminderTime: z.string().regex(/^(\d{2}:\d{2})?$/, 'Heure invalide.'),
})
type FormInput = z.input<typeof schema>
type FormOutput = z.output<typeof schema>

const field = 'bg-surface-2 h-12 w-full rounded-2xl px-4 font-semibold'

/** US-PROF-03 : objectif quotidien, rappel, nom. */
export function SettingsForm({ user }: { user: User }) {
  const update = useUpdateProfile()
  const {
    register,
    handleSubmit,
    formState: { errors, isDirty },
    reset,
  } = useForm<FormInput, unknown, FormOutput>({
    resolver: zodResolver(schema),
    defaultValues: {
      name: user.name,
      dailyGoalMinutes: user.dailyGoalMinutes,
      reminderTime: user.reminderTime ?? '',
    },
  })

  const onSubmit = handleSubmit((v) =>
    update.mutate(
      { name: v.name, dailyGoalMinutes: v.dailyGoalMinutes, reminderTime: v.reminderTime || null },
      {
        onSuccess: (u) =>
          reset({
            name: u.name,
            dailyGoalMinutes: u.dailyGoalMinutes,
            reminderTime: u.reminderTime ?? '',
          }),
      },
    ),
  )

  return (
    <form onSubmit={(e) => void onSubmit(e)} className="flex flex-col gap-3.5" noValidate>
      <label className="flex flex-col gap-1.5 text-sm font-bold">
        Nom affiché
        <input
          className={field}
          {...register('name')}
          aria-invalid={!!errors.name}
          autoComplete="name"
        />
        {errors.name && <span className="text-danger text-xs">{errors.name.message}</span>}
      </label>
      <div className="grid grid-cols-2 gap-3">
        <label className="flex flex-col gap-1.5 text-sm font-bold">
          Objectif (min / jour)
          <input
            type="number"
            inputMode="numeric"
            min={5}
            max={240}
            step={5}
            className={field}
            {...register('dailyGoalMinutes')}
            aria-invalid={!!errors.dailyGoalMinutes}
          />
          {errors.dailyGoalMinutes && (
            <span className="text-danger text-xs">{errors.dailyGoalMinutes.message}</span>
          )}
        </label>
        <label className="flex flex-col gap-1.5 text-sm font-bold">
          Rappel quotidien
          <input
            type="time"
            className={field}
            {...register('reminderTime')}
            aria-invalid={!!errors.reminderTime}
          />
          {errors.reminderTime && (
            <span className="text-danger text-xs">{errors.reminderTime.message}</span>
          )}
        </label>
      </div>
      <label className="flex flex-col gap-1.5 text-sm font-bold">
        Langue
        <select className={field} disabled defaultValue="fr" aria-describedby="lang-note">
          <option value="fr">Français</option>
        </select>
        <span id="lang-note" className="text-muted text-xs font-medium">
          D’autres langues arriveront plus tard.
        </span>
      </label>
      {update.isError && (
        <p className="text-danger text-sm font-semibold" role="alert">
          {errorMessage(update.error)}
        </p>
      )}
      {update.isSuccess && !isDirty && (
        <p className="text-success text-sm font-semibold" role="status">
          Préférences enregistrées.
        </p>
      )}
      <Button type="submit" disabled={!isDirty} loading={update.isPending} className="self-start">
        Enregistrer
      </Button>
    </form>
  )
}
