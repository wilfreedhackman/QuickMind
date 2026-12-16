/** Dégradés des cartes (docs/05-design-system.md §3). Identiques dans tous les thèmes. */
export type Gradient = 'blue' | 'pink' | 'green' | 'orange' | 'violet'

export const GRADIENT_CLASS: Record<Gradient, string> = {
  blue: 'bg-grad-blue',
  pink: 'bg-grad-pink',
  green: 'bg-grad-green',
  orange: 'bg-grad-orange',
  violet: 'bg-grad-violet',
}

const ORDER: Gradient[] = ['pink', 'blue', 'green', 'orange', 'violet']

/** Dégradé stable pour un avatar, à partir d'un identifiant. */
export function avatarGradient(id: number): string {
  return GRADIENT_CLASS[ORDER[Math.abs(id) % ORDER.length]]
}
