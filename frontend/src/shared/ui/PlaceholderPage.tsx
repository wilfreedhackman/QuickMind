import { ButtonLink } from './Button'
import { Page, PageTitle } from './Page'

/** Écran d'attente : route spécifiée mais livrée dans un lot ultérieur (docs/11-roadmap.md), ou 404. */
export function PlaceholderPage({
  title,
  text = 'Cet écran arrive dans un prochain lot.',
}: {
  title: string
  text?: string
}) {
  return (
    <Page>
      <PageTitle>{title}</PageTitle>
      <p className="text-muted mb-6">{text}</p>
      <ButtonLink to="/">Retour à l’accueil</ButtonLink>
    </Page>
  )
}
