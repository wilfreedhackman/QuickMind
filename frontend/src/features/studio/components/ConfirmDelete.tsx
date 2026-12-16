import { useEffect, useState } from 'react'
import { Icon } from '@/shared/ui/Icon'

/** Suppression en deux temps (pas de boîte de dialogue native) : « Supprimer » puis « Confirmer ». */
export function ConfirmDelete({
  label,
  onConfirm,
  disabled,
}: {
  label: string
  onConfirm: () => void
  disabled?: boolean
}) {
  const [armed, setArmed] = useState(false)
  useEffect(() => {
    if (!armed) return
    const t = setTimeout(() => setArmed(false), 4000)
    return () => clearTimeout(t)
  }, [armed])

  return armed ? (
    <button
      type="button"
      disabled={disabled}
      onClick={onConfirm}
      className="bg-danger text-on-status h-10 rounded-full px-4 text-sm font-bold"
    >
      Confirmer
    </button>
  ) : (
    <button
      type="button"
      disabled={disabled}
      onClick={() => setArmed(true)}
      aria-label={label}
      className="bg-surface-2 text-fg flex size-10 items-center justify-center rounded-full"
    >
      <Icon name="trash" size={18} />
    </button>
  )
}
