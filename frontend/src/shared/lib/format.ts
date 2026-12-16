/** 200 → « 3 h 20 », 45 → « 45 min ». */
export function formatDuration(minutes: number): string {
  if (minutes < 60) return `${minutes} min`
  const h = Math.floor(minutes / 60)
  const m = minutes % 60
  return m === 0 ? `${h} h` : `${h} h ${String(m).padStart(2, '0')}`
}

/** 95 → « 1:35 ». */
export function formatClock(totalSeconds: number): string {
  const s = Math.max(0, Math.round(totalSeconds))
  return `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`
}

/** 1240 → « 1 240 ». */
export function formatNumber(n: number): string {
  return new Intl.NumberFormat('fr-FR').format(n).replace(/[\u202f\u00a0]/g, ' ')
}

export function plural(n: number, singular: string, pluralForm = `${singular}s`): string {
  return `${n} ${n > 1 ? pluralForm : singular}`
}

export const LESSON_KIND_LABELS: Record<string, string> = {
  cours: 'Cours',
  exercice: 'Cours + exercice',
  atelier: 'Atelier guidé',
  cas: 'Cas pratique',
}
