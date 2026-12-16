import { describe, expect, it } from 'vitest'
import { THEMES, isThemeId, nextTheme } from './themes'

describe('themes', () => {
  it('reconnaît les identifiants valides', () => {
    expect(isThemeId('lin')).toBe(true)
    expect(isThemeId('rose')).toBe(false)
    expect(isThemeId(undefined)).toBe(false)
  })

  it('fait le tour des thèmes dans l’ordre', () => {
    expect(nextTheme('nuit')).toBe('lin')
    expect(nextTheme(THEMES[THEMES.length - 1])).toBe('nuit')
  })
})
