/** Page provisoire pour les routes spécifiées mais pas encore développées (voir docs/11-roadmap.md). */
export function PlaceholderPage({ title }: { title: string }) {
  return (
    <section className="px-5 pt-14 pb-36 md:px-10">
      <h1 className="text-[34px] font-extrabold tracking-tight">{title}</h1>
      <p className="text-muted mt-2">À implémenter selon la maquette.</p>
    </section>
  )
}
