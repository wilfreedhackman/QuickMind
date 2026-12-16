import { useCallback, useEffect, useRef, useState } from 'react'
import type { PGlite } from '@electric-sql/pglite'

type State =
  { status: 'loading' } | { status: 'ready'; db: PGlite } | { status: 'error'; message: string }

/**
 * Base PostgreSQL locale (PGlite, WASM) pour un TP : schéma + données de départ.
 * Chargée à la demande (import dynamique) pour ne pas alourdir le reste de l'application.
 * L'étudiant peut tout essayer ici ; « Réinitialiser » recrée la base.
 */
export function useTpDatabase(schemaSql: string | undefined, seedSql: string | undefined) {
  const [state, setState] = useState<State>({ status: 'loading' })
  const [generation, setGeneration] = useState(0)
  const current = useRef<PGlite | null>(null)

  useEffect(() => {
    if (schemaSql === undefined || seedSql === undefined) return
    let cancelled = false
    void (async () => {
      try {
        const { PGlite } = await import('@electric-sql/pglite')
        const db = await PGlite.create()
        await db.exec(schemaSql)
        await db.exec(seedSql)
        if (cancelled) {
          await db.close()
          return
        }
        current.current = db
        setState({ status: 'ready', db })
      } catch (e) {
        if (!cancelled)
          setState({
            status: 'error',
            message: e instanceof Error ? e.message : 'Base locale indisponible.',
          })
      }
    })()
    return () => {
      cancelled = true
      const db = current.current
      current.current = null
      if (db) void db.close()
    }
  }, [schemaSql, seedSql, generation])

  const reset = useCallback(() => {
    setState({ status: 'loading' })
    setGeneration((g) => g + 1)
  }, [])
  return { ...state, reset }
}
