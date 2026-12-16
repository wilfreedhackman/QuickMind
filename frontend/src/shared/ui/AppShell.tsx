import { NavLink, Outlet, useMatches } from 'react-router'
import { useSaveTheme, useSession } from '@/shared/auth/useSession'
import { useOnlineStatus } from '@/shared/pwa/useOnlineStatus'
import { THEME_LABELS } from '@/shared/theme/themes'
import { avatarGradient } from './gradients'
import { Icon, type IconName } from './Icon'

interface NavEntry {
  to: string
  label: string
  icon: IconName
  end?: boolean
}

const NAV: NavEntry[] = [
  { to: '/', label: 'Accueil', icon: 'home', end: true },
  { to: '/workshops', label: 'Workshops', icon: 'layers' },
  { to: '/espace-public', label: 'Espace public', icon: 'globe' },
  { to: '/tp', label: 'TP SQL', icon: 'database' },
  { to: '/classement', label: 'Classement', icon: 'trophy' },
  { to: '/profil', label: 'Profil', icon: 'user' },
]

/** Desktop : création et gestion des cours. La pilule mobile garde 5 entrées (accès par « Workshops »). */
const CREATE_NAV: NavEntry[] = [
  { to: '/creer', label: 'Créer un cours', icon: 'plus' },
  { to: '/mes-workshops', label: 'Mes workshops', icon: 'grid' },
]
const MOBILE_NAV = NAV.filter((item) => item.to !== '/espace-public')

/** Les écrans « immersifs » (quiz, pas à pas, exercice…) masquent la pilule mobile. */
export interface RouteHandle {
  immersive?: boolean
}

/**
 * Coquille de l'application :
 *  - mobile : barre de navigation flottante en pilule, en bas ;
 *  - desktop (≥ md) : barre latérale à gauche.
 */
export function AppShell() {
  const matches = useMatches()
  const immersive = matches.some((m) => (m.handle as RouteHandle | undefined)?.immersive)
  const online = useOnlineStatus()
  const { data: user } = useSession()
  const { theme, cycle: cycleTheme } = useSaveTheme()

  return (
    <div className="bg-bg text-fg min-h-dvh md:flex">
      <a
        href="#contenu"
        className="bg-fg text-bg sr-only z-50 rounded-full px-4 py-2 focus:not-sr-only focus:fixed focus:top-3 focus:left-3"
      >
        Aller au contenu
      </a>
      <aside className="border-line sticky top-0 hidden h-dvh w-64 shrink-0 flex-col border-r p-5 md:flex">
        <p className="mb-8 px-2 text-lg font-extrabold">Revision Cours</p>
        <nav aria-label="Navigation principale">
          <NavItems items={NAV} vertical />
          <p className="text-muted mt-6 mb-2 px-4 text-xs font-bold tracking-wide uppercase">
            Créer
          </p>
          <NavItems items={CREATE_NAV} vertical />
        </nav>
        <div className="mt-auto flex items-center gap-3 px-2">
          {user && (
            <span
              className={`text-on-grad flex size-10 items-center justify-center rounded-full text-sm font-extrabold ${avatarGradient(user.id)}`}
              aria-hidden="true"
            >
              {user.initials}
            </span>
          )}
          <span className="min-w-0 flex-1">
            <span className="block truncate text-sm font-bold">{user?.name}</span>
            <span className="text-muted block truncate text-xs">{user?.cohort ?? ''}</span>
          </span>
          <button
            type="button"
            onClick={cycleTheme}
            aria-label={`Changer de thème (actuel : ${THEME_LABELS[theme]})`}
            className="bg-surface-2 text-fg flex size-10 items-center justify-center rounded-full"
          >
            <Icon name="palette" />
          </button>
        </div>
      </aside>
      <main id="contenu" className="min-w-0 flex-1">
        {!online && (
          <p
            role="status"
            className="bg-surface-2 flex items-center justify-center gap-2 px-4 py-2 text-sm font-semibold"
          >
            <Icon name="wifiOff" size={16} /> Hors ligne : les données affichées peuvent être
            anciennes.
          </p>
        )}
        <Outlet />
      </main>
      {!immersive && (
        <>
          <div
            className="from-bg pointer-events-none fixed inset-x-0 bottom-0 h-32 bg-gradient-to-t to-transparent md:hidden"
            aria-hidden="true"
          />
          <nav
            aria-label="Navigation principale"
            className="bg-nav fixed bottom-6 left-1/2 flex -translate-x-1/2 rounded-full p-1.5 shadow-[0_18px_40px_-18px_rgb(0_0_0/0.45)] md:hidden"
          >
            <NavItems items={MOBILE_NAV} />
          </nav>
        </>
      )}
    </div>
  )
}

function NavItems({ items, vertical = false }: { items: NavEntry[]; vertical?: boolean }) {
  return (
    <ul className={vertical ? 'flex flex-col gap-1' : 'flex gap-1'}>
      {items.map((item) => (
        <li key={item.to}>
          <NavLink
            to={item.to}
            end={item.end}
            aria-label={vertical ? undefined : item.label}
            className={({ isActive }) =>
              vertical
                ? `flex h-12 items-center gap-3 rounded-full px-4 text-sm font-bold ${isActive ? 'bg-fg text-bg' : 'text-muted hover:text-fg'}`
                : `flex h-[52px] w-14 items-center justify-center rounded-full ${isActive ? 'bg-nav-active text-nav' : 'text-nav-active'}`
            }
          >
            <Icon name={item.icon} size={22} />
            {vertical && item.label}
          </NavLink>
        </li>
      ))}
    </ul>
  )
}
