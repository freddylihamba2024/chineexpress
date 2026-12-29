import { useQuery } from '@tanstack/react-query'
import { Link, useParams } from 'react-router'
import { PdfButton } from '@/components/shared/PdfButton'
import { ProductImage } from '@/components/shared/ProductImage'
import { Badge } from '@/components/ui/Badge'
import { buttonClass } from '@/components/ui/buttonClass'
import { Action } from '@/components/workspace/Action'
import { AddressText, Columns, Facts, PageHead, Panel, StatusBadge, Timeline } from '@/components/workspace/parts'
import { RecordForm } from '@/components/workspace/RecordForm'
import { RecordView } from '@/components/workspace/RecordView'
import { orderStatus } from '@/constants/orderStatus'
import { orderPaymentStatuses, statusOptions, type Option } from '@/constants/statuses'
import { useCan } from '@/features/auth/hooks/useCan'
import { get, post, put } from '@/services/request'
import type { Address } from '@/types/address'
import { formatDateTime } from '@/utils/date'
import { formatMoney, toCents } from '@/utils/money'
import { ProfitPanel } from '../components/ProfitPanel'
import type { StaffOrder } from '../types/staff'

const back = { to: '/admin/commandes', label: 'Commandes' }
const usd = (amount: string) => formatMoney(amount, 'USD')
/** Achat permis par l'acompte : le solde reste à payer avant l'expédition. */
const owesBalance = (order: StaffOrder) => order.purchase_allowed && order.payment_status === 'partially_paid'
/** Arrondi vers le bas : jamais plus que ce qui est reçu. */
const paidPercent = (order: StaffOrder) => Math.floor((100 * toCents(order.amount_paid)) / toCents(order.total_amount))
const link = 'flex min-h-11 items-center text-primary-navy hover:underline'

/** Dossiers liés : la liste, et la création quand la commande est en cours. */
function Related({ order, active }: { order: StaffOrder; active: boolean }) {
  const can = useCan()
  const rows = [
    {
      view: { show: can('payments.view'), to: `/admin/paiements?commande=${order.id}`, label: 'Paiements' },
      create: { show: active && can('payments.create'), to: `/admin/paiements/nouveau?commande=${order.id}`, label: 'Saisir un paiement reçu' },
    },
    {
      view: { show: can('purchases.view'), to: `/admin/achats?commande=${order.id}`, label: 'Achats' },
      create: { show: active && can('purchases.create') && can('suppliers.view'), to: `/admin/achats/nouveau?commande=${order.id}`, label: 'Préparer un achat' },
    },
    {
      view: { show: can('shipments.view'), to: `/admin/expeditions?commande=${order.id}`, label: 'Expéditions' },
      create: { show: active && can('shipments.create') && order.confirmed_at !== null && !owesBalance(order), to: `/admin/expeditions/nouveau?commande=${order.id}`, label: 'Créer une expédition' },
    },
  ].filter(({ view, create }) => view.show || create.show)

  return rows.length === 0 ? null : (
    <Panel title="Dossiers liés">
      <ul className="divide-y divide-border-subtle">
        {rows.map(({ view, create }) => (
          <li key={view.to} className="flex flex-wrap items-center justify-between gap-x-gutter-md">
            {view.show && <Link to={view.to} className={`${link} font-semibold`}>{view.label}</Link>}
            {create.show && <Link to={create.to} className={`${link} underline`}>{create.label}</Link>}
          </li>
        ))}
      </ul>
    </Panel>
  )
}

function Notes({ order }: { order: StaffOrder }) {
  const can = useCan()
  const { data: customer } = useQuery({
    queryKey: [`/admin/customers/${order.customer_id}`],
    queryFn: () => get<{ addresses: Address[] }>(`/admin/customers/${order.customer_id}`),
    enabled: can('customers.view'),
  })
  const addresses = (customer?.addresses ?? []).map(({ id, recipient_name, address_line1, city }): Option => [String(id), [recipient_name, address_line1, city].filter(Boolean).join(', ')])

  return (
    <RecordForm
      label="Enregistrer"
      fields={[
        { name: 'internal_note', label: 'Note interne, invisible pour le client', type: 'textarea' },
        ...(addresses.length > 0 ? [{ name: 'delivery_address_id', label: 'Changer l’adresse de livraison', type: 'select' as const, wide: true, options: addresses }] : []),
      ]}
      initial={{ internal_note: order.internal_note ?? '' }}
      submit={(body) => put(`/admin/orders/${order.id}`, body)}
    />
  )
}

