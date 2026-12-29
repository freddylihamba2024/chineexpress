import { TriangleAlert } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import { buttonClass } from '@/components/ui/buttonClass'
import { SystemMessage } from '../components/SystemMessage'

/** Affichée lorsqu'une erreur de rendu n'a été traitée par aucun écran. */
export function ErrorPage() {
  return (
    <SystemMessage icon={TriangleAlert} tone="accent" title="Une erreur est survenue" text="La page n’a pas pu s’afficher. Actualisez-la ; si le problème continue, contactez-nous depuis l’aide.">
      <Button className="min-h-11" onClick={() => window.location.reload()}>Actualiser la page</Button>
      {/* Lien simple, et non Link : l'application est en panne et doit être rechargée. */}
      <a href="/aide" className={buttonClass('outline', 'min-h-11')}>Ouvrir l’aide</a>
    </SystemMessage>
  )
}
