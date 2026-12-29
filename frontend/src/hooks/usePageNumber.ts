import { useSearchParams } from 'react-router'

/** Page demandée dans l'adresse ; 1 si elle est invalide. */
export function usePageNumber(): number {
  const [params] = useSearchParams()
  const value = params.get('page') ?? ''
  return /^[1-9]\d{0,5}$/.test(value) ? Number(value) : 1
}
