import { useIsMutating } from '@tanstack/react-query'
import { useEffect, useState } from 'react'
import { useLocation } from 'react-router'
import { useRegisterSW } from 'virtual:pwa-register/react'

const HOUR = 3_600_000

/** Une application installée peut rester ouverte des jours : on vérifie aussi à chaque retour dessus. */
function watchForUpdates(registration?: ServiceWorkerRegistration) {
  if (!registration) return
  // Hors ligne, la vérification échoue ; la suivante prendra le relais.
  const check = () => void registration.update().catch(() => undefined)
  setInterval(check, HOUR)
  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') check()
  })
}

/**
 * Installe la nouvelle version sans rien demander. Si une saisie ou un envoi est en cours,
 * attend la fin de l'envoi ou le changement de page pour ne rien faire perdre.
 */
export function AutoUpdate() {
  const { pathname } = useLocation()
  const [editedPath, setEditedPath] = useState<string>()
  const [activated, setActivated] = useState(false)
  const sending = useIsMutating() > 0
  const {
    needRefresh: [waiting],
    updateServiceWorker,
  } = useRegisterSW({
    onRegisteredSW: (_url, registration) => watchForUpdates(registration),
    // Vaut aussi pour les autres onglets ouverts : chacun attend son propre moment.
    onNeedReload: () => setActivated(true),
  })

  useEffect(() => {
    const markEdited = () => setEditedPath(pathname)
    document.addEventListener('input', markEdited)
    document.addEventListener('change', markEdited)
    return () => {
      document.removeEventListener('input', markEdited)
      document.removeEventListener('change', markEdited)
    }
  }, [pathname])

  const busy = sending || editedPath === pathname

  useEffect(() => {
    if (busy) return
    // Une page pas encore gérée par le service worker (première visite) doit d'abord être rechargée.
    if (activated || (waiting && !navigator.serviceWorker.controller)) window.location.reload()
    else if (waiting) void updateServiceWorker()
  }, [activated, busy, updateServiceWorker, waiting])

  return null
}
