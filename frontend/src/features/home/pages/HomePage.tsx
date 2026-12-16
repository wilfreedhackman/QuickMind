import { Link } from 'react-router'
import { errorMessage } from '@/shared/api/errors'
import { useSaveTheme, useSession } from '@/shared/auth/useSession'
import { Badge } from '@/shared/ui/Badge'
import { ButtonLink } from '@/shared/ui/Button'
import { GlassIllustration } from '@/shared/ui/GlassIllustration'
import { avatarGradient, GRADIENT_CLASS } from '@/shared/ui/gradients'
import { Icon } from '@/shared/ui/Icon'
import { Page, PageTitle } from '@/shared/ui/Page'
import { ProgressBar } from '@/shared/ui/ProgressBar'
import { ErrorState, Loading } from '@/shared/ui/States'

import { formatNumber, plural } from '@/shared/lib/format'
import { useDailyChallenge, useDashboard } from '../api/useDashboard'
import { TimeChart } from '../components/TimeChart'

/** US-HOME-01 à 05 : aperçu. */
export function HomePage() {
  const { data: user } = useSession()
  const { cycle: cycleTheme } = useSaveTheme()
  const dashboard = useDashboard()
  const daily = useDailyChallenge()

  const firstName = user?.name.split(' ')[0] ?? ''

  return (
    <Page wide>
      <PageTitle
        eyebrow={`Bonjour, ${firstName}`}
        actions={
          <>
            <span
              className="bg-surface-2 inline-flex h-12 items-center gap-1.5 rounded-full px-3.5 font-bold"
              aria-label={`Série de ${dashboard.data?.streakDays ?? 0} jours`}
            >
              <Icon name="flame" size={18} />
              {dashboard.data?.streakDays ?? 0}
            </span>
            <button
              type="button"
              onClick={cycleTheme}
              aria-label="Changer de thème"
              className="bg-surface-2 flex size-12 items-center justify-center rounded-full md:hidden"
            >
              <Icon name="palette" />
            </button>
            {user && (
              <Link
                to="/profil"
                aria-label="Mon profil"
                className={`text-on-grad flex size-12 items-center justify-center rounded-full font-extrabold md:hidden ${avatarGradient(user.id)}`}
              >
                {user.initials}
              </Link>
            )}
          </>
        }
      >
        Aperçu
      </PageTitle>

      {dashboard.isPending && <Loading />}
      {dashboard.isError && (
        <ErrorState
          message={errorMessage(dashboard.error)}
          onRetry={() => void dashboard.refetch()}
        />
      )}
      {dashboard.data && (
        <div className="grid gap-3.5 xl:grid-cols-[minmax(0,1fr)_320px]">
          <div className="flex flex-col gap-3.5">
            <div className="grid gap-3.5 md:grid-cols-2">
              <CurrentWorkshop d={dashboard.data} />
              <section
                aria-labelledby="defi"
                className="bg-surface flex items-center gap-3 rounded-[28px] p-5"
              >
                <div className="flex flex-1 flex-col gap-2">
                  <h2 id="defi" className="text-lg font-extrabold">
                    Défi du jour
                  </h2>
                  {daily.data?.completedToday ? (
                    <p className="text-muted text-sm">
                      Relevé ! {daily.data.score}/{daily.data.maxScore} bonnes réponses. Reviens
                      demain.
                    </p>
                  ) : (
                    <p className="text-muted text-sm">
                      {daily.data
                        ? `${plural(daily.data.questionsCount, 'question')} tirées de tous les workshops. Gagne ${daily.data.bonusPoints} points.`
                        : '…'}
                    </p>
                  )}
                  {daily.data && !daily.data.completedToday && daily.data.available && (
                    <ButtonLink to="/defi-du-jour" className="self-start">
                      Jouer
                    </ButtonLink>
                  )}
                </div>
                <GlassIllustration kind="bulb" className="size-24 shrink-0" />
              </section>
            </div>
            <section aria-labelledby="temps" className="bg-surface rounded-[28px] p-5">
              <div className="mb-4 flex items-center justify-between">
                <h2 id="temps" className="text-[22px] font-extrabold">
                  Temps de révision
                </h2>
                <span className="text-muted text-[13px] font-semibold">Ce mois</span>
              </div>
              <TimeChart days={dashboard.data.timeSpent} />
            </section>
            <div className="grid grid-cols-2 gap-3.5 md:grid-cols-3">
              <Stat label="Série" value={plural(dashboard.data.streakDays, 'jour')} />
              <Stat label="Leçons faites" value={String(dashboard.data.lessonsCompleted)} />
              <Stat
                label="Points"
                value={formatNumber(dashboard.data.points)}
                className="col-span-2 md:col-span-1"
              />
            </div>
          </div>
          <aside className="hidden flex-col gap-3.5 xl:flex">
            <section aria-labelledby="top" className="bg-surface rounded-[28px] p-5">
              <div className="mb-3 flex items-center justify-between">
                <h2 id="top" className="text-lg font-extrabold">
                  Classement
                </h2>
                <Link to="/classement" className="text-muted text-sm font-semibold">
                  Voir tout
                </Link>
              </div>
              <ol className="flex flex-col gap-2">
                {dashboard.data.leaderboardTop.map((r) => (
                  <li
                    key={r.userId}
                    className={`flex items-center gap-3 rounded-2xl p-2 ${r.userId === user?.id ? 'bg-surface-2' : ''}`}
                  >
                    <span className="text-muted w-5 text-sm font-bold">{r.rank}</span>
                    <span
                      className={`text-on-grad flex size-9 items-center justify-center rounded-full text-xs font-extrabold ${avatarGradient(r.userId)}`}
                      aria-hidden="true"
                    >
                      {r.initials}
                    </span>
                    <span className="flex-1 truncate text-sm font-bold">{r.name}</span>
                    <span className="text-muted text-sm">{formatNumber(r.points)}</span>
                  </li>
                ))}
              </ol>
              {dashboard.data.myRank && dashboard.data.myRank > 4 && (
                <p className="text-muted mt-2 text-sm">
                  Tu es {dashboard.data.myRank}e cette semaine.
                </p>
              )}
            </section>
            {dashboard.data.nextTp && (
              <Link
                to="/tp"
                className="bg-grad-green text-on-grad flex flex-col gap-2 rounded-[28px] p-5"
              >
                <Badge tone="onGradient" className="self-start">
                  Prochain TP
                </Badge>
                <span className="text-xl font-extrabold">
                  {dashboard.data.nextTp.code} · {dashboard.data.nextTp.title}
                </span>
                <span className="text-sm font-semibold">
                  {dashboard.data.nextTp.completedExercises}/{dashboard.data.nextTp.exercisesCount}{' '}
                  exercices
                </span>
              </Link>
            )}
          </aside>
        </div>
      )}
    </Page>
  )
}