function Actions({ order }: { order: StaffOrder }) {
  const can = useCan()
  const url = `/admin/orders/${order.id}`
  const steps = ['confirmed', 'procurement', 'in_production', 'ready_to_ship', 'shipping', 'arrived', 'delivery', ...(can('orders.validate') ? ['completed'] : [])]
  // Aucune étape sans paiement vérifié, ni d'expédition sans le solde ; une pause est toujours possible.
  const allowed = owesBalance(order) ? steps.slice(0, steps.indexOf('shipping')) : steps
  const reachable = [...(order.confirmed_at === null ? [] : allowed.filter((step) => step !== order.status)), 'on_hold']
  const startPurchase = order.status === 'confirmed' && order.purchase_allowed && can('purchases.create') && can('suppliers.view')

  return (
    <Panel title="Actions" help="Les étapes avancent d’elles-mêmes avec les paiements, les achats et les expéditions.">
      <div className="flex flex-col gap-gutter-sm">
        {startPurchase && <Link to={`/admin/achats/nouveau?commande=${order.id}`} className={buttonClass('primary', 'min-h-11')}>Préparer l’achat en Chine</Link>}
        {owesBalance(order) && order.status !== 'on_hold' && can('payments.create') && <Link to={`/admin/paiements/nouveau?commande=${order.id}`} className={buttonClass('outline', 'min-h-11')}>Enregistrer le solde reçu</Link>}
        {can('orders.update') && (
          <>
            <Action
              open={order.shipping_amount === null ? 'Fixer le prix du transport' : 'Changer le prix du transport'}
              openVariant={order.shipping_amount === null && !startPurchase ? 'primary' : 'outline'}
              question="Le client est prévenu et paie le transport à part."
              label="Enregistrer"
              fields={[{ name: 'shipping_amount', label: 'Transport international (USD)', type: 'amount', required: true, wide: true }]}
              initial={{ shipping_amount: order.shipping_amount ?? '' }}
              submit={(body) => put(`${url}/shipping`, body)}
            />
            {order.status === 'on_hold' ? (
              <Action open="Reprendre la commande" label="Reprendre" fields={[{ name: 'note', label: 'Note', type: 'textarea' }]} submit={(body) => post(`${url}/resume`, body)} />
            ) : (
              <Action
                open="Corriger l’étape ou mettre en pause"
                label="Enregistrer"
                fields={[{ name: 'status', label: 'Étape', type: 'select', required: true, wide: true, options: statusOptions(orderStatus, reachable) }, { name: 'note', label: 'Note', type: 'textarea' }]}
                submit={(body) => put(`${url}/status`, body)}
              />
            )}
          </>
        )}
        {can('orders.validate') && (
          <Action
            open="Annuler la commande"
            openVariant="danger"
            question="Cette annulation est définitive. Un paiement déjà reçu se rembourse à part."
            label="Oui, annuler"
            variant="danger"
            fields={[{ name: 'reason', label: 'Motif', type: 'textarea', required: true }]}
            submit={(body) => post(`${url}/cancel`, body)}
          />
        )}
      </div>
    </Panel>
  )
}

