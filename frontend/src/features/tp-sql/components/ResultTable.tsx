import type { Cell } from '../api/types'

function show(v: Cell) {
  if (v === null) return <span className="text-muted italic">NULL</span>
  return String(v)
}

export function ResultTable({
  columns,
  rows,
  caption,
}: {
  columns: string[]
  rows: Cell[][]
  caption: string
}) {
  if (columns.length === 0) return null
  return (
    <div className="border-line max-h-[360px] overflow-auto rounded-[20px] border">
      <table className="w-full text-left text-sm">
        <caption className="sr-only">{caption}</caption>
        <thead className="bg-surface-2 sticky top-0">
          <tr>
            {columns.map((c, i) => (
              <th key={`${c}-${i}`} scope="col" className="px-3 py-2 font-bold whitespace-nowrap">
                {c}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {rows.map((r, i) => (
            <tr key={i} className="border-line border-t">
              {r.map((v, j) => (
                <td key={j} className="px-3 py-2 font-mono whitespace-nowrap">
                  {show(v)}
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}
