import { useQuery } from '@tanstack/react-query'
import { Link, useSearchParams } from 'react-router'
import { SelectField } from '@/components/forms/SelectField'
import { BackLink } from '@/components/shared/BackLink'
import { LoadError, Notice } from '@/components/shared/Notice'
import { buttonClass } from '@/components/ui/buttonClass'
import { Card } from '@/components/ui/Card'
import { dueCents } from '@/constants/orderStatus'
import { useCdfRate } from '@/hooks/useCdfRate'
import { usePageMeta } from '@/hooks/usePageMeta'
import { recentOrdersQuery } from '@/services/orders'
import { getReference } from '@/services/reference'
import type { OrderRow } from '@/types/order'
import { toCents } from '@/utils/money'
import { pendingCents } from '../amount'
import { getInstructions, listPayments } from '../api/payments'
import { PaymentForm } from '../components/PaymentForm'

function OrderPayment({ order }: { order: OrderRow }) {
  const [params] = useSearchParams()
  const rate = useCdfRate()
  const pending = useQuery({
    queryKey: ['me', 'payments', { order: order.id, status: 'pending' }],
    queryFn: async () => (await listPayments({ order_id: order.id, status: 'pending', per_page: 100 })).rows,
  })
  const instructions = useQuery({ queryKey: ['me', 'payment-instructions'], queryFn: getInstructions })
  const reference = useQuery({ queryKey: ['reference', 'all'], queryFn: getReference, staleTime: Infinity })
  const failed = [pending, instructions, reference].find(({ error }) => error)

  if (failed) return <LoadError error={failed.error} onRetry={failed.refetch} />
  if (!pending.data || !instructions.data || !reference.data) return <p role="status">Chargement…</p>

  const remaining = {
    merchandise: dueCents(order, 'merchandise') - pendingCents(pending.data, 'merchandise'),
    shipping: dueCents(order, 'shipping') - pendingCents(pending.data, 'shipping'),
  }

  if (remaining.merchandise <= 0 && remaining.shipping <= 0) {
    return (
      <Card className="flex flex-col items-start gap-gutter-md p-gutter-lg sm:p-gutter-xl">
        <p>Tout est déjà payé ou en cours de vérification pour cette commande.</p>
        <Link to={`/compte/paiements?commande=${order.id}`} className={buttonClass('secondary', 'min-h-11')}>Voir ses paiements</Link>
      </Card>
    )
  }

  const depositDue = order.deposit ? toCents(order.deposit.amount) - toCents(order.amount_paid) - pendingCents(pending.data, 'merchandise') : 0

  return (
    <PaymentForm
      key={order.id}
      orderId={order.id}
      remaining={remaining}
      deposit={order.deposit && depositDue > 0 ? { ...order.deposit, cents: depositDue } : null}
      initialPurpose={params.get('objet') === 'transport' ? 'shipping' : 'merchandise'}
      methods={reference.data.payment_methods}
      instructions={instructions.data}
      rate={rate}
    />
  )
}

export function NewPaymentPage() {
  usePageMeta({ title: 'Payer une commande', noindex: true })
  const [params, setParams] = useSearchParams()
  const { data: orders, error, refetch } = useQuery(recentOrdersQuery)
  const payable = orders?.filter((order) => dueCents(order, 'merchandise') + dueCents(order, 'shipping') > 0) ?? []
  const asked = params.get('commande')
  const order = asked === null ? payable[0] : payable.find(({ id }) => String(id) === asked)

  return (
    <>
      <BackLink to="/compte/paiements">Mes paiements</BackLink>
      <h1 className="mt-gutter-xs mb-gutter-xl font-headline text-headline-md text-primary-navy">Payer une commande</h1>
      {error ? (
        <LoadError error={error} onRetry={refetch} />
      ) : !orders ? (
        <p role="status">Chargement…</p>
      ) : payable.length === 0 ? (
        <Notice title="Aucune commande à payer">
          <Link to="/compte/commandes" className={buttonClass('secondary')}>Voir mes commandes</Link>
        </Notice>
      ) : (
        <div className="flex max-w-3xl flex-col gap-gutter-lg">
          <Card className="p-gutter-lg sm:p-gutter-xl">
            <SelectField label="Commande à payer" value={order?.id ?? ''} onChange={({ target }) => setParams({ commande: target.value }, { replace: true })}>
              {!order && <option value="">Choisir</option>}
              {payable.map(({ id, order_number, first_item }) => <option key={id} value={id}>{order_number}{first_item && `, ${first_item}`}</option>)}
            </SelectField>
          </Card>
          {order ? <OrderPayment key={order.id} order={order} /> : <p>Cette commande n’a rien à payer. Choisissez-en une autre.</p>}
        </div>
      )}
    </>
  )
}
