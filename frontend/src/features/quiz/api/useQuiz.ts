import { useMutation, useQueryClient } from '@tanstack/react-query'
import { http } from '@/shared/api/http'
import type { Gradient } from '@/shared/ui/gradients'
import type { GlassKind } from '@/shared/ui/GlassIllustration'

/** Miroir de #/components/schemas/QuizAttempt (aucune bonne réponse côté client). */
export interface QuizAttempt {
  id: number
  isDaily: boolean
  workshop: { slug: string; title: string; gradient: Gradient; illustration: GlassKind } | null
  timeLimitSeconds: number
  questions: { id: number; prompt: string; options: { id: number; label: string }[] }[]
}

export interface Correction {
  isCorrect: boolean
  correctOptionId: number
  explanation: string
}

export interface QuizResult {
  score: number
  maxScore: number
  accuracy: number
  durationSeconds: number
  pointsEarned: number
}

export function useStartQuiz() {
  return useMutation({
    mutationFn: async (slug: string | null) =>
      (
        await http.post<{ data: QuizAttempt }>(
          slug ? `/workshops/${slug}/quiz-attempts` : '/daily-challenge/attempts',
        )
      ).data.data,
  })
}

export function useAnswer(attemptId: number | undefined) {
  return useMutation({
    mutationFn: async (input: { questionId: number; optionId: number }) =>
      (await http.post<{ data: Correction }>(`/quiz-attempts/${attemptId}/answers`, input)).data
        .data,
  })
}

export function useFinishQuiz(attemptId: number | undefined) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async () =>
      (await http.post<{ data: QuizResult }>(`/quiz-attempts/${attemptId}/finish`)).data.data,
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: ['dashboard'] })
      void qc.invalidateQueries({ queryKey: ['daily-challenge'] })
      void qc.invalidateQueries({ queryKey: ['leaderboard'] })
    },
  })
}
