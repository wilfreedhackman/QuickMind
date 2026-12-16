import { GlassIllustration, type GlassKind } from '@/shared/ui/GlassIllustration'
import { GRADIENT_CLASS, type Gradient } from '@/shared/ui/gradients'
import { plural } from '@/shared/lib/format'

/** Aperçu en direct de la carte telle qu’elle apparaîtra dans « Workshops ». */
export function WorkshopPreview({
  title,
  description,
  gradient,
  illustration,
  lessonsCount,
  durationMinutes,
}: {
  title: string
  description: string
  gradient: Gradient
  illustration: GlassKind
  lessonsCount: number
  durationMinutes: number
}) {
  return (
    <div
      className={`text-on-grad relative flex min-h-[200px] flex-col justify-end gap-2 overflow-hidden rounded-[28px] p-5 pt-24 ${GRADIENT_CLASS[gradient]}`}
      aria-label="Aperçu de la carte"
    >
      <GlassIllustration kind={illustration} className="absolute -top-2 -right-2 size-32" />
      <span className="text-[22px] leading-tight font-extrabold tracking-tight">
        {title || 'Titre du workshop'}
      </span>
      <span className="text-on-grad-muted line-clamp-2 text-sm">
        {description || 'Une phrase pour donner envie de commencer.'}
      </span>
      <span className="text-[13px] font-semibold">
        {plural(lessonsCount, 'leçon')} · {durationMinutes} min
      </span>
    </div>
  )
}
