import { useQuery } from '@tanstack/react-query'
import { getRates } from '@/services/reference'

/** Francs congolais pour 1 USD, ou null si aucun taux n'est enregistré. */
export function useCdfRate(): number | null {
  const { data } = useQuery({ queryKey: ['reference', 'rates'], queryFn: getRates, staleTime: 10 * 60_000 })
  const rate = Number(data?.find(({ quote_currency }) => quote_currency === 'CDF')?.rate)
  return rate > 0 ? rate : null
}
