import { zodResolver } from '@hookform/resolvers/zod'
import { useForm } from 'react-hook-form'
import { Link, useNavigate } from 'react-router'
import { z } from 'zod'
import { errorMessage, fieldErrors } from '@/shared/api/errors'
import { useRegister } from '@/shared/auth/useSession'
import { Button } from '@/shared/ui/Button'
import { AuthLayout } from '../components/AuthLayout'
import { TextField } from '../components/TextField'

const schema = z
  .object({
    name: z.string().trim().min(1, 'Saisis ton nom.').max(120),
    email: z.email('Saisis une adresse e-mail valide.'),
    password: z.string().min(8, 'Au moins 8 caractères.'),
    passwordConfirmation: z.string(),
  })
  .refine((v) => v.password === v.passwordConfirmation, {
    path: ['passwordConfirmation'],
    message: 'Les deux mots de passe ne correspondent pas.',
  })
type Form = z.infer<typeof schema>

/** US-AUTH-01 : inscription, puis connexion automatique et redirection vers l'accueil. */
export function RegisterPage() {
  const navigate = useNavigate()
  const registerUser = useRegister()
  const { register, handleSubmit, formState } = useForm<Form>({ resolver: zodResolver(schema) })
  const server = fieldErrors(registerUser.error)
  const err = (k: keyof Form) => formState.errors[k]?.message ?? server[k]

  return (
    <AuthLayout title="Créer un compte" subtitle="Rejoins ta promo et commence à réviser.">
      <form
        onSubmit={handleSubmit((v) =>
          registerUser.mutate(v, { onSuccess: () => navigate('/', { replace: true }) }),
        )}
        noValidate
        className="flex flex-col gap-4"
      >
        <TextField label="Nom" autoComplete="name" error={err('name')} {...register('name')} />
        <TextField
          label="E-mail"
          type="email"
          autoComplete="email"
          error={err('email')}
          {...register('email')}
        />
        <TextField
          label="Mot de passe"
          type="password"
          autoComplete="new-password"
          error={err('password')}
          {...register('password')}
        />
        <TextField
          label="Confirme le mot de passe"
          type="password"
          autoComplete="new-password"
          error={err('passwordConfirmation')}
          {...register('passwordConfirmation')}
        />
        {registerUser.isError && Object.keys(server).length === 0 && (
          <p role="alert" className="text-danger text-sm font-semibold">
            {errorMessage(registerUser.error)}
          </p>
        )}
        <Button type="submit" size="lg" loading={registerUser.isPending} className="mt-2">
          Créer mon compte
        </Button>
      </form>
      <p className="text-muted text-center text-sm font-semibold">
        Déjà inscrit ?{' '}
        <Link to="/connexion" className="text-fg underline underline-offset-4">
          Se connecter
        </Link>
      </p>
    </AuthLayout>
  )
}
