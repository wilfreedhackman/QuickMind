interface Props {
  value: number
  max: number
  label: string
  /** Remplissage : jeton fg par défaut, ou classe de dégradé. */
  fillClass?: string
  trackClass?: string
  className?: string
}

export function ProgressBar({
  value,
  max,
  label,
  fillClass = 'bg-fg',
  trackClass = 'bg-surface-2',
  className = 'h-2',
}: Props) {
  const pct = max > 0 ? Math.min(100, Math.round((value / max) * 100)) : 0
  return (
    <div
      role="progressbar"
      aria-label={label}
      aria-valuemin={0}
      aria-valuemax={max}
      aria-valuenow={value}
      className={`overflow-hidden rounded-full ${trackClass} ${className}`}
    >
      <div className={`h-full rounded-full ${fillClass}`} style={{ width: `${pct}%` }} />
    </div>
  )
}
