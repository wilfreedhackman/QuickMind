import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useCallback, useEffect } from 'react'
import { http, initCsrf } from '@/shared/api/http'
import { httpStatus } from '@/shared/api/errors'
import { useTheme } from '@/shared/theme/useTheme'
import { isThemeId, nextTheme, type ThemeId } from '@/shared/theme/themes'
import type { User } from './types'

export const SESSION_KEY = ['me'] as const

/**
 * Utilisateur connecté (null si pas de session). Partagé par toutes les features.
 * Applique le thème du compte dès qu'il est connu (US-PROF-02 : synchronisation multi-appareils).
 */
export function useSession() {
  const { setTheme } = useTheme()
  const query = useQuery({
    queryKey: SESSION_KEY,
    queryFn: async (): Promise<User | null> => {
      try {
        return (await http.get<{ data: User }>('/me')).data.data
      } catch (error) {
        if (httpStatus(error) === 401) return null
        throw error
      }
    },
    staleTime: 5 * 60_000,
    retry: false,
  })

  const theme = query.data?.theme
  useEffect(() => {
    if (isThemeId(theme)) setTheme(theme)
  }, [theme, setTheme])

  return query
}

export interface LoginInput {
  email: string
  password: string
  remember: boolean
}

export interface RegisterInput {
  name: string
  email: string
  password: string
  passwordConfirmation: string
}

export function useLogin() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (input: LoginInput) => {
      await initCsrf()
      return (await http.post<{ data: User }>('/auth/login', input)).data.data
    },
    onSuccess: (user) => {
      qc.clear()
      qc.setQueryData(SESSION_KEY, user)
    },
  })
}

export function useRegister() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (input: RegisterInput) => {
      await initCsrf()
      return (await http.post<{ data: User }>('/auth/register', input)).data.data
    },
    onSuccess: (user) => {
      qc.clear()
      qc.setQueryData(SESSION_KEY, user)
    },
  })
}

export function useLogout() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async () => {
      await http.post('/auth/logout')
    },
    onSettled: () => {
      qc.clear()
      qc.setQueryData(SESSION_KEY, null)
    },
  })
}

/**
 * Change le thème et l'enregistre sur le compte (PATCH /me) pour qu'il suive
 * sur tous les appareils. Utilisé par le bouton palette et la page Profil.
 */
export function useSaveTheme() {
  const { theme, setTheme } = useTheme()
  const qc = useQueryClient()
  const { mutate } = useMutation({
    mutationFn: async (next: ThemeId) =>
      (await http.patch<{ data: User }>('/me', { theme: next })).data.data,
    onSuccess: (user) => qc.setQueryData(SESSION_KEY, user),
  })
  const save = useCallback(
    (next: ThemeId) => {
      setTheme(next)
      mutate(next)
    },
    [setTheme, mutate],
  )
  const cycle = useCallback(() => save(nextTheme(theme)), [save, theme])
  return { theme, save, cycle }
}
