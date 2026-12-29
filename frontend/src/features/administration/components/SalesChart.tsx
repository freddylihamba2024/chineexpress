import { useState } from 'react'
import { formatUsd } from '@/utils/money'
import { niceMax, type Bar } from '../salesSeries'

const HEIGHT = 220
const short = new Intl.DateTimeFormat('fr-FR', { day: 'numeric', month: 'short', timeZone: 'UTC' })
const month = new Intl.DateTimeFormat('fr-FR', { month: 'short', year: 'numeric', timeZone: 'UTC' })
const axis = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 })

const labelOf = (period: string) => (period.length === 7 ? month.format(new Date(`${period}-01T00:00:00Z`)) : short.format(new Date(`${period}T00:00:00Z`)))

/** Argent encaissé par jour ou par mois : une seule série, donc pas de légende. */
export function SalesChart({ bars }: { bars: Bar[] }) {
  const [active, setActive] = useState<number | null>(null)
  const max = niceMax(Math.max(...bars.map(({ cents }) => cents)))
  const shown = active === null ? undefined : bars[active]
  const ticks = [...new Set([0, Math.floor((bars.length - 1) / 2), bars.length - 1])]

  return (
    <div>
      {/* Hauteur réservée : le graphique ne bouge pas au survol. */}
      <p className="mb-gutter-sm flex min-h-8 items-center justify-end text-body-sm">
        {shown ? (
          <span className="rounded bg-primary-navy px-gutter-md py-gutter-xs text-on-primary-navy tabular-nums">
            {labelOf(shown.period)} : <strong>{formatUsd(shown.cents)}</strong> ({shown.payments} paiement{shown.payments > 1 && 's'})
          </span>
        ) : (
          <span className="text-light-on-surface-variant" aria-hidden="true">Survolez ou touchez une barre</span>
        )}
      </p>
      <div className="flex gap-gutter-sm">
        <div className="flex w-14 shrink-0 flex-col justify-between text-right text-body-sm text-light-on-surface-variant tabular-nums" style={{ height: HEIGHT }} aria-hidden="true">
          <span>{axis.format(max / 100)}&nbsp;$</span>
          <span>{axis.format(max / 200)}&nbsp;$</span>
          <span>0&nbsp;$</span>
        </div>
        <div className="relative min-w-0 flex-1 border-y border-border-subtle" style={{ height: HEIGHT }} onMouseLeave={() => setActive(null)}>
          <div className="absolute inset-x-0 top-1/2 border-t border-border-subtle" aria-hidden="true" />
          <div className="absolute inset-0 flex items-stretch" aria-hidden="true">
            {bars.map(({ period, cents }, index) => (
              // La zone survolée occupe toute la hauteur, plus large que la barre.
              <div key={period} className="flex min-w-0 flex-1 items-end justify-center px-px" onMouseEnter={() => setActive(index)} onTouchStart={() => setActive(index)}>
                <div className={`w-full max-w-6 rounded-t ${active === index ? 'bg-express-orange' : 'bg-primary-navy'}`} style={{ height: cents > 0 ? Math.max(2, (cents / max) * (HEIGHT - 2)) : 0 }} />
              </div>
            ))}
          </div>
        </div>
      </div>
      <div className="mt-gutter-xs ml-[calc(3.5rem+var(--spacing-gutter-sm))] flex justify-between text-body-sm text-light-on-surface-variant" aria-hidden="true">
        {ticks.map((index) => <span key={index}>{labelOf(bars[index]!.period)}</span>)}
      </div>
      <details className="mt-gutter-md">
        <summary className="flex min-h-11 cursor-pointer items-center text-express-orange-text">Voir les chiffres</summary>
        <table className="w-full tabular-nums">
          <caption className="sr-only">Paiements confirmés par période</caption>
          <thead><tr className="text-left"><th scope="col" className="py-gutter-xs">Période</th><th scope="col" className="text-right">Paiements</th><th scope="col" className="text-right">Encaissé</th></tr></thead>
          <tbody>
            {bars.filter(({ payments }) => payments > 0).map(({ period, cents, payments }) => (
              <tr key={period} className="border-t border-border-subtle"><td className="py-gutter-xs">{labelOf(period)}</td><td className="text-right">{payments}</td><td className="text-right">{formatUsd(cents)}</td></tr>
            ))}
          </tbody>
        </table>
      </details>
    </div>
  )
}
