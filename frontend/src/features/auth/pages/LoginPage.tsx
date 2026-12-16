import { zodResolver } from '@hookform/resolvers/zod'
import { useForm } from 'react-hook-form'
import { Link, useLocation, useNavigate } from 'react-router'
import { z } from 'zod'
import { errorMessage, fieldErrors, httpStatus } from '@/shared/api/errors'
import { useLogin } from '@/shared/auth/useSession'
import { Button } from '@/shared/ui/Button'
import { AuthLayout } from '../components/AuthLayout'
import { TextField } from '../components/TextField'

const schema = z.object({
  email: z.email('Saisis une adresse e-mail valide.'),
  password: z.string().min(1, 'Saisis ton mot de passe.'),
  remember: z.boolean(),
})
type Form = z.infer<typeof schema>

/** US-AUTH-02 : connexion (session Sanctum, « rester connecté », blocage 429). */
export function LoginPage() {
  const navigate = useNavigate()
  const location = useLocation()
  const login = useLogin()
  const { register, handleSubmit, formState } = useForm<Form>({
    resolver: zodResolver(schema),
    defaultValues: { email: '', password: '', remember: true },
  })

  const serverErrors = fieldErrors(login.error)
  const throttled = httpStatus(login.error) === 429

  const onSubmit = handleSubmit((values) =>
    login.mutate(values, {
      onSuccess: () =>
        navigate((location.state as { from?: string } | null)?.from ?? '/', { replace: true }),
    }),
  )

  return (
    <AuthLayout title="Connexion" subtitle="Content de te revoir !">
      <form onSubmit={onSubmit} noValidate className="flex flex-col gap-4">
        <TextField
          label="E-mail"
          type="email"
          autoComplete="email"
          error={formState.errors.email?.message ?? serverErrors.email}
          {...register('email')}
        />
        <TextField
          label="Mot de passe"
          type="password"
          autoComplete="current-password"
          error={formState.errors.password?.message ?? serverErrors.password}
          {...register('password')}
        />
        <label className="flex items-center gap-3 text-sm font-semibold">
          <input type="checkbox" className="accent-fg size-5" {...register('remember')} />
          Rester connecté
        </label>
        {throttled && (
          <p
            role="alert"
            className="bg-danger text-on-status rounded-[14px] px-4 py-3 text-sm font-semibold"
          >
            {errorMessage(login.error)}
          </p>
        )}
        {login.isError && !throttled && Object.keys(serverErrors).length === 0 && (
          <p role="alert" className="text-danger text-sm font-semibold">
            {errorMessage(login.error)}
          </p>
        )}
        <Button type="submit" size="lg" loading={login.isPending} className="mt-2">
          Se connecter
        </Button>
      </form>
      <div className="flex flex-col items-center gap-3 text-sm font-semibold">
        <Link to="/mot-de-passe-oublie" className="text-muted underline-offset-4 hover:underline">
          Mot de passe oublié ?
        </Link>
        <p className="text-muted">
          Pas encore de compte ?{' '}
          <Link to="/inscription" className="text-fg underline underline-offset-4">
            Créer un compte
          </Link>
        </p>
      </div>
    </AuthLayout>
  )
}
