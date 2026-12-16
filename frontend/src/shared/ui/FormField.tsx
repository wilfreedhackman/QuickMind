import {
  forwardRef,
  useId,
  type InputHTMLAttributes,
  type ReactNode,
  type SelectHTMLAttributes,
  type TextareaHTMLAttributes,
} from 'react'

const control = (error?: string) =>
  `bg-surface-2 text-fg placeholder:text-muted w-full rounded-[14px] border-2 px-4 text-base ${error ? 'border-danger' : 'border-transparent'}`

function Wrapper({
  id,
  label,
  hint,
  error,
  children,
}: {
  id: string
  label: string
  hint?: ReactNode
  error?: string
  children: ReactNode
}) {
  return (
    <div className="flex flex-col gap-1.5">
      <label htmlFor={id} className="text-sm font-bold">
        {label}
      </label>
      {children}
      {hint && !error && (
        <p id={`${id}-hint`} className="text-muted text-xs">
          {hint}
        </p>
      )}
      {error && (
        <p id={`${id}-error`} className="text-danger text-sm font-semibold">
          {error}
        </p>
      )}
    </div>
  )
}

function describedBy(id: string, hint?: ReactNode, error?: string) {
  return error ? `${id}-error` : hint ? `${id}-hint` : undefined
}

interface Common {
  label: string
  hint?: ReactNode
  error?: string
}

/** Champs de formulaire partagés (libellé visible, aide, erreur liée par aria-describedby). */
export const InputField = forwardRef<
  HTMLInputElement,
  Common & InputHTMLAttributes<HTMLInputElement>
>(function InputField({ label, hint, error, id, className = '', ...rest }, ref) {
  const autoId = useId()
  const inputId = id ?? autoId
  return (
    <Wrapper id={inputId} label={label} hint={hint} error={error}>
      <input
        ref={ref}
        id={inputId}
        aria-invalid={error ? true : undefined}
        aria-describedby={describedBy(inputId, hint, error)}
        className={`${control(error)} h-12 ${className}`}
        {...rest}
      />
    </Wrapper>
  )
})

export const TextAreaField = forwardRef<
  HTMLTextAreaElement,
  Common & TextareaHTMLAttributes<HTMLTextAreaElement>
>(function TextAreaField({ label, hint, error, id, className = '', ...rest }, ref) {
  const autoId = useId()
  const inputId = id ?? autoId
  return (
    <Wrapper id={inputId} label={label} hint={hint} error={error}>
      <textarea
        ref={ref}
        id={inputId}
        aria-invalid={error ? true : undefined}
        aria-describedby={describedBy(inputId, hint, error)}
        className={`${control(error)} min-h-24 resize-y py-3 ${className}`}
        {...rest}
      />
    </Wrapper>
  )
})

export const SelectField = forwardRef<
  HTMLSelectElement,
  Common & SelectHTMLAttributes<HTMLSelectElement>
>(function SelectField({ label, hint, error, id, className = '', children, ...rest }, ref) {
  const autoId = useId()
  const inputId = id ?? autoId
  return (
    <Wrapper id={inputId} label={label} hint={hint} error={error}>
      <select
        ref={ref}
        id={inputId}
        aria-invalid={error ? true : undefined}
        aria-describedby={describedBy(inputId, hint, error)}
        className={`${control(error)} h-12 ${className}`}
        {...rest}
      >
        {children}
      </select>
    </Wrapper>
  )
})

export const CheckboxField = forwardRef<
  HTMLInputElement,
  { label: string; hint?: string } & InputHTMLAttributes<HTMLInputElement>
>(function CheckboxField({ label, hint, id, ...rest }, ref) {
  const autoId = useId()
  const inputId = id ?? autoId
  return (
    <div className="flex items-start gap-3">
      <input
        ref={ref}
        id={inputId}
        type="checkbox"
        className="accent-fg mt-0.5 size-5 shrink-0"
        aria-describedby={hint ? `${inputId}-hint` : undefined}
        {...rest}
      />
      <label htmlFor={inputId} className="text-sm font-bold">
        {label}
        {hint && (
          <span id={`${inputId}-hint`} className="text-muted block text-xs font-medium">
            {hint}
          </span>
        )}
      </label>
    </div>
  )
})
