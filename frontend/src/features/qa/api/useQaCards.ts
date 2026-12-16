import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { http } from '@/shared/api/http'
import type { Gradient } from '@/shared/ui/gradients'

/** Miroir de #/components/schemas/QaCard. */
export interface QaCard {
  id: number
  position: number
  shortTitle: string
  question: string
  hint: string | null
  answerMd: string
  codeExample: string | null
  codeLanguage: string | null
  lastVerdict: Verdict | null
  dueForReview: boolean
}

export type Verdict = 'compris' | 'a_revoir'

export function useQaWorkshop(slug: string) {
  return useQuery({
    queryKey: ['workshop', slug],
    queryFn: async () =>
      (
        await http.get<{ data: { slug: string; title: string; gradient: Gradient } }>(
          `/workshops/${slug}`,
        )
      ).data.data,
  })
}

export function useQaCards(slug: string) {
  return useQuery({
    queryKey: ['qa-cards', slug],
    queryFn: async () =>
      (await http.get<{ data: QaCard[] }>(`/workshops/${slug}/qa-cards`)).data.data,
  })
}

export function useReviewCard(slug: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ cardId, verdict }: { cardId: number; verdict: Verdict }) =>
      (
        await http.post<{ data: { verdict: Verdict; nextReviewOn: string | null } }>(
          `/qa-cards/${cardId}/reviews`,
          { verdict },
        )
      ).data.data,
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: ['qa-cards', slug] })
      void qc.invalidateQueries({ queryKey: ['dashboard'] })
    },
  })
}
