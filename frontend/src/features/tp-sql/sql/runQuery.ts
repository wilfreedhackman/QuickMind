import type { PGlite } from '@electric-sql/pglite'
import type { Cell } from '../api/types'

export interface LocalResult {
  columns: string[]
  rows: Cell[][]
  rowCount: number
  durationMs: number
  /** Nombre de lignes modifiées quand la dernière instruction n'est pas une lecture. */
  affectedRows?: number
}

const MAX_ROWS = 200

function toCell(v: unknown): Cell {
  if (v === null || v === undefined) return null
  if (typeof v === 'string' || typeof v === 'number' || typeof v === 'boolean') return v
  if (v instanceof Date)
    return v
      .toISOString()
      .slice(0, v.getUTCHours() || v.getUTCMinutes() ? 19 : 10)
      .replace('T', ' ')
  if (typeof v === 'bigint') return v.toString()
  return JSON.stringify(v)
}

/** Exécute la requête dans la base locale (PGlite) et renvoie le résultat de la dernière instruction. */
export async function runQuery(db: PGlite, sql: string): Promise<LocalResult> {
  const start = performance.now()
  const results = await db.exec(sql, { rowMode: 'array' })
  const last = results.at(-1)
  const durationMs = Math.round(performance.now() - start)
  if (!last) return { columns: [], rows: [], rowCount: 0, durationMs }
  const rows = (last.rows as unknown[][]).map((r) => r.map(toCell))
  return {
    columns: last.fields.map((f) => f.name),
    rows: rows.slice(0, MAX_ROWS),
    rowCount: rows.length,
    durationMs,
    affectedRows: last.fields.length === 0 ? last.affectedRows : undefined,
  }
}

/** Retire le préfixe « error: » et garde le message lisible. */
export function sqlErrorMessage(error: unknown): string {
  const message = error instanceof Error ? error.message : String(error)
  return message.replace(/^error:\s*/i, '')
}
