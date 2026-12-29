import { useQuery } from '@tanstack/react-query'
import { Link, useParams } from 'react-router'
import { FileLinks } from '@/components/shared/FileLinks'
import { PageState } from '@/components/shared/PageState'
import { Action } from '@/components/workspace/Action'
import { Columns, PageHead, Panel, StatusBadge } from '@/components/workspace/parts'
import { RecordForm } from '@/components/workspace/RecordForm'
import { RecordView } from '@/components/workspace/RecordView'
import { disbursementStatuses, purchaseStatuses, purchaseSteps } from '@/constants/statuses'
import { useCan } from '@/features/auth/hooks/useCan'
import { post, postForm, put } from '@/services/request'
import { orderQuery, staffQuery } from '@/services/staff'
import { formatDate, formatDateTime } from '@/utils/date'
import { formatMoney } from '@/utils/money'
import { PurchaseHistory, PurchaseItems } from '../components/PurchaseDetails'
import { PurchaseForm } from '../components/PurchaseForm'
import { StepForm } from '../components/StepForm'
import type { Disbursement, Purchase } from '../types'

const back = { to: '/admin/achats', label: 'Achats' }

interface Move {
  to: string
  open: string
  question: string
  /** Réservé à qui approuve les achats. */
  approval?: boolean
}

const toSupplier: Move[] = [{ to: 'in_progress', open: 'Fabrication en cours', question: 'Le fournisseur prépare la marchandise ?' }]
const received: Move = { to: 'received', open: 'Marchandise reçue', question: 'Toute la marchandise est arrivée à l’entrepôt en Chine ?' }
const moves: Record<string, Move[]> = {
  draft: [{ to: 'pending_approval', open: 'Demander l’approbation', question: 'Le brouillon ne sera plus modifiable pendant ce temps.' }],
  pending_approval: [
    { to: 'approved', open: 'Approuver', question: 'L’achat est engagé. Le client doit avoir payé la totalité, ou l’acompte accepté.', approval: true },
    { to: 'draft', open: 'Renvoyer en brouillon', question: 'Renvoyer cet achat pour correction ?' },
  ],
  approved: [{ to: 'sent', open: 'Envoyé au fournisseur', question: 'La commande est passée chez le fournisseur ?' }, ...toSupplier],
  sent: [...toSupplier, received],
  partially_paid: [...toSupplier, received],
  paid: [...toSupplier, received],
  in_progress: [received],
}

function Status({ purchase }: { purchase: Purchase }) {
  const can = useCan()
  const engaged = !['draft', 'pending_approval'].includes(purchase.status)
  const note = { name: 'note', label: 'Note', type: 'textarea' as const }
  const change = (status: string) => (body: object) => put(`/admin/purchases/${purchase.id}/status`, { ...body, status })

  return (
    <Panel title="Actions">
      <div className="flex flex-col gap-gutter-sm">
        {(moves[purchase.status] ?? []).filter(({ approval }) => !approval || can('purchases.validate')).map(({ to, open, question }, index) => (
          <Action key={to} open={open} openVariant={index === 0 ? 'primary' : 'outline'} question={question} label="Confirmer" fields={[note]} submit={change(to)} />
        ))}
        {(!engaged || can('purchases.validate')) && <Action open="Annuler l’achat" openVariant="danger" question="Cette annulation est définitive." label="Oui, annuler" variant="danger" fields={[note]} submit={change('cancelled')} />}
      </div>
    </Panel>
  )
}

function DisbursementActions({ item }: { item: Disbursement }) {
  const set = (status: string) => (body: object) => put(`/admin/disbursements/${item.id}/status`, { ...body, status })
  const waiting = item.status === 'pending' || item.status === 'processing'

  return (
    <div className="flex flex-wrap gap-gutter-sm">
      {item.status === 'pending' && <Action open="En cours" question="Le versement est lancé ?" label="Confirmer" submit={set('processing')} />}
      {waiting && (
        <>
          <Action open="Versé" label="Confirmer" question="L’argent est arrivé chez le fournisseur ?" fields={[{ name: 'transaction_reference', label: 'Référence du versement', required: true, wide: true }]} initial={{ transaction_reference: item.transaction_reference ?? '' }} submit={set('successful')} />
          <Action open="Échec" openVariant="danger" question="Le versement a échoué ?" label="Confirmer" variant="danger" submit={set('failed')} />
        </>
      )}
      {item.status === 'successful' && <Action open="Annuler ce versement" openVariant="danger" question="L’argent est revenu ?" label="Oui, annuler" variant="danger" submit={set('reversed')} />}
      <Action open="Joindre un reçu" label="Envoyer" fields={[{ name: 'file', label: 'Choisir un fichier', type: 'file', required: true }]} submit={(_, file) => postForm(`/admin/disbursements/${item.id}/files`, {}, file)} />
    </div>
  )
}

