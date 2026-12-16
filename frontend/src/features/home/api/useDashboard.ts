import { useQuery } from '@tanstack/react-query'
import { http } from '@/shared/api/http'
import type { Gradient } from '@/shared/ui/gradients'
import type { GlassKind } from '@/shared/ui/GlassIllustration'

/** Miroir de #/components/schemas/Dashboard. */
export interface Dashboard {
  currentWorkshop: {
    slug: string
    title: string
    description: string
    lessonsCount: number
    gradient: Gradient
    illustration: GlassKind
    progress: { completedLessons: number } | null
  } | null
  nextLesson: { id: number; position: number; title: string } | null
  streakDays: number
  lessonsCompleted: number
  points: number
  dailyGoalMinutes: number
  timeSpent: { date: string; theoryMinutes: number; practiceMinutes: number }[]
  leaderboardTop: { rank: number; userId: number; name: string; initials: string; points: number }[]
  myRank: number | null
  nextTp: {
    slug: string
    code: string
    title: string
    completedExercises: number
    exercisesCount: number
  } | null
}

export interface DailyChallengeState {
  available: boolean
  questionsCount: number
  bonusPoints: number
  completedToday: boolean
  score: number | null
  maxScore: number | null
}

export function useDashboard() {
  return useQuery({
    queryKey: ['dashboard'],
    queryFn: async () => (await http.get<{ data: Dashboard }>('/me/dashboard')).data.data,
  })
}

export function useDailyChallenge() {
  return useQuery({
    queryKey: ['daily-challenge'],
    queryFn: async () =>
      (await http.get<{ data: DailyChallengeState }>('/daily-challenge')).data.data,
  })
}
