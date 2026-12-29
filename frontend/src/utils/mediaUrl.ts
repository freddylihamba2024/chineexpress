import { env } from '@/constants/env'

/** Les images du catalogue (« /media/… ») sont servies par le même serveur que l'API. */
export function mediaUrl(path: string): string {
  return new URL(path, new URL(env.apiBaseUrl, window.location.origin)).href
}
