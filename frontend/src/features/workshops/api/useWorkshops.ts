import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { http } from '@/shared/api/http'
import type { Lesson, LessonSummary, PublicTp, Workshop } from './types'

export function useWorkshops() {
  return useQuery({
    queryKey: ['workshops'],
    queryFn: async () => (await http.get<{ data: Workshop[] }>('/workshops')).data.data,
  })
}

/** Espace public : cours partagés par les utilisateurs, avec recherche. */
export function usePublicWorkshops(search: string) {
  const q = search.trim()
  return useQuery({
    queryKey: ['workshops', 'public', q],
    queryFn: async () =>
      (
        await http.get<{ data: Workshop[] }>('/workshops', {
          params: { space: 'public', ...(q ? { q } : {}) },
        })
      ).data.data,
    placeholderData: (previous) => previous,
  })
}

/** TP SQL partagés dans l'espace public. */
export function usePublicTps(search: string) {
  const q = search.trim()
  return useQuery({
    queryKey: ['workshops', 'public-tps', q],
    queryFn: async () =>
      (
        await http.get<{ data: PublicTp[] }>('/tps', {
          params: { space: 'public', ...(q ? { q } : {}) },
        })
      ).data.data,
    placeholderData: (previous) => previous,
  })
}

export function useWorkshop(slug: string) {
  return useQuery({
    queryKey: ['workshops', slug],
    queryFn: async () => (await http.get<{ data: Workshop }>(`/workshops/${slug}`)).data.data,
  })
}

export function useLessons(slug: string) {
  return useQuery({
    queryKey: ['workshops', slug, 'lessons'],
    queryFn: async () =>
      (await http.get<{ data: LessonSummary[] }>(`/workshops/${slug}/lessons`)).data.data,
  })
}

export function useLesson(id: number | undefined) {
  return useQuery({
    queryKey: ['lessons', id],
    enabled: id !== undefined,
    queryFn: async () => (await http.get<{ data: Lesson }>(`/lessons/${id}`)).data.data,
  })
}

export function useCompleteLesson(slug: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ id, timeSpentSeconds }: { id: number; timeSpentSeconds?: number }) =>
      (await http.post(`/lessons/${id}/complete`, timeSpentSeconds ? { timeSpentSeconds } : {}))
        .data,
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: ['workshops'] })
      void qc.invalidateQueries({ queryKey: ['lessons'] })
      void qc.invalidateQueries({ queryKey: ['dashboard'] })
      void qc.invalidateQueries({ queryKey: ['workshops', slug, 'lessons'] })
    },
  })
}
