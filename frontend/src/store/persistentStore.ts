import { useSyncExternalStore } from 'react'

/** Petite valeur gardée dans le navigateur et partagée entre les composants et les onglets. */
export function createPersistentStore<T>(key: string, parse: (raw: unknown) => T) {
  const listeners = new Set<() => void>()

  function read(): T {
    try {
      return parse(JSON.parse(localStorage.getItem(key) ?? 'null'))
    } catch {
      return parse(null)
    }
  }

  let value = read()

  function notify(next: T) {
    value = next
    listeners.forEach((listener) => listener())
  }

  window.addEventListener('storage', (event) => {
    if (event.key === key || event.key === null) notify(read())
  })

  const get = () => value

  function set(next: T) {
    try {
      localStorage.setItem(key, JSON.stringify(next))
    } catch {
      // Stockage plein ou refusé : la valeur reste valable jusqu'à la fermeture de la page.
    }
    notify(next)
  }

  function subscribe(listener: () => void) {
    listeners.add(listener)
    return () => void listeners.delete(listener)
  }

  return { get, set, use: () => useSyncExternalStore(subscribe, get) }
}
