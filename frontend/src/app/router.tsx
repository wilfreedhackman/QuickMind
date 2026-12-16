import { createBrowserRouter } from 'react-router'
import { AppShell } from '@/shared/ui/AppShell'
import { PlaceholderPage } from '@/shared/ui/PlaceholderPage'
import { HomePage } from '@/features/home/pages/HomePage'
import { WorkshopsPage } from '@/features/workshops/pages/WorkshopsPage'
import { QuizPage } from '@/features/quiz/pages/QuizPage'
import { QaPage } from '@/features/qa/pages/QaPage'
import { TpListPage } from '@/features/tp-sql/pages/TpListPage'
import { LeaderboardPage } from '@/features/leaderboard/pages/LeaderboardPage'
import { ProfilePage } from '@/features/profile/pages/ProfilePage'
import { LoginPage } from '@/features/auth/pages/LoginPage'

/** Table des routes : doit rester alignée avec docs/01-specifications-fonctionnelles.md §Navigation. */
export const router = createBrowserRouter([
  { path: '/bienvenue', element: <PlaceholderPage title="Bienvenue" /> },
  { path: '/connexion', element: <LoginPage /> },
  { path: '/inscription', element: <PlaceholderPage title="Inscription" /> },
  {
    element: <AppShell />,
    children: [
      { index: true, element: <HomePage /> },
      { path: 'workshops', element: <WorkshopsPage /> },
      { path: 'workshops/:slug', element: <PlaceholderPage title="Workshop" /> },
      { path: 'workshops/:slug/lecons/:position', element: <PlaceholderPage title="Leçon" /> },
      { path: 'workshops/:slug/quiz', element: <QuizPage /> },
      { path: 'workshops/:slug/pas-a-pas', element: <QaPage /> },
      { path: 'tp', element: <TpListPage /> },
      { path: 'tp/:slug/exercices/:position', element: <PlaceholderPage title="Exercice de TP" /> },
      { path: 'classement', element: <LeaderboardPage /> },
      { path: 'profil', element: <ProfilePage /> },
      { path: 'admin/*', element: <PlaceholderPage title="Espace enseignant" /> },
      { path: '*', element: <PlaceholderPage title="Page introuvable" /> },
    ],
  },
])
