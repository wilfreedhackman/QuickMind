import type { ReactNode } from 'react'

/** Conteneur d'écran : marges mobile 20 px, desktop 40 px, place pour la barre flottante. */
export function Page({
  children,
  className = '',
  wide = false,
}: {
  children: ReactNode
  className?: string
  wide?: boolean
}) {
  return (
    <section
      className={`mx-auto w-full px-5 pt-12 pb-36 md:px-10 md:pt-10 md:pb-16 ${wide ? 'max-w-6xl' : 'max-w-3xl'} ${className}`}
    >
      {children}
    </section>
  )
}

export function PageTitle({
  children,
  eyebrow,
  actions,
}: {
  children: ReactNode
  eyebrow?: ReactNode
  actions?: ReactNode
}) {
  return (
    <div className="mb-6 flex items-center justify-between gap-3">
      <div className="min-w-0">
        {eyebrow && <p className="text-muted mb-0.5 text-sm font-medium">{eyebrow}</p>}
        <h1 className="text-[34px] leading-tight font-extrabold tracking-tight">{children}</h1>
      </div>
      {actions && <div className="flex shrink-0 items-center gap-2">{actions}</div>}
    </div>
  )
}
