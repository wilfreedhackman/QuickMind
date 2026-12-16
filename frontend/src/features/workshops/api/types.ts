/** Miroir TypeScript des ressources de docs/api/openapi.yaml. */
export type WorkshopGradient = 'blue' | 'pink' | 'green' | 'orange' | 'violet'
export type GlassIllustration = 'db' | 'cube' | 'planet' | 'bulb' | 'shield'

export interface Workshop {
  id: number
  slug: string
  title: string
  description: string
  lessonsCount: number
  durationMinutes: number
  gradient: WorkshopGradient
  illustration: GlassIllustration
  progress: { completedLessons: number } | null
}
