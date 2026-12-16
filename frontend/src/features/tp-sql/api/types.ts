/** Miroirs de #/components/schemas/TpSummary, TpDetail et TpVerdict. */
export type TpStatus = 'todo' | 'in_progress' | 'done' | 'locked'

export interface TpSummary {
  id: number
  code: string
  slug: string
  title: string
  summary: string
  exercisesCount: number
  durationMinutes: number
  /** 1 (facile) à 3 (avancé). */
  difficulty: number
  status: TpStatus
  completedExercises: number
  /** Note sur 20 déjà formatée, ex. « 18/20 ». */
  grade: string | null
  /** TP créé par l'utilisateur connecté (import Markdown). */
  isMine: boolean
  /** Partagé dans l'espace public par son auteur. */
  isPublic: boolean
  /** Auteur d'un TP d'utilisateur ; absent ou null pour les TP de la plateforme. */
  author?: string | null
}

export interface TpTable {
  name: string
  columns: { name: string; type: string; key: 'PK' | 'FK' | null }[]
}

export interface TpExercise {
  id: number
  position: number
  title: string
  instructions: string
  hintsCount: number
  revealedHints: string[]
  maxPoints: number
  orderMatters: boolean
  status: 'done' | 'current' | 'todo'
}

export interface TpDetail extends TpSummary {
  schemaSql: string
  seedSql: string
  tables: TpTable[]
  exercises: TpExercise[]
}

export type Cell = string | number | boolean | null

export interface TpVerdict {
  isCorrect: boolean
  rowCount: number
  durationMs: number
  points: number
  diff:
    | { reason: 'columns'; expected: string[]; actual: string[] }
    | { reason: 'row_count'; expected: number; actual: number }
    | { reason: 'order' | 'values'; expected: Cell[][]; actual: Cell[][] }
    | null
  error: { code: 'syntax' | 'timeout' | 'read_only' | 'too_many_rows'; message: string } | null
  columns: string[]
  rows: Cell[][]
}
