import { useQuery } from '@tanstack/react-query'
import { useNavigate, useSearchParams } from 'react-router'
import { PageState } from '@/components/shared/PageState'
import { PageHead } from '@/components/workspace/parts'
import { usePageMeta } from '@/hooks/usePageMeta'
import { post } from '@/services/request'
import { orderQuery } from '@/services/staff'
import { PurchaseForm } from '../components/PurchaseForm'
import type { Purchase } from '../types'

export function NewPurchasePage() {
  usePageMeta({ title: 'Préparer un achat', noindex: true })
  const id = Number(useSearchParams()[0].get('commande')) || 0
  const navigate = useNavigate()
  const { data: order, error, refetch } = useQuery(orderQuery(id))
  const back = { to: id ? `/admin/commandes/${id}` : '/admin/commandes', label: 'Retour à la commande' }

  if (!order) return <PageState error={error} onRetry={refetch} back={back} />

  return (
    <>
      <PageHead title="Préparer un achat" back={back} meta={`${order.order_number} · ${order.customer_name}`} />
      <div className="max-w-4xl">
        <PurchaseForm title="Informations de l’achat" order={order} label="Enregistrer le brouillon" submit={(body) => post<Purchase>(`/admin/orders/${id}/purchases`, body)} onDone={(purchase) => navigate(`/admin/achats/${purchase.id}`)} />
      </div>
    </>
  )
}
