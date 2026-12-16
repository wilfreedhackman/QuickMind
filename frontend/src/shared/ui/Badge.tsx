import type { ReactNode } from 'react'

type Tone = 'neutral' | 'onGradient' | 'success' | 'danger' | 'strong'

const TONE: Record<Tone, string> = {
  neutral: 'bg-surface-2 text-fg',
  onGradient: 'bg-white/65 text-on-grad',
  success: 'bg-success text-on-status',
  danger: 'bg-danger text-on-status',
  strong: 'bg-fg text-bg',
}

export function Badge({
  tone = 'neutral',
  children,
  className = '',
}: {
  tone?: Tone
  children: ReactNode
  className?: string
}) {
  return (
    <span
      className={`inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[13px] font-bold whitespace-nowrap ${TONE[tone]} ${className}`}
    >
      {children}
    </span>
  )
}