export function OrderPage() {
  const { id } = useParams()
  const can = useCan()

  return (
    <RecordView<StaffOrder> url={`/admin/orders/${id}`} title={({ order_number }) => order_number} back={back}>
      {(order) => {
        const active = order.status !== 'completed' && order.status !== 'cancelled'
        return (
          <>
            <PageHead
              title={`Commande ${order.order_number}`}
              back={back}
              badge={<><StatusBadge of={orderStatus} value={order.status} />{owesBalance(order) ? <Badge tone="warning">Acompte payé ({paidPercent(order)} %)</Badge> : <StatusBadge of={orderPaymentStatuses} value={order.payment_status} />}{order.status === 'confirmed' && order.purchase_allowed && <Badge tone="success">Achat autorisé</Badge>}</>}
              meta={
                <>
                  {can('customers.view') ? <Link to={`/admin/clients/${order.customer_id}`} className="underline">{order.customer_name}</Link> : order.customer_name} · {order.customer_phone} · {formatDateTime(order.created_at)}
                </>
              }
            >
              {order.quote_id && can('quotes.view') && <Link to={`/admin/devis/${order.quote_id}`} className={buttonClass('outline', 'min-h-11')}>Devis {order.quote_number}</Link>}
              {order.status !== 'cancelled' && <PdfButton url={`/admin/orders/${order.id}/pdf`} name={`facture-${order.order_number}`}>Facture en PDF</PdfButton>}
            </PageHead>
            <Columns
              summary={
                <>
                  <Panel title="Marchandise et frais">
                    <Facts
                      rows={[
                        ['Marchandise', usd(order.merchandise_subtotal)],
                        ['Frais de service', usd(order.service_fee)],
                        ['Autres frais', usd(order.other_fees)],
                        ['Total', usd(order.total_amount), 'total'],
                        [order.deposit ? `Acompte minimum (${order.deposit.percent} %)` : 'Acompte', order.deposit ? usd(order.deposit.amount) : owesBalance(order) && <Badge tone="success">Atteint</Badge>],
                        ['Payé', usd(order.amount_paid)],
                        ['Reste à payer', usd(order.amount_due), toCents(order.amount_due) > 0 && 'due'],
                      ]}
                    />
                    {owesBalance(order) && <p className="mt-gutter-md rounded-md bg-gold-container p-gutter-md text-on-gold-container">Le solde est à recevoir avant l’expédition.</p>}
                  </Panel>
                  <Panel title="Transport international">
                    {order.shipping_amount === null ? <p className="rounded-md bg-soft-gray p-gutter-md text-primary-navy">Prix à fixer après la pesée.</p> : <Facts rows={[['Prix', usd(order.shipping_amount)], ['Payé', usd(order.shipping_paid)], ['Reste à payer', usd(order.shipping_due), toCents(order.shipping_due) > 0 && 'due']]} />}
                  </Panel>
                </>
              }
              aside={
                <>
                  <Panel title="Livraison"><AddressText address={order.delivery_address} /></Panel>
                  {active && (can('orders.update') || can('orders.validate')) && <Actions order={order} />}
                  {can('profits.view') && <ProfitPanel orderId={order.id} />}
                  <Related order={order} active={active && order.status !== 'on_hold'} />
                </>
              }
            >
              <Panel title="Articles">
                <ul className="divide-y divide-border-subtle">
                  {order.items.map((item) => (
                    <li key={item.id} className="flex gap-gutter-md py-gutter-md">
                      <div className="w-16 shrink-0"><ProductImage url={item.image_url} alt="" className="rounded" /></div>
                      <span className="min-w-0 flex-1 break-words">{item.product_name}<span className="block text-light-on-surface-variant tabular-nums">{item.quantity} × {usd(item.unit_price)}</span></span>
                      <span className="shrink-0 font-title text-title-md text-primary-navy tabular-nums">{usd(item.line_total)}</span>
                    </li>
                  ))}
                </ul>
                {order.customer_note && <p className="rounded-md bg-soft-gray p-gutter-md break-words whitespace-pre-line">Note du client : {order.customer_note}</p>}
              </Panel>
              {can('orders.update') ? <Panel title="Note et adresse"><Notes order={order} /></Panel> : order.internal_note && <Panel title="Note interne"><p className="rounded-md bg-gold-container p-gutter-md break-words whitespace-pre-line text-on-gold-container">{order.internal_note}</p></Panel>}
              <Panel title="Historique">
                <Timeline entries={order.history.map(({ status, changed_at, changed_by, note }) => ({ title: orderStatus[status].label, date: changed_at, by: changed_by, text: note }))} />
              </Panel>
            </Columns>
          </>
        )
      }}
    </RecordView>
  )
}
