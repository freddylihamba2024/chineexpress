import { LegalPage } from '../components/LegalPage'
import { privacy } from '../legal'

export function PrivacyPage() {
  return <LegalPage title="Confidentialité" description="Les informations que Chine Express RDC garde, pourquoi, et comment les corriger." sections={privacy} />
}
