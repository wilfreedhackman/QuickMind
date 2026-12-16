import { Button } from './Button'

export function Loading({ label = 'Chargement…' }: { label?: string }) {
  return (
    <p role="status" className="text-muted py-10 text-center font-semibold">
      {label}
    </p>
  )
}

export function ErrorState({ message, onRetry }: { message: string; onRetry?: () => void }) {
  return (
    <div role="alert" className="bg-surface flex flex-col items-start gap-3 rounded-[20px] p-5">
      <p className="font-semibold">{message}</p>
      {onRetry && (
        <Button variant="secondary" onClick={onRetry}>
          Réessayer
        </Button>
      )}
    </div>
  )
}

export function EmptyState({ title, text }: { title: string; text?: string }) {
  return (
    <div className="bg-surface rounded-[20px] p-6 text-center">
      <p className="text-lg font-extrabold">{title}</p>
      {text && <p className="text-muted mt-1 text-sm">{text}</p>}
    </div>
  )
}