function CurrentWorkshop({ d }: { d: NonNullable<ReturnType<typeof useDashboard>['data']> }) {
  const w = d.currentWorkshop
  if (!w) return null
  const done = w.progress?.completedLessons ?? 0
  const to = d.nextLesson
    ? `/workshops/${w.slug}/lecons/${d.nextLesson.position}`
    : `/workshops/${w.slug}`
  return (
    <Link
      to={to}
      className={`text-on-grad relative flex flex-col gap-2 rounded-[28px] p-5 pt-6 ${GRADIENT_CLASS[w.gradient]}`}
    >
      <GlassIllustration kind={w.illustration} className="absolute -top-3.5 -right-1.5 size-32" />
      <span className="pr-24 text-[13px] font-bold">
        {done === 0 ? 'À découvrir' : 'Reprendre'}
      </span>
      <span className="pr-24 text-[22px] font-extrabold tracking-tight">{w.title}</span>
      <span className="text-on-grad-muted max-w-[220px] text-sm leading-snug">
        {d.nextLesson
          ? `Prochaine leçon : ${d.nextLesson.title}`
          : 'Toutes les leçons sont terminées. Bravo !'}
      </span>
      <ProgressBar
        value={done}
        max={w.lessonsCount}
        label="Progression du workshop en cours"
        fillClass="bg-on-grad"
        trackClass="bg-white/55"
        className="mt-3 h-2"
      />
      <span className="flex justify-between text-[13px] font-semibold">
        <span>{d.nextLesson ? `Leçon ${d.nextLesson.position}` : 'Terminé'}</span>
        <span>
          {done}/{w.lessonsCount} leçons
        </span>
      </span>
    </Link>
  )
}

function Stat({
  label,
  value,
  className = '',
}: {
  label: string
  value: string
  className?: string
}) {
  return (
    <div className={`bg-surface rounded-3xl p-4.5 ${className}`}>
      <div className="text-muted text-sm font-semibold">{label}</div>
      <div className="mt-1.5 text-[28px] font-extrabold">{value}</div>
    </div>
  )
}
