import { lazy, Suspense, type ComponentType } from 'react'
import { createBrowserRouter } from 'react-router'
import { AppShell, type RouteHandle } from '@/shared/ui/AppShell'
import { PlaceholderPage } from '@/shared/ui/PlaceholderPage'
import { Loading } from '@/shared/ui/States'
import { GuestOnly, RequireAuth } from './RouteGuards'

/** Pages chargées paresseusement (docs/02-architecture.md). */
function page<K extends string>(loader: () => Promise<Record<K, ComponentType>>, name: K) {
  const Component = lazy<ComponentType>(async () => ({ default: (await loader())[name] }))
  return (
    <Suspense fallback={<Loading />}>
      <Component />
    </Suspense>
  )
}

const immersive: RouteHandle = { immersive: true }

/** Table des routes : doit rester alignée avec docs/01-specifications-fonctionnelles.md §Navigation. */
export const router = createBrowserRouter([
  {
    element: <GuestOnly />,
    children: [
      {
        path: '/bienvenue',
        element: page(() => import('@/features/onboarding/pages/WelcomePage'), 'WelcomePage'),
      },
      {
        path: '/connexion',
        element: page(() => import('@/features/auth/pages/LoginPage'), 'LoginPage'),
      },
      {
        path: '/inscription',
        element: page(() => import('@/features/auth/pages/RegisterPage'), 'RegisterPage'),
      },
      {
        path: '/mot-de-passe-oublie',
        element: page(
          () => import('@/features/auth/pages/ForgotPasswordPage'),
          'ForgotPasswordPage',
        ),
      },
      {
        path: '/reinitialisation',
        element: page(() => import('@/features/auth/pages/ResetPasswordPage'), 'ResetPasswordPage'),
      },
    ],
  },
  {
    element: <RequireAuth />,
    children: [
      {
        element: <AppShell />,
        children: [
          {
            index: true,
            element: page(() => import('@/features/home/pages/HomePage'), 'HomePage'),
          },
          {
            path: 'workshops',
            element: page(
              () => import('@/features/workshops/pages/WorkshopsPage'),
              'WorkshopsPage',
            ),
          },
          {
            path: 'workshops/:slug',
            element: page(
              () => import('@/features/workshops/pages/WorkshopDetailPage'),
              'WorkshopDetailPage',
            ),
          },
          {
            path: 'workshops/:slug/lecons/:position',
            handle: immersive,
            element: page(() => import('@/features/workshops/pages/LessonPage'), 'LessonPage'),
          },
          {
            path: 'workshops/:slug/quiz',
            handle: immersive,
            element: page(() => import('@/features/quiz/pages/QuizPage'), 'QuizPage'),
          },
          {
            path: 'defi-du-jour',
            handle: immersive,
            element: page(() => import('@/features/quiz/pages/QuizPage'), 'DailyChallengePage'),
          },
          {
            path: 'workshops/:slug/pas-a-pas',
            handle: immersive,
            element: page(() => import('@/features/qa/pages/QaPage'), 'QaPage'),
          },
          {
            path: 'tp',
            element: page(() => import('@/features/tp-sql/pages/TpListPage'), 'TpListPage'),
          },
          {
            path: 'tp/:slug/exercices/:position',
            handle: immersive,
            element: page(() => import('@/features/tp-sql/pages/TpExercisePage'), 'TpExercisePage'),
          },
          {
            path: 'classement',
            element: page(
              () => import('@/features/leaderboard/pages/LeaderboardPage'),
              'LeaderboardPage',
            ),
          },
          {
            path: 'profil',
            element: page(() => import('@/features/profile/pages/ProfilePage'), 'ProfilePage'),
          },
          {
            path: 'espace-public',
            element: page(
              () => import('@/features/workshops/pages/PublicSpacePage'),
              'PublicSpacePage',
            ),
          },
          {
            path: 'creer',
            element: page(
              () => import('@/features/studio/pages/CreateWorkshopPage'),
              'CreateWorkshopPage',
            ),
          },
          {
            path: 'mes-workshops',
            element: page(
              () => import('@/features/studio/pages/MyWorkshopsPage'),
              'MyWorkshopsPage',
            ),
          },
          {
            path: 'mes-workshops/:id',
            element: page(
              () => import('@/features/studio/pages/EditWorkshopPage'),
              'EditWorkshopPage',
            ),
          },
          {
            path: '*',
            element: (
              <PlaceholderPage title="Page introuvable" text="Cette page n’existe pas ou plus." />
            ),
          },
        ],
      },
    ],
  },
])
