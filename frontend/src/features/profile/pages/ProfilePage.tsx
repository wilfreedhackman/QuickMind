import { useNavigate } from 'react-router'
import { useLogout, useSaveTheme, useSession } from '@/shared/auth/useSession'
import { formatNumber } from '@/shared/lib/format'
import { useInstallPrompt } from '@/shared/pwa/useInstallPrompt'
import { THEME_LABELS, THEMES } from '@/shared/theme/themes'
import { Button, ButtonLink } from '@/shared/ui/Button'
import { avatarGradient } from '@/shared/ui/gradients'
import { Icon } from '@/shared/ui/Icon'
import { Page, PageTitle } from '@/shared/ui/Page'
import { Loading } from '@/shared/ui/States'
import { useProfileStats } from '../api/useProfile'
import { SettingsForm } from '../components/SettingsForm'

/** US-PROF-01 à 04 : profil, thème, préférences, installation, déconnexion. */
export function ProfilePage() {
  const { data: user } = useSession()
  const stats = useProfileStats()
  const { theme, save: pickTheme } = useSaveTheme()
  const logout = useLogout()
  const navigate = useNavigate()
  const { canInstall, installed, install } = useInstallPrompt()

  if (!user) return <Loading />

  return (
    <Page>
      <PageTitle>Profil</PageTitle>
      <div className="flex flex-col gap-4">
        <section className="bg-surface flex items-center gap-4 rounded-[28px] p-5">
          <span
            aria-hidden="true"
            className={`text-on-grad flex size-16 items-center justify-center rounded-full text-xl font-extrabold ${avatarGradient(user.id)}`}
          >
            {user.initials}
          </span>
          <div className="min-w-0">
            <h2 className="truncate text-xl font-extrabold">{user.name}</h2>
            <p className="text-muted truncate text-sm">{user.email}</p>
            {user.cohort && <p className="text-muted text-sm">{user.cohort}</p>}
          </div>
        </section>

        <dl className="grid grid-cols-3 gap-2.5">
          {[
            ['Points', stats.data ? formatNumber(stats.data.points) : '…'],
            ['Série', stats.data ? `${stats.data.streakDays} j` : '…'],
            ['Leçons', stats.data ? String(stats.data.lessonsCompleted) : '…'],
          ].map(([k, v]) => (
            <div key={k} className="bg-surface rounded-[20px] p-4 text-center">
              <dd className="text-xl font-extrabold">{v}</dd>
              <dt className="text-muted text-xs">{k}</dt>
            </div>
          ))}
        </dl>

        <section aria-labelledby="theme-title" className="bg-surface rounded-[28px] p-5">
          <h2 id="theme-title" className="mb-3 font-extrabold">
            Thème
          </h2>
          <div role="radiogroup" aria-labelledby="theme-title" className="grid grid-cols-5 gap-2">
            {THEMES.map((id) => (
              <button
                key={id}
                type="button"
                role="radio"
                aria-checked={theme === id}
                onClick={() => pickTheme(id)}
                className={`flex flex-col items-center gap-1.5 rounded-2xl p-2 text-xs font-bold ${theme === id ? 'ring-fg ring-2' : ''}`}
              >
                <span
                  data-theme={id}
                  className="bg-bg border-line flex size-10 items-center justify-center rounded-full border"
                >
                  <span className="bg-fg size-4 rounded-full" />
                </span>
                {THEME_LABELS[id]}
              </button>
            ))}
          </div>
          <p className="text-muted mt-2 text-xs">Ton thème te suit sur tous tes appareils.</p>
        </section>

        <section aria-labelledby="prefs" className="bg-surface rounded-[28px] p-5">
          <h2 id="prefs" className="mb-3 font-extrabold">
            Préférences
          </h2>
          <SettingsForm user={user} />
        </section>

        {!installed && (
          <section
            aria-labelledby="install"
            className="bg-surface flex flex-col gap-2 rounded-[28px] p-5"
          >
            <h2 id="install" className="font-extrabold">
              Application
            </h2>
            {canInstall ? (
              <>
                <p className="text-muted text-sm">
                  Installe Revision Cours sur ton appareil pour l’ouvrir comme une application, même
                  hors ligne.
                </p>
                <Button variant="secondary" className="self-start" onClick={() => void install()}>
                  <Icon name="download" size={18} /> Installer l’application
                </Button>
              </>
            ) : (
              <p className="text-muted text-sm">
                Pour l’installer : sur iPhone, Partager puis « Sur l’écran d’accueil » ; sur
                ordinateur, l’icône d’installation dans la barre d’adresse.
              </p>
            )}
          </section>
        )}

        <ButtonLink to="/mes-workshops" variant="secondary" size="lg" className="md:hidden">
          <Icon name="grid" size={18} /> Mes workshops
        </ButtonLink>

        <Button
          variant="outline"
          size="lg"
          loading={logout.isPending}
          onClick={() => logout.mutate(undefined, { onSuccess: () => void navigate('/connexion') })}
        >
          <Icon name="logout" size={18} /> Se déconnecter
        </Button>
      </div>
    </Page>
  )
}
