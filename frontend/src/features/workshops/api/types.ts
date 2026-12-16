/** Miroir TypeScript des ressources de docs/api/openapi.yaml. */
export type WorkshopGradient = 'blue' | 'pink' | 'green' | 'orange' | 'violet'
export type GlassIllustration = 'db' | 'cube' | 'planet' | 'bulb' | 'shield'
export type WorkshopCategory = 'donnees' | 'algo' | 'reseaux' | 'ia' | 'securite'

export interface Workshop {
  id: number
  slug: string
  title: string
  description: string
  category: WorkshopCategory
  lessonsCount: number
  quizQuestionsCount: number
  qaCardsCount: number
  durationMinutes: number
  gradient: WorkshopGradient
  illustration: GlassIllustration
  /** Cours créé par l'utilisateur connecté (modifiable depuis « Mes workshops »). */
  isMine: boolean
  /** Partagé dans l'espace public par son auteur. */
  isPublic: boolean
  /** Nom de l'auteur pour un cours d'utilisateur ; null pour un exemple de la plateforme. */
  author?: string | null
  progress: { completedLessons: number } | null
}

/** TP SQL de l'espace public (extrait de #/components/schemas/TpSummary). */
export interface PublicTp {
  id: number
  slug: string
  title: string
  summary: string
  exercisesCount: number
  durationMinutes: number
  difficulty: number
  completedExercises: number
  isMine: boolean
  author?: string | null
}

export type LessonStatus = 'done' | 'current' | 'locked'

export interface LessonSummary {
  id: number
  position: number
  title: string
  kind: 'cours' | 'exercice' | 'atelier' | 'cas'
  durationMinutes: number
  status: LessonStatus
}

export interface Lesson extends LessonSummary {
  contentMd: string
  nextPosition: number | null
  workshop: {
    slug: string
    title: string
    gradient: WorkshopGradient
    illustration: GlassIllustration
  }
}

export const CATEGORY_LABELS: Record<WorkshopCategory, string> = {
  donnees: 'Données',
  algo: 'Algorithmique',
  reseaux: 'Réseaux',
  ia: 'IA',
  securite: 'Sécurité',
}
