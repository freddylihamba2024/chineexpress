import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { useSearchParams } from 'react-router'
import { TextField } from '@/components/forms/TextField'
import { LoadError } from '@/components/shared/Notice'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { Columns, Facts, PageHead, Panel } from '@/components/workspace/parts'
import { useCan } from '@/features/auth/hooks/useCan'
import { usePageMeta } from '@/hooks/usePageMeta'
import { get } from '@/services/request'
import { cn } from '@/utils/cn'
import { formatMoney, toCents } from '@/utils/money'
import { ProfitSection } from '../components/ProfitSection'
import { SalesChart } from '../components/SalesChart'
import { salesBars } from '../salesSeries'
import type { SalesReport } from '../types'

const currencies: Record<string, string> = { CNY: 'Yuans (CNY)', USD: 'Dollars (USD)' }
const usd = (amount: string) => formatMoney(amount, 'USD')

export function SalesReportPage() {
  usePageMeta({ title: 'Rapport des ventes', noindex: true })
  const can = useCan()
  const [params, setParams] = useSearchParams()
  const query = { from: params.get('du') || undefined, to: params.get('au') || undefined }
  const { data, error, refetch } = useQuery({ queryKey: ['/admin/reports/sales', query], queryFn: () => get<SalesReport>('/admin/reports/sales', query), placeholderData: keepPreviousData })
  const hasRefunds = data !== undefined && toCents(data.refunded) > 0
  const bars = data ? salesBars(data) : []

  return (
    <>
      <PageHead title="Rapport des ventes" meta="En USD. Sans dates : les 30 derniers jours.">
        <form
          key={`${query.from}-${query.to}`}
          className="flex flex-wrap items-end gap-gutter-md"
          onSubmit={(event) => {
            event.preventDefault()
            const form = new FormData(event.currentTarget)
            setParams(Object.fromEntries(['du', 'au'].flatMap((name) => (form.get(name) ? [[name, String(form.get(name))]] : []))))
          }}
        >
          <TextField label="Du" name="du" type="date" defaultValue={query.from ?? data?.from} />
          <TextField label="Au" name="au" type="date" defaultValue={query.to ?? data?.to} />
          <Button type="submit" className="min-h-11">Afficher</Button>
        </form>
      </PageHead>
      {error ? <LoadError error={error} onRetry={refetch} /> : !data ? <p role="status">Chargement…</p> : (
        <>
          <dl className="mb-gutter-lg grid grid-cols-2 gap-gutter-md xl:grid-cols-4">
            {[['Encaissé, net', usd(data.net_received)], ['Commandes confirmées', data.confirmed_orders], ['Ventes confirmées', usd(data.total)], ['Remboursé', usd(data.refunded)]].map(([label, value]) => (
              <Card key={label}>
                <dt className="text-light-on-surface-variant">{label}</dt>
                <dd className={cn('mt-gutter-xs font-headline text-headline-md tabular-nums', label === 'Remboursé' && hasRefunds ? 'text-error' : 'text-primary-navy')}>{value}</dd>
              </Card>
            ))}
          </dl>
          <Columns
            aside={
              <>
                <Panel title="Ventes confirmées"><Facts rows={[['Marchandise', usd(data.merchandise)], ['Frais de service', usd(data.service_fees)], ['Autres frais', usd(data.other_fees)], ['Total', usd(data.total), 'total']]} /></Panel>
                <Panel title="Encaissé"><Facts rows={[['Marchandise et frais', usd(data.received_merchandise)], ['Transport', usd(data.received_shipping)], ['Remboursé', hasRefunds ? `− ${usd(data.refunded)}` : usd(data.refunded), hasRefunds && 'negative'], ['Net', usd(data.net_received), 'total']]} /></Panel>
                {data.supplier_disbursements && <Panel title="Versé aux fournisseurs">{data.supplier_disbursements.length === 0 ? <p>Rien sur cette période.</p> : <Facts rows={data.supplier_disbursements.map(({ currency_code, amount }) => [currencies[currency_code] ?? currency_code, formatMoney(amount, currency_code)])} />}</Panel>}
              </>
            }
          >
            <Panel title={bars[0]?.period.length === 7 ? 'Encaissé par mois' : 'Encaissé par jour'}>
              {data.series.length === 0 ? <p>Aucun paiement confirmé sur cette période.</p> : <SalesChart bars={bars} />}
            </Panel>
            {can('profits.view') && <ProfitSection query={query} />}
            <Panel title="Produits les plus vendus">
              {data.top_products.length === 0 ? <p>Aucune vente sur cette période.</p> : (
                <table className="w-full">
                  <thead>
                    <tr className="bg-soft-gray text-light-on-surface-variant">
                      <th scope="col" className="p-gutter-sm text-left font-label text-label-md">Produit</th>
                      <th scope="col" className="p-gutter-sm text-right font-label text-label-md">Pièces</th>
                      <th scope="col" className="p-gutter-sm text-right font-label text-label-md">Montant</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-border-subtle">
                    {data.top_products.map(({ product_name, quantity, amount }) => (
                      <tr key={product_name}>
                        <td className="px-gutter-sm py-gutter-md [overflow-wrap:anywhere]">{product_name}</td>
                        <td className="px-gutter-sm text-right tabular-nums">{quantity}</td>
                        <td className="px-gutter-sm text-right font-semibold whitespace-nowrap tabular-nums">{usd(amount)}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              )}
            </Panel>
          </Columns>
        </>
      )}
    </>
  )
}
