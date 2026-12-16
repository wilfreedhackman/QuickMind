import type { ButtonHTMLAttributes } from 'react'
import { Link } from 'react-router'
import { Icon, type IconName } from './Icon'

const BASE = 'inline-flex size-12 shrink-0 items-center justify-center rounded-full'

interface Props extends ButtonHTMLAttributes<HTMLButtonElement> {
  icon: IconName
  label: string
  onGradient?: boolean
}

/** Bouton rond avec icône seule : aria-label obligatoire. */
export function IconButton({
  icon,
  label,
  onGradient,
  className = '',
  type = 'button',
  ...rest
}: Props) {
  return (
    <button
      type={type}
      aria-label={label}
      className={`${BASE} ${onGradient ? 'text-on-grad bg-white/60' : 'bg-surface-2 text-fg'} ${className}`}
      {...rest}
    >
      <Icon name={icon} />
    </button>
  )
}

export function IconLink({
  icon,
  label,
  to,
  onGradient,
}: {
  icon: IconName
  label: string
  to: string
  onGradient?: boolean
}) {
  return (
    <Link
      to={to}
      aria-label={label}
      className={`${BASE} ${onGradient ? 'text-on-grad bg-white/60' : 'bg-surface-2 text-fg'}`}
    >
      <Icon name={icon} />
    </Link>
  )
}
