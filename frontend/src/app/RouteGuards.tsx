import { Navigate, Outlet, useLocation } from 'react-router'
import { useSession } from '@/shared/auth/useSession'
import { useOnlineStatus } from '@/shared/pwa/useOnlineStatus'
import { ErrorState, Loading } from '@/shared/ui/States'

/** Routes « connecté » : sans session, on part vers l'onboarding (US-ONB-01). */
export function RequireAuth() {
  const { data: user, isPending, isError, refetch } = useSession()
  const location = useLocation()
  const online = useOnlineStatus()

  if (isPending) return <Loading />
  if (isError)
    return (
      <div className="bg-bg text-fg min-h-dvh p-6">
        <ErrorState
          message={
            online
              ? 'Impossible de joindre le serveur.'
              : 'Tu es hors ligne. Reconnecte-toi à Internet pour retrouver tes cours.'
          }
          onRetry={() => void refetch()}
        />
      </div>
    )
  if (!user) {
    const first = !localStorage.getItem('rc.visited')
    return (
      <Navigate
        to={first ? '/bienvenue' : '/connexion'}
        replace
        state={{ from: location.pathname }}
      />
    )
  }
  return <Outlet />
}

/** Écrans publics (connexion…) : un utilisateur connecté est renvoyé à l'accueil. */
export function GuestOnly() {
  const { data: user, isPending, isError } = useSession()
  if (isPending && !isError) return <Loading />
  if (user) return <Navigate to="/" replace />
  return <Outlet />
}
