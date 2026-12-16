import type { Gradient } from '@/shared/ui/gradients'
import type { GlassKind } from '@/shared/ui/GlassIllustration'

/** Miroirs de #/components/schemas/StudioWorkshop, StudioLesson, StudioQuizQuestion, StudioQaCard. */
export type Category = 'donnees' | 'algo' | 'reseaux' | 'ia' | 'securite'
export type LessonKind = 'cours' | 'exercice' | 'atelier' | 'cas'

export interface StudioLesson {
  id: number
  position: number
  title: string
  kind: LessonKind
  durationMinutes: number
  contentMd: string
  published: boolean
}

export interface StudioQuizOption {
  id: number
  label: string
  isCorrect: boolean
}

export interface StudioQuizQuestion {
  id: number
  position: number
  prompt: string
  explanation: string
  isDailyPool: boolean
  options: StudioQuizOption[]
}

export interface StudioQaCard {
  id: number
  position: number
  shortTitle: string
  question: string
  hint: string
  answerMd: string
  codeExample: string | null
  codeLanguage: string | null
}

export interface StudioWorkshop {
  id: number
  slug: string
  title: string
  description: string
  category: Category
  gradient: Gradient
  illustration: GlassKind
  durationMinutes: number
  position: number
  published: boolean
  isPublic: boolean
  publishedAt: string | null
  updatedAt: string | null
  lessonsCount: number
  quizQuestionsCount: number
  qaCardsCount: number
  lessons?: StudioLesson[]
  quizQuestions?: StudioQuizQuestion[]
  qaCards?: StudioQaCard[]
}

export interface WorkshopInput {
  title: string
  slug?: string | null
  description: string
  category: Category
  gradient: Gradient
  illustration: GlassKind
  durationMinutes: number
  published?: boolean
  isPublic?: boolean
}

/** Ce que l'import va créer (POST /me/workshops/import/preview). */
export interface ImportPreview {
  title: string
  description: string
  category: Category
  gradient: Gradient
  illustration: GlassKind
  durationMinutes: number
  lessons: { title: string; kind: LessonKind; durationMinutes: number }[]
  quizQuestions: { prompt: string; optionsCount: number }[]
  qaCards: { shortTitle: string }[]
}

/** Aperçu d'un TP SQL : le schéma, les données et les solutions ont été vérifiés dans le bac à sable. */
export interface TpImportPreview {
  title: string
  summary: string
  difficulty: number
  durationMinutes: number
  tables: { name: string; columns: { name: string; type: string; key: 'PK' | 'FK' | null }[] }[]
  exercises: { title: string; hintsCount: number; maxPoints: number }[]
}

/** Un de mes TP SQL (#/components/schemas/StudioTp). */
export interface StudioTp {
  id: number
  slug: string
  title: string
  summary: string
  difficulty: number
  durationMinutes: number
  exercisesCount: number
  isPublic: boolean
  createdAt: string | null
}

export type LessonInput = Omit<StudioLesson, 'id' | 'position'> & { position?: number }
export type QuizQuestionInput = Omit<StudioQuizQuestion, 'id' | 'position' | 'options'> & {
  position?: number
  options: { id?: number; label: string; isCorrect: boolean }[]
}
export type QaCardInput = Omit<StudioQaCard, 'id' | 'position'> & { position?: number }

export const CATEGORY_LABELS: Record<Category, string> = {
  donnees: 'Données',
  algo: 'Algorithmique',
  reseaux: 'Réseaux',
  ia: 'IA',
  securite: 'Sécurité',
}

export const KIND_LABELS: Record<LessonKind, string> = {
  cours: 'Cours',
  exercice: 'Exercice',
  atelier: 'Atelier',
  cas: 'Étude de cas',
}

export const GRADIENTS: { id: Gradient; label: string }[] = [
  { id: 'blue', label: 'Bleu' },
  { id: 'pink', label: 'Rose' },
  { id: 'green', label: 'Vert' },
  { id: 'orange', label: 'Orange' },
  { id: 'violet', label: 'Violet' },
]

export const ILLUSTRATIONS: { id: GlassKind; label: string }[] = [
  { id: 'db', label: 'Base de données' },
  { id: 'cube', label: 'Cube' },
  { id: 'planet', label: 'Planète' },
  { id: 'bulb', label: 'Ampoule' },
  { id: 'shield', label: 'Bouclier' },
]
