import type { TpTable } from '../api/types'

/** US-TP-02 : tables du TP avec clés primaires et étrangères. */
export function SchemaCards({ tables }: { tables: TpTable[] }) {
  return (
    <div className="flex gap-2.5 overflow-x-auto pb-1">
      {tables.map((t) => (
        <section
          key={t.name}
          aria-label={`Table ${t.name}`}
          className="bg-surface min-w-[180px] rounded-[20px] p-3.5"
        >
          <h3 className="mb-2 font-mono text-sm font-extrabold">{t.name}</h3>
          <ul className="flex flex-col gap-1 text-[13px]">
            {t.columns.map((c) => (
              <li key={c.name} className="flex items-center gap-2">
                <span className="font-mono font-semibold">{c.name}</span>
                <span className="text-muted flex-1 truncate">{c.type}</span>
                {c.key && (
                  <span className="bg-surface-2 rounded-md px-1.5 text-[11px] font-bold">
                    {c.key}
                  </span>
                )}
              </li>
            ))}
          </ul>
        </section>
      ))}
    </div>
  )
}