function Disbursements({ purchase, engaged }: { purchase: Purchase; engaged: boolean }) {
  const can = useCan()
  const canPay = can('purchases.validate')
  if (!engaged && purchase.disbursements.length === 0) return null

  return (
    <Panel
      title="Versements au fournisseur"
      action={canPay && engaged && purchase.status !== 'received' && (
        <Action
          open="Ajouter un versement"
          label="Enregistrer"
          fields={[
            { name: 'amount', label: `Montant (${purchase.currency_code})`, type: 'amount', required: true },
            { name: 'payment_method', label: 'Moyen (Alipay, virement…)' },
            { name: 'recipient_reference', label: 'Compte du bénéficiaire' },
            { name: 'transaction_reference', label: 'Référence du versement' },
          ]}
          submit={(body) => post(`/admin/purchases/${purchase.id}/disbursements`, body)}
        />
      )}
    >
      <dl className="grid grid-cols-2 gap-gutter-md rounded border border-border-subtle bg-soft-gray p-gutter-md">
        {[['Total de l’achat', purchase.total_amount], ['Déjà versé', purchase.disbursed_amount]].map(([label, amount]) => (
          <div key={label}>
            <dt className="text-body-sm text-light-on-surface-variant">{label}</dt>
            <dd className="font-title text-title-md text-primary-navy tabular-nums">{formatMoney(amount!, purchase.currency_code)}</dd>
          </div>
        ))}
      </dl>
      <ul className="mt-gutter-md divide-y divide-border-subtle">
        {purchase.disbursements.map((item) => (
          <li key={item.id} className="flex flex-col gap-gutter-sm py-gutter-md">
            <div className="flex flex-wrap items-center justify-between gap-gutter-sm">
              <span className="font-title text-title-md tabular-nums">{formatMoney(item.amount, item.currency_code)}</span>
              <StatusBadge of={disbursementStatuses} value={item.status} />
            </div>
            <p className="text-light-on-surface-variant">{[item.payment_method, item.recipient_reference, item.transaction_reference && `Réf. ${item.transaction_reference}`, formatDateTime(item.created_at), item.recorded_by].filter(Boolean).join(' · ')}</p>
            <FileLinks files={item.files} />
            {canPay && <DisbursementActions item={item} />}
          </li>
        ))}
      </ul>
    </Panel>
  )
}

function Draft({ purchase }: { purchase: Purchase }) {
  const { data: order, error, refetch } = useQuery(orderQuery(purchase.order_id))
  if (!order) return <PageState error={error} onRetry={refetch} back={back} />

  return <Panel title="Brouillon : articles et coûts"><PurchaseForm order={order} purchase={purchase} label="Enregistrer" submit={(body) => put<Purchase>(`/admin/purchases/${purchase.id}`, body)} /></Panel>
}

function Partner({ purchase }: { purchase: Purchase }) {
  const { data: partners } = useQuery(staffQuery('purchases.update_assigned'))
  if (!partners) return <p role="status">Chargement…</p>

  return (
    <RecordForm
      label="Confier"
      fields={[{ name: 'partner_id', label: 'Partenaire en Chine', type: 'select', wide: true, options: partners }]}
      initial={{ partner_id: String(purchase.partner_id ?? '') }}
      submit={(body) => put(`/admin/purchases/${purchase.id}/assignment`, body)}
    />
  )
}

export function PurchasePage() {
  const { id } = useParams()
  const can = useCan()

  return (
    <RecordView<Purchase> url={`/admin/purchases/${id}`} title={({ purchase_order_number }) => purchase_order_number} back={back}>
      {(purchase) => {
        const { status } = purchase
        const canEdit = can('purchases.update')
        const active = status !== 'received' && status !== 'cancelled'
        const engaged = !['draft', 'pending_approval', 'cancelled'].includes(status)
        return (
          <>
            <PageHead
              title={purchase.purchase_order_number}
              back={back}
              badge={<><StatusBadge of={purchaseStatuses} value={status} />{engaged && <StatusBadge of={purchaseSteps} value={purchase.step} />}</>}
              meta={
                <>
                  {can('suppliers.view') ? <Link to={`/admin/fournisseurs/${purchase.supplier_id}`} className="underline">{purchase.supplier_name}</Link> : purchase.supplier_name}
                  {' · '}{can('orders.view') ? <Link to={`/admin/commandes/${purchase.order_id}`} className="underline">Commande {purchase.order_number}</Link> : purchase.order_number}
                  {purchase.received_at && ` · Reçu le ${formatDate(purchase.received_at)}`}
                </>
              }
            />
            <Columns
              aside={
                <>
                  {active && canEdit && <Status purchase={purchase} />}
                  {engaged && canEdit && <Panel title="Avancement en Chine"><StepForm purchase={purchase} api="/admin" /></Panel>}
                  {active && status !== 'draft' && canEdit && <Panel title="Suivi"><Partner purchase={purchase} /></Panel>}
                </>
              }
            >
              {status === 'draft' && canEdit && can('orders.view') && can('suppliers.view') ? <Draft purchase={purchase} /> : <PurchaseItems purchase={purchase} />}
              <Disbursements purchase={purchase} engaged={engaged} />
              <Panel
                title="Fichiers"
                action={canEdit && (
                  <Action
                    open="Joindre un fichier"
                    label="Envoyer"
                    fields={[{ name: 'file', label: 'Choisir un fichier', type: 'file', required: true, wide: true }, { name: 'visible_to_partner', label: 'Visible par le partenaire en Chine', type: 'checkbox', wide: true }]}
                    submit={(body, file) => postForm(`/admin/purchases/${purchase.id}/files`, { visible_to_partner: String(body.visible_to_partner) }, file)}
                  />
                )}
              >
                {purchase.files.length === 0 ? <p className="text-light-on-surface-variant">Aucun fichier pour le moment.</p> : <FileLinks files={purchase.files} />}
              </Panel>
              <PurchaseHistory history={purchase.history} />
            </Columns>
          </>
        )
      }}
    </RecordView>
  )
}
