import axios from 'axios'

/**
 * Client HTTP unique de l'application.
 * Authentification : Laravel Sanctum en mode SPA (cookie de session + jeton XSRF).
 * Voir docs/04-contrat-api.md.
 */
export const http = axios.create({
  baseURL: `${import.meta.env.VITE_API_URL ?? ''}/api/v1`,
  withCredentials: true,
  withXSRFToken: true,
  headers: { Accept: 'application/json' },
})

/** À appeler une fois avant le login pour initialiser le cookie XSRF. */
export function initCsrf() {
  return axios.get(`${import.meta.env.VITE_API_URL ?? ''}/sanctum/csrf-cookie`, {
    withCredentials: true,
  })
}

/** Format d'erreur renvoyé par l'API (voir contrat). */
export interface ApiError {
  message: string
  errors?: Record<string, string[]>
}
