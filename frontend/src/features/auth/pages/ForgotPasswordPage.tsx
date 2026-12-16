import { zodResolver } from '@hookform/resolvers/zod'
import { useForm } from 'react-hook-form'
import { z } from 'zod'
import { errorMessage, fieldErrors } from '@/shared/api/errors'
import { Button, ButtonLink } from '@/shared/ui/Button'
import { useForgotPassword } from '../api/usePasswordReset'
import { AuthLayout } from '../components/AuthLayout'
import { TextField } from '../components/TextField'

const schema = z.object({ email: z.email('Saisis une adresse e-mail valide.') })

/** US-AUTH-03 : lien de réinitialisation par e-mail (valable 60 minutes). */
export function ForgotPasswordPage() {
  const forgot = useForgotPassword()
  const { register, handleSubmit, formState } = useForm<{ email: string }>({
    resolver: zodResolver(schema),
  })

  if (forgot.isSuccess) {
    return (
      <AuthLayout title="Vérifie tes e-mails" back="/connexion">
        <p className="text-muted">{forgot.data.message} Le lien est valable 60 minutes.</p>
        <ButtonLink to="/connexion" size="lg">
          Retour à la connexion
        </ButtonLink>
      </AuthLayout>
    )
  }

  return (
    <AuthLayout
      title="Mot de passe oublié"
      subtitle="Indique ton e-mail : on t’envoie un lien pour en choisir un nouveau."
      back="/connexion"
    >
      <form
        onSubmit={handleSubmit((v) => forgot.mutate(v.email))}
        noValidate
        className="flex flex-col gap-4"
      >
        <TextField
          label="E-mail"
          type="email"
          autoComplete="email"
          error={formState.errors.email?.message ?? fieldErrors(forgot.error).email}
          {...register('email')}
        />
        {forgot.isError && !fieldErrors(forgot.error).email && (
          <p role="alert" className="text-danger text-sm font-semibold">
            {errorMessage(forgot.error)}
          </p>
        )}
        <Button type="submit" size="lg" loading={forgot.isPending}>
          Envoyer le lien
        </Button>
      </form>
    </AuthLayout>
  )
}
