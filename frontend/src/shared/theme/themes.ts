export const THEMES = ['nuit', 'lin', 'ocean', 'aurore', 'menthe'] as const

export type ThemeId = (typeof THEMES)[number]

export const THEME_LABELS: Record<ThemeId, string> = {
  nuit: 'Nuit',
  lin: 'Lin',
  ocean: 'Océan',
  aurore: 'Aurore',
  menthe: 'Menthe',
}

export const DEFAULT_THEME: ThemeId = 'nuit'
export const THEME_STORAGE_KEY = 'rc.theme'

export function isThemeId(value: unknown): value is ThemeId {
  return typeof value === 'string' && (THEMES as readonly string[]).includes(value)
}

/** Thème suivant dans l'ordre d'affichage (bouton « palette »). */
export function nextTheme(current: ThemeId): ThemeId {
  return THEMES[(THEMES.indexOf(current) + 1) % THEMES.length]
}
