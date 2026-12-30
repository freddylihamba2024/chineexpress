import { Action } from '@/components/workspace/Action'
import { RowCard, StatusBadge } from '@/components/workspace/parts'
import type { ButtonVariant } from '@/components/ui/buttonClass'
import { refundStatuses } from '@/constants/statuses'
import { useCan } from '@/features/auth/hooks/useCan'
import { useSession } from '@/features/auth/hooks/useSession'
import { put } from '@/services/request'
import { formatDate } from '@/utils/date'
import { formatMoney } from '@/utils/money'
import type { Refund } from '../types/staff'

const actions: Record<string, { open: string; status: string; variant?: ButtonVariant; main?: boolean }[]> = {
  requested: [{ open: 'Approuver', status: 'approved', main: true }, { open: 'Refuser', status: 'rejected', variant: 'danger' }],
  approved: [{ open: 'Versement en cours', status: 'processing' }, { open: 'Argent versé', status: 'completed' }, { open: 'Échec', status: 'failed', variant: 'danger' }],
  processing: [{ open: 'Argent versé', status: 'completed' }, { open: 'Échec', status: 'failed', variant: 'danger' }],
}

export function RefundCard({ refund, linked = false }: { refund: Refund; linked?: boolean }) {
  const can = useCan()
  const { data: user } = useSession()
  const mine = refund.status === 'requested' && refund.requested_by_id === user?.id

  return (
    <RowCard
      title={`${formatMoney(refund.amount, refund.currency_code)} · ${refund.order_number}`}
      {...(linked && { to: `/admin/paiements/${refund.payment_id}` })}
      muted={refund.status === 'completed'}
      lines={[linked && refund.payment_number, `Motif : ${refund.reason}`, `Demandeur : ${refund.requested_by}`, formatDate(refund.created_at), refund.external_reference && `Référence du versement : ${refund.external_reference}`]}
      badges={<StatusBadge of={refundStatuses} value={refund.status} />}
    >
      {can('payments.validate') && mine && <p>Une autre personne doit approuver votre demande.</p>}
      {can('payments.validate') && (actions[refund.status] ?? []).filter(({ status }) => !(mine && status === 'approved')).map(({ open, status, variant = 'secondary', main }) => (
        <Action
          key={status}
          open={open}
          {...(main && { openVariant: 'primary' as const })}
          {...(variant === 'danger' && { openVariant: 'danger' as const })}
          question={status === 'completed' ? 'Confirmez seulement si l’argent est parti : le client est prévenu.' : 'Confirmer ce changement ?'}
          label="Confirmer"
          variant={variant}
          fields={status === 'completed' ? [{ name: 'external_reference', label: 'Référence du versement', required: true, wide: true }] : []}
          submit={(body) => put(`/admin/refunds/${refund.id}/status`, { ...body, status })}
        />
      ))}
    </RowCard>
  )
}
