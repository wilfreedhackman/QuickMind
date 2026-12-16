import { Icon } from '@/shared/ui/Icon'

export type OptionState = 'idle' | 'selected' | 'correct' | 'wrong' | 'dimmed'

const STYLE: Record<OptionState, string> = {
  idle: 'border-line bg-surface',
  selected: 'border-fg bg-surface',
  correct: 'border-success bg-success text-on-status',
  wrong: 'border-danger bg-danger text-on-status',
  dimmed: 'border-line bg-surface text-muted',
}

/** Proposition de QCM. Le retour juste/faux ne repose pas sur la couleur seule (icône + texte). */
export function QuizOption({
  letter,
  label,
  state,
  disabled,
  onPick,
}: {
  letter: string
  label: string
  state: OptionState
  disabled: boolean
  onPick: () => void
}) {
  return (
    <button
      type="button"
      onClick={onPick}
      disabled={disabled}
      aria-pressed={state === 'selected'}
      className={`flex min-h-[60px] w-full items-center gap-3.5 rounded-[20px] border-2 px-4 py-3 text-left text-base font-semibold disabled:cursor-default ${STYLE[state]}`}
    >
      <span
        className={`flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-extrabold ${state === 'correct' || state === 'wrong' ? 'bg-white/25' : 'bg-surface-2'}`}
      >
        {state === 'correct' ? (
          <Icon name="check" size={16} strokeWidth={3} />
        ) : state === 'wrong' ? (
          <Icon name="close" size={16} strokeWidth={3} />
        ) : (
          letter
        )}
      </span>
      <span className="flex-1">{label}</span>
      {state === 'correct' && <span className="sr-only">Bonne réponse</span>}
      {state === 'wrong' && <span className="sr-only">Ta réponse, fausse</span>}
    </button>
  )
}
