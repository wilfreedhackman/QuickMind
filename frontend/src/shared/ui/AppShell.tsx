import { NavLink, Outlet } from 'react-router'

const NAV = [
  { to: '/', label: 'Accueil', end: true },
  { to: '/workshops', label: 'Workshops' },
  { to: '/tp', label: 'TP SQL' },
  { to: '/classement', label: 'Classement' },
  { to: '/profil', label: 'Profil' },
]

/**
 * Coquille de l'application :
 *  - mobile : barre de navigation flottante en pilule, en bas ;
 *  - desktop (≥ md) : barre latérale à gauche.
 */
export function AppShell() {
  return (
    <div className="bg-bg text-fg min-h-dvh md:flex">
      <aside className="border-line hidden w-64 shrink-0 border-r p-5 md:block">
        <p className="mb-6 px-2 text-lg font-extrabold">Revision Cours</p>
        <NavItems vertical />
      </aside>
      <main className="min-w-0 flex-1">
        <Outlet />
      </main>
      <nav
        aria-label="Navigation principale"
        className="bg-nav fixed bottom-7 left-1/2 flex -translate-x-1/2 gap-1 rounded-full p-1.5 shadow-xl md:hidden"
      >
        <NavItems />
      </nav>
    </div>
  )
}

function NavItems({ vertical = false }: { vertical?: boolean }) {
  return (
    <ul className={vertical ? 'flex flex-col gap-1' : 'flex gap-1'}>
      {NAV.map((item) => (
        <li key={item.to}>
          <NavLink
            to={item.to}
            end={item.end}
            className={({ isActive }) =>
              [
                'flex h-12 items-center rounded-full px-4 text-sm font-bold',
                vertical
                  ? isActive
                    ? 'bg-fg text-bg'
                    : 'text-muted'
                  : isActive
                    ? 'bg-nav-active text-nav'
                    : 'text-nav-active',
              ].join(' ')
            }
          >
            {item.label}
          </NavLink>
        </li>
      ))}
    </ul>
  )
}
