import { useMutation } from '@tanstack/react-query'
import { http, initCsrf } from '@/shared/api/http'

export function useForgotPassword() {
  return useMutation({
    mutationFn: async (email: string) => {
      await initCsrf()
      return (await http.post<{ message: string }>('/auth/forgot-password', { email })).data
    },
  })
}

export interface ResetInput {
  token: string
  email: string
  password: string
  passwordConfirmation: string
}

export function useResetPassword() {
  return useMutation({
    mutationFn: async (input: ResetInput) => {
      await initCsrf()
      return (await http.post<{ message: string }>('/auth/reset-password', input)).data
    },
  })
}
