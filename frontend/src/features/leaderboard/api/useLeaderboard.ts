import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { http } from '@/shared/api/http'

export type Period = 'week' | 'month' | 'all'

/** Miroir de #/components/schemas/LeaderboardEntry. */
export interface LeaderboardEntry {
  rank: number
  userId: number
  name: string
  initials: string
  points: number
  isMe: boolean
}

export interface LeaderboardResponse {
  data: LeaderboardEntry[]
  meta: { me: LeaderboardEntry | null; pointsToNextRank: number | null; cohort: string | null }
}

export function useLeaderboard(period: Period) {
  return useQuery({
    queryKey: ['leaderboard', period],
    queryFn: async () =>
      (await http.get<LeaderboardResponse>('/leaderboard', { params: { period } })).data,
    placeholderData: keepPreviousData,
  })
}
