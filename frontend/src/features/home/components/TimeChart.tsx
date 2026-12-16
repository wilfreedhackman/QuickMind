import { useState } from 'react'
import type { Dashboard } from '../api/useDashboard'

function hours(minutes: number) {
  const h = minutes / 60
  return h >= 10 ? `${Math.round(h)} h` : `${h.toFixed(1).replace('.', ',').replace(',0', '')} h`
}

/** US-HOME-03 : barres théorie / pratique par jour du mois et totaux. */
export function TimeChart({ days }: { days: Dashboard['timeSpent'] }) {
  const max = Math.max(60, ...days.map((d) => d.theoryMinutes + d.practiceMinutes))
  const theory = days.reduce((s, d) => s + d.theoryMinutes, 0)
  const practice = days.reduce((s, d) => s + d.practiceMinutes, 0)
  const [today] = useState(() => new Date().toLocaleDateString('en-CA'))

  return (
    <div className="flex flex-col gap-4">
      <div
        className="flex h-36 items-end gap-[3px]"
        role="img"
        aria-label={`Temps de révision ce mois : ${hours(theory)} de théorie et ${hours(practice)} de pratique`}
      >
        {days.map((d) => {
          const empty = d.theoryMinutes + d.practiceMinutes === 0
          return (
            <div
              key={d.date}
              className="flex h-full flex-1 flex-col justify-end gap-[3px]"
              title={`${d.date} : ${d.theoryMinutes} min théorie, ${d.practiceMinutes} min pratique`}
            >
              {empty ? (
                <div className={`h-1 rounded ${d.date === today ? 'bg-muted' : 'bg-surface-2'}`} />
              ) : (
                <>
                  {d.theoryMinutes > 0 && (
                    <div
                      className="bg-chart-theory rounded"
                      style={{ height: `${(d.theoryMinutes / max) * 100}%` }}
                    />
                  )}
                  {d.practiceMinutes > 0 && (
                    <div
                      className="bg-chart-practice rounded"
                      style={{ height: `${(d.practiceMinutes / max) * 100}%` }}
                    />
                  )}
                </>
              )}
            </div>
          )
        })}
      </div>
      <div className="text-muted flex gap-5 text-[13px] font-semibold">
        <span className="inline-flex items-center gap-1.5">
          <span className="bg-chart-theory size-2.5 rounded-[3px]" />
          Théorie
        </span>
        <span className="inline-flex items-center gap-1.5">
          <span className="bg-chart-practice size-2.5 rounded-[3px]" />
          Pratique
        </span>
      </div>
      <dl className="grid grid-cols-3 gap-2">
        {[
          ['Total', theory + practice],
          ['Pratique', practice],
          ['Théorie', theory],
        ].map(([label, value]) => (
          <div key={label as string}>
            <dd className="text-lg font-extrabold">{hours(value as number)}</dd>
            <dt className="text-muted text-xs">{label}</dt>
          </div>
        ))}
      </dl>
    </div>
  )
}
