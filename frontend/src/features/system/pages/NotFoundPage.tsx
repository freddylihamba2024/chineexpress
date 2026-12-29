import { SearchX } from 'lucide-react'
import { Link } from 'react-router'
import { buttonClass } from '@/components/ui/buttonClass'
import { SystemMessage } from '../components/SystemMessage'

export function NotFoundPage() {
  return (
    <SystemMessage icon={SearchX} tone="neutral" title="Page introuvable" text="La page que vous cherchez n’existe pas, a été déplacée, ou l’adresse saisie est incomplète.">
      <Link to="/" className={buttonClass('primary', 'min-h-11')}>Retour à l’accueil</Link>
      <Link to="/catalogue" className={buttonClass('outline', 'min-h-11')}>Voir le catalogue</Link>
    </SystemMessage>
  )
}
