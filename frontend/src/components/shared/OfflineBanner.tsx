import { WifiOff } from 'lucide-react'
import { useOnlineStatus } from '@/hooks/useOnlineStatus'

export function OfflineBanner() {
  if (useOnlineStatus()) return null

  return (
    <div
      role="status"
      className="flex items-center justify-center gap-gutter-xs bg-error px-page-margin-mobile py-gutter-sm font-label text-label-md text-on-error"
    >
      <WifiOff className="size-4" aria-hidden="true" />
      Connexion internet interrompue
    </div>
  )
}
