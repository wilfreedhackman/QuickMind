import { useState, type ReactNode } from 'react'
import { Button } from '@/shared/ui/Button'
import { Icon } from '@/shared/ui/Icon'
import { EmptyState } from '@/shared/ui/States'
import { ConfirmDelete } from './ConfirmDelete'

interface Item {
  id: number
  position: number
}

interface Props<T extends Item> {
  items: T[]
  noun: string
  addLabel: string
  emptyText: string
  renderSummary: (item: T) => ReactNode
  /** Formulaire d'édition (item) ou de création (null). onDone ferme le formulaire. */
  renderForm: (item: T | null, onDone: () => void) => ReactNode
  onMove: (item: T, to: number) => void
  onDelete: (item: T) => void
  busy?: boolean
}

/** Liste ordonnée d'éléments de contenu : monter, descendre, modifier, supprimer, ajouter. */
export function ContentList<T extends Item>({
  items,
  noun,
  addLabel,
  emptyText,
  renderSummary,
  renderForm,
  onMove,
  onDelete,
  busy,
}: Props<T>) {
  const [editing, setEditing] = useState<number | 'new' | null>(null)
  const close = () => setEditing(null)

  return (
    <div className="flex flex-col gap-2.5">
      {items.length === 0 && editing !== 'new' && <EmptyState title={emptyText} />}
      <ol className="flex flex-col gap-2.5">
        {items.map((item, i) => (
          <li key={item.id} className="bg-surface rounded-3xl p-4">
            {editing === item.id ? (
              renderForm(item, close)
            ) : (
              <div className="flex flex-wrap items-center gap-3">
                <span className="bg-surface-2 flex size-10 shrink-0 items-center justify-center rounded-full text-sm font-extrabold">
                  {item.position}
                </span>
                <div className="min-w-0 flex-1 basis-40">{renderSummary(item)}</div>
                <div className="ml-auto flex shrink-0 items-center gap-1.5">
                  <button
                    type="button"
                    disabled={busy || i === 0}
                    onClick={() => onMove(item, item.position - 1)}
                    aria-label={`Monter ${noun} ${item.position}`}
                    className="bg-surface-2 flex size-10 items-center justify-center rounded-full disabled:opacity-40"
                  >
                    <Icon name="arrowUp" size={18} />
                  </button>
                  <button
                    type="button"
                    disabled={busy || i === items.length - 1}
                    onClick={() => onMove(item, item.position + 1)}
                    aria-label={`Descendre ${noun} ${item.position}`}
                    className="bg-surface-2 flex size-10 items-center justify-center rounded-full disabled:opacity-40"
                  >
                    <Icon name="arrowDown" size={18} />
                  </button>
                  <button
                    type="button"
                    onClick={() => setEditing(item.id)}
                    aria-label={`Modifier ${noun} ${item.position}`}
                    className="bg-surface-2 flex size-10 items-center justify-center rounded-full"
                  >
                    <Icon name="pencil" size={18} />
                  </button>
                  <ConfirmDelete
                    label={`Supprimer ${noun} ${item.position}`}
                    disabled={busy}
                    onConfirm={() => onDelete(item)}
                  />
                </div>
              </div>
            )}
          </li>
        ))}
      </ol>
      {editing === 'new' ? (
        <div className="bg-surface rounded-3xl p-4">{renderForm(null, close)}</div>
      ) : (
        <Button variant="secondary" className="self-start" onClick={() => setEditing('new')}>
          <Icon name="plus" size={18} /> {addLabel}
        </Button>
      )}
    </div>
  )
}
