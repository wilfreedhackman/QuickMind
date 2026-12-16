import { Link } from 'react-router'
import { errorMessage } from '@/shared/api/errors'
import { plural } from '@/shared/lib/format'
import { Badge } from '@/shared/ui/Badge'
import { ButtonLink } from '@/shared/ui/Button'
import { Icon } from '@/shared/ui/Icon'
import { ErrorState, Loading } from '@/shared/ui/States'
import type { StudioTp } from '../api/types'
import { useDeleteTp, useMyTps, useShareTp } from '../api/useStudio'
import { ConfirmDelete } from './ConfirmDelete'

/** Mes TP SQL : importés depuis un fichier .md ; partage dans l'espace public ou suppression. */
export function MyTpsSection() {
  const { data, isPending, isError, refetch } = useMyTps()

  return (
    <section aria-labelledby="mes-tp" className="mt-12">
      <h2 id="mes-tp" className="mb-4 text-xl font-extrabold">
        Mes TP SQL
      </h2>
      {isPending && <Loading />}
      {isError && (
        <ErrorState message="Impossible de charger tes TP." onRetry={() => void refetch()} />
      )}
      {data && data.length === 0 && (
        <div className="bg-surface flex flex-col items-start gap-3 rounded-3xl p-6">
          <p className="font-extrabold">Aucun TP SQL pour l’instant</p>
          <p className="text-muted text-sm">
            Choisis le format « TP SQL » dans « Créer un cours » : l’IA prépare une base de données
            et des exercices, corrigés automatiquement.
          </p>
          <ButtonLink to="/creer" variant="secondary">
            <Icon name="plus" size={18} /> Créer un TP SQL
          </ButtonLink>
        </div>
      )}
      {data && data.length > 0 && (
        <ul className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
          {data.map((tp) => (
            <li key={tp.id}>
              <TpRow tp={tp} />
            </li>
          ))}
        </ul>
      )}
    </section>
  )
}

function TpRow({ tp }: { tp: StudioTp }) {
  const share = useShareTp()
  const remove = useDeleteTp()
  const error = share.error ?? remove.error

  return (
    <div className="bg-surface flex flex-col gap-3 rounded-3xl p-4">
      <Link to={`/tp/${tp.slug}/exercices/1`} className="group flex items-center gap-3">
        <span className="bg-grad-violet text-on-grad flex size-12 shrink-0 items-center justify-center rounded-2xl">
          <Icon name="database" />
        </span>
        <span className="min-w-0 flex-1">
          <span className="mb-1 flex flex-wrap items-center gap-1.5">
            <Badge tone="neutral">TP SQL</Badge>
            {tp.isPublic && <Badge tone="strong">Public</Badge>}
          </span>
          <span className="block truncate font-extrabold group-hover:underline">{tp.title}</span>
          <span className="text-muted block text-xs font-medium">
            {plural(tp.exercisesCount, 'exercice')} · {tp.durationMinutes} min
          </span>
        </span>
        <Icon name="chevronRight" className="text-muted shrink-0" />
      </Link>
      <div className="flex items-center justify-between gap-3">
        <label className="flex cursor-pointer items-center gap-2 text-sm font-semibold">
          <input
            type="checkbox"
            className="accent-fg size-4"
            checked={tp.isPublic}
            disabled={share.isPending}
            onChange={(e) => share.mutate({ id: tp.id, isPublic: e.target.checked })}
          />
          Partager dans l’espace public
        </label>
        <ConfirmDelete
          label={`Supprimer le TP ${tp.title}`}
          disabled={remove.isPending}
          onConfirm={() => remove.mutate(tp.id)}
        />
      </div>
      {error && (
        <p role="alert" className="text-danger text-sm font-semibold">
          {errorMessage(error)}
        </p>
      )}
    </div>
  )
}
