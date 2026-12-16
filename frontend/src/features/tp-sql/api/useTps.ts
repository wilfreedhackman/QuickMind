import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { http } from '@/shared/api/http'
import type { TpDetail, TpSummary, TpVerdict } from './types'

export function useTps() {
  return useQuery({
    queryKey: ['tps'],
    queryFn: async () => (await http.get<{ data: TpSummary[] }>('/tps')).data.data,
  })
}

export function useTp(slug: string) {
  return useQuery({
    queryKey: ['tp', slug],
    queryFn: async () => (await http.get<{ data: TpDetail }>(`/tps/${slug}`)).data.data,
    retry: (count, error) =>
      count < 2 && (error as { response?: { status?: number } }).response?.status !== 403,
  })
}

export function useRevealHint(slug: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (exerciseId: number) =>
      (
        await http.post<{ data: { index: number; text: string; remaining: number } }>(
          `/tp-exercises/${exerciseId}/hints`,
        )
      ).data.data,
    onSuccess: () => void qc.invalidateQueries({ queryKey: ['tp', slug] }),
  })
}

export function useSubmitAttempt(slug: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ exerciseId, sql }: { exerciseId: number; sql: string }) =>
      (await http.post<{ data: TpVerdict }>(`/tp-exercises/${exerciseId}/attempts`, { sql })).data
        .data,
    onSuccess: (verdict) => {
      if (!verdict.isCorrect) return
      void qc.invalidateQueries({ queryKey: ['tp', slug] })
      void qc.invalidateQueries({ queryKey: ['tps'] })
      void qc.invalidateQueries({ queryKey: ['dashboard'] })
      void qc.invalidateQueries({ queryKey: ['leaderboard'] })
    },
  })
}
