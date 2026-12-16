import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { http } from '@/shared/api/http'
import { SESSION_KEY } from '@/shared/auth/useSession'
import type { User } from '@/shared/auth/types'

export interface ProfileStats {
  streakDays: number
  lessonsCompleted: number
  points: number
  myRank: number | null
}

/** Statistiques du profil : réutilise le tableau de bord (même cache que l'accueil). */
export function useProfileStats() {
  return useQuery({
    queryKey: ['dashboard'],
    queryFn: async () => (await http.get<{ data: ProfileStats }>('/me/dashboard')).data.data,
  })
}

export type ProfileUpdate = Partial<Pick<User, 'name' | 'dailyGoalMinutes' | 'reminderTime'>>

/** PATCH /me : met à jour le cache de session pour que le thème suive sur tous les écrans. */
export function useUpdateProfile() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (input: ProfileUpdate) =>
      (await http.patch<{ data: User }>('/me', input)).data.data,
    onSuccess: (user) => qc.setQueryData(SESSION_KEY, user),
  })
}
