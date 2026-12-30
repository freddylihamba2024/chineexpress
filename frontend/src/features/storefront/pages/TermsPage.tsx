import { LegalPage } from '../components/LegalPage'
import { terms } from '../legal'

export function TermsPage() {
  return <LegalPage title="Conditions d’utilisation" description="Devis, paiement, transport et annulation : les règles d’une commande avec Chine Express RDC." sections={terms} />
}
