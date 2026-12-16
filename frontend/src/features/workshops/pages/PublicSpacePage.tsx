import { useState } from 'react'
import { errorMessage } from '@/shared/api/errors'
import { ButtonLink } from '@/shared/ui/Button'
import { Icon } from '@/shared/ui/Icon'
import { Page, PageTitle } from '@/shared/ui/Page'
import { EmptyState, ErrorState, Loading } from '@/shared/ui/States'
import { usePublicTps, usePublicWorkshops } from '../api/useWorkshops'
import { PublicTpList } from '../components/PublicTpList'
import { WorkshopCard } from '../components/WorkshopCard'

/** Espace public : les cours et TP SQL que leurs auteurs ont choisi de partager, révisables par tous. */
export function PublicSpacePage() {
  const [search, setSearch] = useState('')
  const { data, isPending, isError, error, refetch, isFetching } = usePublicWorkshops(search)
  const tps = usePublicTps(search)

  return (
    <Page wide>
      <PageTitle
        eyebrow="Partagés par la communauté"
        actions={
          <ButtonLink
            to="/mes-workshops"
            variant="secondary"
            aria-label="Partager un de mes cours"
            className="max-sm:w-11 max-sm:px-0"
          >
            <Icon name="globe" size={18} />{' '}
            <span className="hidden sm:inline">Partager un cours</span>
          </ButtonLink>
        }
      >
        Espace public
      </PageTitle>

      <div className="relative mb-9 max-w-md">
        <Icon
          name="search"
          size={18}
          className="text-muted pointer-events-none absolute top-1/2 left-4 -translate-y-1/2"
        />
        <input
          type="search"
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          placeholder="Rechercher un cours ou un TP"
          aria-label="Rechercher un cours ou un TP"
          className="bg-surface-2 text-fg placeholder:text-muted h-12 w-full rounded-full pr-4 pl-11"
        />
        {isFetching && !isPending && <span className="sr-only">Recherche…</span>}
      </div>

      {isPending && <Loading />}
      {isError && (
        <ErrorState
          message={errorMessage(error, 'Impossible de charger l’espace public.')}
          onRetry={() => void refetch()}
        />
      )}
      {data && data.length === 0 && (tps.data?.length ?? 0) === 0 && (
        <EmptyState
          title={search ? 'Aucun cours ne correspond' : 'Aucun cours partagé pour l’instant'}
          text={
            search
              ? 'Essaie un autre mot.'
              : 'Partage un de tes cours depuis « Mes workshops » pour lancer l’espace public.'
          }
        />
      )}
      {data && data.length > 0 && (
        <>
          <div className="flex flex-col md:hidden">
            {data.map((w, i) => (
              <WorkshopCard key={w.id} workshop={w} index={i} />
            ))}
          </div>
          <div className="hidden gap-x-6 gap-y-14 pt-6 md:grid md:grid-cols-2 xl:grid-cols-3">
            {data.map((w, i) => (
              <WorkshopCard key={w.id} workshop={w} index={i} stacked={false} />
            ))}
          </div>
        </>
      )}

      {tps.data && tps.data.length > 0 && <PublicTpList tps={tps.data} />}
    </Page>
  )
}
