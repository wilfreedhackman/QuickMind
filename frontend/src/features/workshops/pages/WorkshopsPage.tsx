import { useState } from 'react'
import { errorMessage } from '@/shared/api/errors'
import { ButtonLink } from '@/shared/ui/Button'
import { Icon } from '@/shared/ui/Icon'
import { Page, PageTitle } from '@/shared/ui/Page'
import { EmptyState, ErrorState, Loading } from '@/shared/ui/States'
import { CATEGORY_LABELS, type WorkshopCategory } from '../api/types'
import { useWorkshops } from '../api/useWorkshops'
import { WorkshopCard } from '../components/WorkshopCard'

type Filter = WorkshopCategory | 'all'

/** US-WS-01 : mes cours et les exemples ; cartes empilées en mobile, grille + filtres en desktop. */
export function WorkshopsPage() {
  const { data, isPending, isError, error, refetch } = useWorkshops()
  const [filter, setFilter] = useState<Filter>('all')
  const categories = Array.from(new Set(data?.map((w) => w.category) ?? []))
  const list = data?.filter((w) => filter === 'all' || w.category === filter) ?? []

  return (
    <Page wide>
      <PageTitle
        actions={
          <>
            <ButtonLink
              to="/espace-public"
              variant="secondary"
              aria-label="Espace public"
              className="max-sm:w-11 max-sm:px-0"
            >
              <Icon name="globe" size={18} />{' '}
              <span className="hidden sm:inline">Espace public</span>
            </ButtonLink>
            <ButtonLink to="/creer" aria-label="Créer un cours" className="max-sm:w-11 max-sm:px-0">
              <Icon name="plus" size={18} /> <span className="hidden sm:inline">Créer</span>
            </ButtonLink>
          </>
        }
      >
        Workshops
      </PageTitle>
      {categories.length > 1 && (
        <div
          role="group"
          aria-label="Filtrer par catégorie"
          className="-mx-5 mb-9 flex gap-2 overflow-x-auto px-5 pb-1 md:mx-0 md:px-0"
        >
          {(['all', ...categories] as Filter[]).map((c) => (
            <button
              key={c}
              type="button"
              aria-pressed={filter === c}
              onClick={() => setFilter(c)}
              className={`h-10 shrink-0 rounded-full px-4 text-sm font-bold ${filter === c ? 'bg-fg text-bg' : 'bg-surface-2 text-fg'}`}
            >
              {c === 'all' ? 'Tous' : CATEGORY_LABELS[c]}
            </button>
          ))}
        </div>
      )}
      {isPending && <Loading />}
      {isError && (
        <ErrorState
          message={errorMessage(error, 'Impossible de charger les workshops.')}
          onRetry={() => void refetch()}
        />
      )}
      {data && list.length === 0 && (
        <EmptyState title="Aucun workshop" text="Rien dans cette catégorie pour l’instant." />
      )}
      <div className="flex flex-col md:hidden">
        {list.map((w, i) => (
          <WorkshopCard key={w.id} workshop={w} index={i} />
        ))}
      </div>
      <div className="hidden gap-x-6 gap-y-14 pt-6 md:grid md:grid-cols-2 xl:grid-cols-3">
        {list.map((w, i) => (
          <WorkshopCard key={w.id} workshop={w} index={i} stacked={false} />
        ))}
      </div>
    </Page>
  )
}
