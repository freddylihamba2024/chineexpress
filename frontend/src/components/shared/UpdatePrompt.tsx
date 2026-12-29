import { useRegisterSW } from 'virtual:pwa-register/react'
import { Button } from '@/components/ui/Button'

/** Propose la nouvelle version plutôt que de recharger la page en pleine saisie. */
export function UpdatePrompt() {
  const {
    needRefresh: [needRefresh],
    updateServiceWorker,
  } = useRegisterSW()

  if (!needRefresh) return null

  return (
    <div
      role="status"
      className="fixed inset-x-page-margin-mobile bottom-page-margin-mobile z-50 mx-auto flex max-w-md items-center justify-between gap-gutter-md rounded-md bg-primary-navy p-gutter-lg text-on-primary-navy"
    >
      <span>Une nouvelle version est disponible.</span>
      <Button onClick={() => void updateServiceWorker(true)}>Actualiser</Button>
    </div>
  )
}
