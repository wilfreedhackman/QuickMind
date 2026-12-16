import { describe, expect, it } from 'vitest'
import { formatClock, formatDuration, formatNumber, plural } from './format'

describe('format', () => {
  it('formate une durée en heures et minutes', () => {
    expect(formatDuration(45)).toBe('45 min')
    expect(formatDuration(200)).toBe('3 h 20')
    expect(formatDuration(120)).toBe('2 h')
  })

  it('formate un minuteur', () => {
    expect(formatClock(95)).toBe('1:35')
    expect(formatClock(5)).toBe('0:05')
  })

  it('sépare les milliers avec une espace', () => {
    expect(formatNumber(1240)).toBe('1 240')
  })

  it('accorde au pluriel', () => {
    expect(plural(1, 'leçon')).toBe('1 leçon')
    expect(plural(3, 'leçon')).toBe('3 leçons')
  })
})
