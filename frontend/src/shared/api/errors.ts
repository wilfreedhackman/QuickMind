import { isAxiosError } from 'axios'
import type { ApiError } from './http'

/** Message lisible pour une erreur d'API (format Laravel, voir docs/04-contrat-api.md). */
export function errorMessage(
  error: unknown,
  fallback = 'Une erreur est survenue. Réessaie.',
): string {
  if (isAxiosError<ApiError>(error)) {
    if (!error.response) return 'Connexion impossible. Vérifie ton réseau.'
    const data = error.response.data
    const first = data?.errors ? Object.values(data.errors)[0]?.[0] : undefined
    return first ?? data?.message ?? fallback
  }
  return fallback
}

/** Erreurs de validation par champ (422). */
export function fieldErrors(error: unknown): Record<string, string> {
  if (isAxiosError<ApiError>(error) && error.response?.status === 422) {
    const errors = error.response.data?.errors ?? {}
    return Object.fromEntries(Object.entries(errors).map(([k, v]) => [k, v[0] ?? '']))
  }
  return {}
}

export function httpStatus(error: unknown): number | undefined {
  return isAxiosError(error) ? error.response?.status : undefined
}

/** Toutes les erreurs 422 d'un champ (ex. l'import Markdown en renvoie une par ligne fautive). */
export function fieldErrorList(error: unknown, field: string): string[] {
  if (isAxiosError<ApiError>(error) && error.response?.status === 422) {
    return error.response.data?.errors?.[field] ?? []
  }
  return []
}
