import type { FieldValues, Path, UseFormSetError } from 'react-hook-form'
import { errorMessage, fieldErrors } from '@/shared/api/errors'

/**
 * Reporte les erreurs 422 de Laravel sur les champs du formulaire.
 * Renvoie le message général à afficher quand aucune erreur ne correspond à un champ connu.
 */
export function applyServerErrors<T extends FieldValues>(
  error: unknown,
  setError: UseFormSetError<T>,
  known: readonly string[],
): string | null {
  const byField = fieldErrors(error)
  let unmatched: string | null = null
  for (const [key, message] of Object.entries(byField)) {
    const root = key.split('.')[0] ?? key
    if (known.includes(key)) setError(key as Path<T>, { message })
    else if (known.includes(root)) setError(root as Path<T>, { message })
    else unmatched ??= message
  }
  return Object.keys(byField).length === 0 ? errorMessage(error) : unmatched
}
