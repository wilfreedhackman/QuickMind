import { Link } from 'react-router'
import { plural } from '@/shared/lib/format'
import { Badge } from '@/shared/ui/Badge'
import { ButtonLink } from '@/shared/ui/Button'
import { GlassIllustration } from '@/shared/ui/GlassIllustration'
import { GRADIENT_CLASS } from '@/shared/ui/gradients'
import { Icon } from '@/shared/ui/Icon'
import { Page, PageTitle } from '@/shared/ui/Page'
import { ErrorState, Loading } from '@/shared/ui/States'
import { CATEGORY_LABELS } from '../api/types'
import { useMyWorkshops } from '../api/useStudio'
import { MyTpsSection } from '../components/MyTpsSection'

/** Mes workshops : les cours et TP SQL que j'ai importés, à corriger, publier ou partager. */
export function MyWorkshopsPage() {
  const { data, isPending, isError, refetch } = useMyWorkshops()

  return (
    <Page wide>
      <PageTitle
        eyebrow="Créés par toi"
        actions={
          <ButtonLink to="/creer">
            <Icon name="plus" size={18} /> Créer
          </ButtonLink>
        }
      >
        Mes workshops
      </PageTitle>

      {isPending && <Loading />}
      {isError && (
        <ErrorState message="Impossible de charger tes workshops." onRetry={() => void refetch()} />
      )}
      {data && data.length === 0 && (
        <div className="bg-surface flex flex-col items-start gap-3 rounded-3xl p-6">
          <p className="text-lg font-extrabold">Tu n’as encore créé aucun cours</p>
          <p className="text-muted text-sm">
            Copie un prompt, fais générer ton cours par une IA, puis dépose le fichier .md : ton
            cours est prêt à réviser.
          </p>
          <ButtonLink to="/creer">
            <Icon name="plus" size={18} /> Créer mon premier cours
          </ButtonLink>
        </div>
      )}

      {data && data.length > 0 && (
        <ul className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
          {data.map((w) => (
            <li key={w.id}>
              <Link
                to={`/mes-workshops/${w.id}`}
                className="bg-surface hover:bg-surface-2 flex items-center gap-4 rounded-3xl p-3 pr-4 transition-colors"
              >
                <span
                  className={`relative size-20 shrink-0 overflow-hidden rounded-[20px] ${GRADIENT_CLASS[w.gradient]}`}
                  aria-hidden="true"
                >
                  <GlassIllustration
                    kind={w.illustration}
                    className="absolute -right-2 -bottom-2 size-20"
                  />
                </span>
                <span className="min-w-0 flex-1">
                  <span className="mb-1 flex flex-wrap items-center gap-1.5">
                    <Badge tone={w.published ? 'success' : 'neutral'}>
                      {w.published ? 'Publié' : 'Brouillon'}
                    </Badge>
                    {w.isPublic && <Badge tone="strong">Public</Badge>}
                    <span className="text-muted text-xs font-semibold">
                      {CATEGORY_LABELS[w.category]}
                    </span>
                  </span>
                  <span className="block truncate font-extrabold">{w.title}</span>
                  <span className="text-muted block text-xs font-medium">
                    {plural(w.lessonsCount, 'leçon')} · {plural(w.quizQuestionsCount, 'question')} ·{' '}
                    {plural(w.qaCardsCount, 'carte')}
                  </span>
                </span>
                <Icon name="chevronRight" className="text-muted shrink-0" />
              </Link>
            </li>
          ))}
        </ul>
      )}

      <MyTpsSection />
    </Page>
  )
}
