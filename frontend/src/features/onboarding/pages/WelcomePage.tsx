import { useEffect } from 'react'
import { ButtonLink } from '@/shared/ui/Button'
import { GlassIllustration } from '@/shared/ui/GlassIllustration'

/** US-ONB-01 : écran de bienvenue (visuel en verre, « Commencer », « J'ai déjà un compte »). */
export function WelcomePage() {
  useEffect(() => {
    localStorage.setItem('rc.visited', '1')
  }, [])

  return (
    <main className="bg-bg text-fg mx-auto flex min-h-dvh max-w-md flex-col md:max-w-5xl md:flex-row md:items-center md:gap-12 md:px-10">
      <div
        className="relative h-[440px] shrink-0 overflow-hidden md:h-[560px] md:flex-1"
        aria-hidden="true"
      >
        <div className="bg-grad-blue absolute top-20 left-8 size-48 rounded-full opacity-60 blur-[50px]" />
        <div className="bg-grad-pink absolute top-40 right-5 size-44 rounded-full opacity-55 blur-[50px]" />
        <div className="bg-grad-green absolute top-72 left-28 size-36 rounded-full opacity-50 blur-[50px]" />
        <GlassIllustration
          kind="planet"
          className="absolute top-24 left-1/2 size-52 -translate-x-1/2"
        />
        <GlassIllustration
          kind="db"
          className="absolute top-[280px] left-4 size-32 -rotate-[10deg]"
        />
        <GlassIllustration
          kind="cube"
          className="absolute top-[290px] right-5 size-28 rotate-[8deg]"
        />
        <GlassIllustration
          kind="bulb"
          className="absolute top-16 right-10 size-20 rotate-[14deg]"
        />
      </div>
      <div className="flex flex-1 flex-col justify-end gap-4 px-7 pb-10 md:justify-center md:px-0">
        <span className="bg-surface-2 text-muted self-start rounded-full px-3.5 py-2 text-[13px] font-semibold">
          Revision Cours
        </span>
        <h1 className="text-[40px] leading-[1.05] font-extrabold tracking-[-0.03em] md:text-5xl">
          Révise mieux,
          <br />
          ensemble.
        </h1>
        <p className="text-muted text-base leading-relaxed">
          Des workshops guidés, un défi chaque jour et un classement pour garder le rythme toute
          l’année.
        </p>
        <ButtonLink to="/inscription" size="lg" className="mt-2">
          Commencer
        </ButtonLink>
        <ButtonLink to="/connexion" variant="ghost">
          J’ai déjà un compte
        </ButtonLink>
      </div>
    </main>
  )
}
