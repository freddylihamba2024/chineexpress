import { currencyStore } from '@/store/currency'
import { formatCdf, formatUsd } from '@/utils/money'
import { useCdfRate } from '@/hooks/useCdfRate'

/** Devise choisie par le visiteur. Sans taux enregistré, toujours en USD. */
function useFormat() {
  const currency = currencyStore.use()
  const rate = useCdfRate()
  return (cents: number) => (currency === 'CDF' && rate !== null ? formatCdf(cents, rate) : formatUsd(cents))
}

export function Price({ cents, className }: { cents: number; className?: string }) {
  const format = useFormat()

  return (
    <span className={className}>
      <span className="whitespace-nowrap tabular-nums">{format(cents)}</span>
    </span>
  )
}

/** Du prix de gros au prix de départ : « 11,80 – 14,50 $ ». */
export function PriceRange({ low, high }: { low: number; high: number }) {
  const format = useFormat()
  const amount = format(low)

  return (
    <>
      <span className="sr-only">De {amount} en gros à {format(high)}</span>
      <span aria-hidden="true" className="tabular-nums">
        {/* La devise n'est écrite qu'une fois ; une espace insécable la sépare du montant. */}
        <span className="whitespace-nowrap">{amount.slice(0, amount.lastIndexOf('\u00a0'))} –</span>{' '}
        <span className="whitespace-nowrap">{format(high)}</span>
      </span>
    </>
  )
}
