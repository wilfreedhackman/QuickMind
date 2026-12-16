import { useCallback, useEffect, useMemo, useState, type ReactNode } from 'react'
import { DEFAULT_THEME, THEME_STORAGE_KEY, isThemeId, nextTheme, type ThemeId } from './themes'
import { ThemeContext } from './ThemeContext'

function readInitialTheme(): ThemeId {
  const stored =
    typeof localStorage !== 'undefined' ? localStorage.getItem(THEME_STORAGE_KEY) : null
  return isThemeId(stored) ? stored : DEFAULT_THEME
}

/**
 * Applique le thème sur <html data-theme="…"> et le mémorise localement.
 * La synchronisation avec le profil serveur (PATCH /api/v1/me) se fait dans
 * la feature profile, pas ici.
 */
export function ThemeProvider({ children }: { children: ReactNode }) {
  const [theme, setThemeState] = useState<ThemeId>(readInitialTheme)

  useEffect(() => {
    document.documentElement.dataset.theme = theme
    localStorage.setItem(THEME_STORAGE_KEY, theme)
    // Barre d'état / de titre de la PWA assortie au fond du thème.
    const bg = getComputedStyle(document.documentElement).getPropertyValue('--rc-bg').trim()
    if (bg) document.querySelector('meta[name="theme-color"]')?.setAttribute('content', bg)
  }, [theme])

  const setTheme = useCallback((t: ThemeId) => setThemeState(t), [])
  const cycleTheme = useCallback(() => setThemeState((t) => nextTheme(t)), [])

  const value = useMemo(() => ({ theme, setTheme, cycleTheme }), [theme, setTheme, cycleTheme])
  return <ThemeContext.Provider value={value}>{children}</ThemeContext.Provider>
}
