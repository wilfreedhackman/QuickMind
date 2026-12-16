import { useState } from 'react'
import { errorMessage } from '@/shared/api/errors'
import { formatNumber, plural } from '@/shared/lib/format'
import { avatarGradient } from '@/shared/ui/gradients'
import { Icon } from '@/shared/ui/Icon'
import { Page, PageTitle } from '@/shared/ui/Page'
import { EmptyState, ErrorState, Loading } from '@/shared/ui/States'
import { type LeaderboardEntry, type Period, useLeaderboard } from '../api/useLeaderboard'

const PERIODS: { id: Period; label: string }[] = [
  { id: 'week', label: 'Semaine' },
  { id: 'month', label: 'Mois' },
  { id: 'all', label: 'Tout' },
]

/** US-RANK-01 à 03 : classement de la promotion. */
export function LeaderboardPage() {
  const [period, setPeriod] = useState<Period>('week')
  const board = useLeaderboard(period)
  const rows = board.data?.data ?? []
  const podium = rows.slice(0, 3)
  const rest = rows.slice(3)

  return (
    <Page wide>
      <PageTitle eyebrow={board.data?.meta.cohort ?? 'Ma promo'}>Classement</PageTitle>
      <div
        role="group"
        aria-label="Période"
        className="bg-surface-2 mb-5 grid grid-cols-3 rounded-full p-1"
      >
        {PERIODS.map((p) => (
          <button
            key={p.id}
            type="button"
            aria-pressed={period === p.id}
            onClick={() => setPeriod(p.id)}
            className={`h-10 rounded-full text-sm font-bold ${period === p.id ? 'bg-fg text-bg' : ''}`}
          >
            {p.label}
          </button>
        ))}
      </div>

      {board.isPending && <Loading />}
      {board.isError && (
        <ErrorState message={errorMessage(board.error)} onRetry={() => void board.refetch()} />
      )}
      {board.data && rows.length === 0 && (
        <EmptyState
          title="Pas encore de classement"
          text="Termine un quiz ou un exercice de TP pour marquer des points."
        />
      )}
      {board.data && rows.length > 0 && (
        <div className="grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
          <section
            aria-label="Podium"
            className="flex items-end justify-center gap-3 self-start pt-4"
          >
            {[podium[1], podium[0], podium[2]].map((r, i) =>
              r ? (
                <PodiumStep key={r.userId} entry={r} height={['h-24', 'h-32', 'h-20'][i]} />
              ) : (
                <div key={i} className="w-24" />
              ),
            )}
          </section>
          <div className="flex flex-col gap-3">
            {board.data.meta.me && (
              <p className="bg-surface flex items-center gap-2 rounded-[20px] p-4 text-sm font-semibold">
                <Icon name="trophy" size={18} />
                {board.data.meta.me.rank === 1
                  ? 'Tu es en tête, bravo !'
                  : board.data.meta.pointsToNextRank !== null
                    ? `Tu es ${board.data.meta.me.rank}e. Encore ${plural(board.data.meta.pointsToNextRank, 'point')} pour gagner une place.`
                    : `Tu es ${board.data.meta.me.rank}e.`}
              </p>
            )}
            <ol className="flex flex-col gap-2" start={4}>
              {rest.map((r) => (
                <Row key={r.userId} entry={r} />
              ))}
            </ol>
          </div>
        </div>
      )}
    </Page>
  )
}

function Avatar({ entry, size = 'size-10' }: { entry: LeaderboardEntry; size?: string }) {
  return (
    <span
      aria-hidden="true"
      className={`text-on-grad flex shrink-0 items-center justify-center rounded-full text-sm font-extrabold ${size} ${avatarGradient(entry.userId)}`}
    >
      {entry.initials}
    </span>
  )
}

function PodiumStep({ entry, height }: { entry: LeaderboardEntry; height: string }) {
  return (
    <div className="flex w-24 flex-col items-center gap-2 text-center">
      <Avatar entry={entry} size="size-14" />
      <span className="w-full truncate text-sm font-bold">
        {entry.isMe ? 'Toi' : entry.name.split(' ')[0]}
      </span>
      <span className="text-muted text-xs">{formatNumber(entry.points)} pts</span>
      <div
        className={`flex w-full items-start justify-center rounded-t-2xl pt-2 text-2xl font-extrabold ${height} ${entry.isMe ? 'bg-fg text-bg' : 'bg-surface'}`}
      >
        <span aria-label={`${entry.rank}e place`}>{entry.rank}</span>
      </div>
    </div>
  )
}

function Row({ entry }: { entry: LeaderboardEntry }) {
  return (
    <li
      className={`flex items-center gap-3 rounded-[20px] p-3 ${entry.isMe ? 'bg-fg text-bg' : 'bg-surface'}`}
      aria-current={entry.isMe ? 'true' : undefined}
    >
      <span className="w-6 text-center text-sm font-extrabold">{entry.rank}</span>
      <Avatar entry={entry} />
      <span className="flex-1 truncate font-bold">
        {entry.name}
        {entry.isMe ? ' (toi)' : ''}
      </span>
      <span className="text-sm font-semibold">{formatNumber(entry.points)} pts</span>
    </li>
  )
}
