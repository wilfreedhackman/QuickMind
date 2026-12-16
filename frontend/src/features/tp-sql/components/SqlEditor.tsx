import { useRef } from 'react'

interface Props {
  value: string
  onChange: (value: string) => void
  onRun: () => void
  label: string
}

/** Éditeur SQL : numéros de ligne, tabulation = 2 espaces, Ctrl/Cmd + Entrée pour exécuter. */
export function SqlEditor({ value, onChange, onRun, label }: Props) {
  const gutter = useRef<HTMLDivElement>(null)
  const lines = Math.max(6, value.split('\n').length)

  return (
    <div className="bg-code-bg text-code-fg flex overflow-hidden rounded-[20px] font-mono text-[14px] leading-6">
      <div
        ref={gutter}
        aria-hidden="true"
        className="text-code-muted overflow-hidden py-3.5 pr-2 pl-3.5 text-right select-none"
      >
        {Array.from({ length: lines }, (_, i) => (
          <div key={i}>{i + 1}</div>
        ))}
      </div>
      <textarea
        aria-label={label}
        value={value}
        spellCheck={false}
        autoCapitalize="off"
        autoCorrect="off"
        rows={lines}
        onChange={(e) => onChange(e.target.value)}
        onScroll={(e) => {
          if (gutter.current) gutter.current.scrollTop = e.currentTarget.scrollTop
        }}
        onKeyDown={(e) => {
          if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {
            e.preventDefault()
            onRun()
          } else if (e.key === 'Tab' && !e.shiftKey) {
            e.preventDefault()
            const el = e.currentTarget
            const { selectionStart: s, selectionEnd: end } = el
            onChange(`${value.slice(0, s)}  ${value.slice(end)}`)
            requestAnimationFrame(() => el.setSelectionRange(s + 2, s + 2))
          }
        }}
        placeholder="SELECT …"
        className="placeholder:text-code-muted min-h-[160px] flex-1 resize-y bg-transparent py-3.5 pr-4 pl-2 outline-none"
      />
    </div>
  )
}
