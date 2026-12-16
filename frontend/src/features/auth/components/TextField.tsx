import { forwardRef, useId, type InputHTMLAttributes } from 'react'

interface Props extends InputHTMLAttributes<HTMLInputElement> {
  label: string
  error?: string
}

/** Champ de formulaire : libellé visible, erreur sous le champ (US-AUTH-01). */
export const TextField = forwardRef<HTMLInputElement, Props>(function TextField(
  { label, error, id, ...rest },
  ref,
) {
  const autoId = useId()
  const inputId = id ?? autoId
  const errorId = `${inputId}-error`
  return (
    <div className="flex flex-col gap-1.5">
      <label htmlFor={inputId} className="text-sm font-bold">
        {label}
      </label>
      <input
        ref={ref}
        id={inputId}
        aria-invalid={error ? true : undefined}
        aria-describedby={error ? errorId : undefined}
        className={`bg-surface text-fg placeholder:text-muted h-13 rounded-[14px] border-2 px-4 text-base ${error ? 'border-danger' : 'border-line'}`}
        {...rest}
      />
      {error && (
        <p id={errorId} className="text-danger text-sm font-semibold">
          {error}
        </p>
      )}
    </div>
  )
})
