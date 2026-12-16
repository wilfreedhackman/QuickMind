import type { ReactNode } from 'react'
import { Link } from 'react-router'
import { GlassIllustration } from '@/shared/ui/GlassIllustration'
import { Icon } from '@/shared/ui/Icon'

export function AuthLayout({
  title,
  subtitle,
  children,
  back = '/bienvenue',
}: {
  title: string
  subtitle?: string
  children: ReactNode
  back?: string
}) {
  return (
    <main className="bg-bg text-fg min-h-dvh">
      <div className="mx-auto flex max-w-md flex-col gap-6 px-6 pt-10 pb-12">
        <div className="flex items-center justify-between">
          <Link
            to={back}
            aria-label="Retour"
            className="bg-surface-2 flex size-12 items-center justify-center rounded-full"
          >
            <Icon name="arrowLeft" />
          </Link>
          <GlassIllustration kind="planet" className="size-20" />
        </div>
        <div>
          <h1 className="text-[34px] leading-tight font-extrabold tracking-tight">{title}</h1>
          {subtitle && <p className="text-muted mt-1">{subtitle}</p>}
        </div>
        {children}
      </div>
    </main>
  )
}
