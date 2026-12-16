import { useQuery } from '@tanstack/react-query'
import { http } from '@/shared/api/http'
import type { Workshop } from './types'

export function useWorkshops() {
  return useQuery({
    queryKey: ['workshops'],
    queryFn: async () => (await http.get<{ data: Workshop[] }>('/workshops')).data.data,
  })
}
