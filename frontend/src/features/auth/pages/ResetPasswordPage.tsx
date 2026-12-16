import { zodResolver } from '@hookform/resolvers/zod'
import { useForm } from 'react-hook-form'
import { useSearchParams } from 'react-router'
import { z } from 'zod'
import { errorMessage, fieldErrors } from '@/shared/api/errors'
import { Button, ButtonLink } from '@/shared/ui/Button'
import { useResetPassword } from '../api/usePasswordReset'
import { AuthLayout } from '../components/AuthLayout'
import { TextField } from '../components/TextField'

const schema = z
  .object({
    password: z.string().min(8, 'Au moins 8 caractères.'),
    passwordConfirmation: z.string(),
  })
  .refine((v) => v.password === v.passwordConfirmation, {
    path: ['passwordConfirmation'],
    message: 'Les deux mots de passe ne correspondent pas.',
  })
type Form = z.infer<typeof schema>

/** Choix du nouveau mot de passe depuis le lien reçu par e-mail. */
export function ResetPasswordPage() {
  const [params] = useSearchParams()
  const reset = useResetPassword()
  const { register, handleSubmit, formState } = useForm<Form>({ resolver: zodResolver(schema) })
  const token = params.get('token') ?? ''
  const email = params.get('email') ?? ''
  const server = fieldErrors(reset.error)

  if (reset.isSuccess) {
    return (
      <AuthLayout title="C’est fait !" back="/connexion">
        <p className="text-muted">{reset.data.message}</p>
        <ButtonLink to="/connexion" size="lg">
          Se connecter
        </ButtonLink>
      </AuthLayout>
    )
  }

  return (
    <AuthLayout title="Nouveau mot de passe" subtitle={email} back="/connexion">
      <form
        onSubmit={handleSubmit((v) => reset.mutate({ ...v, token, email }))}
        noValidate
        className="flex flex-col gap-4"
      >
        <TextField
          label="Nouveau mot de passe"
          type="password"
          autoComplete="new-password"
          error={formState.errors.password?.message ?? server.password}
          {...register('password')}
        />
        <TextField
          label="Confirme le mot de passe"
          type="password"
          autoComplete="new-password"
          error={formState.errors.passwordConfirmation?.message}
          {...register('passwordConfirmation')}
        />
        {reset.isError && (server.email || Object.keys(server).length === 0) && (
          <p role="alert" className="text-danger text-sm font-semibold">
            {server.email ?? errorMessage(reset.error)}
          </p>
        )}
        <Button type="submit" size="lg" loading={reset.isPending} disabled={!token || !email}>
          Enregistrer
        </Button>
      </form>
    </AuthLayout>
  )
}
