import { useQueryClient } from '@tanstack/react-query'
import { useParams } from 'react-router'
import { FilesCard } from '@/components/shared/FilesCard'
import { PageHead, Panel, StatusBadge } from '@/components/workspace/parts'
import { RecordView } from '@/components/workspace/RecordView'
import { purchaseSteps } from '@/constants/statuses'
import { postForm } from '@/services/request'
import { formatMoney } from '@/utils/money'
import { PurchaseHistory, PurchaseItems, PurchaseProgress } from '../components/PurchaseDetails'
import { StepForm } from '../components/StepForm'
import type { PartnerPurchase } from '../types'

const back = { to: '/partenaire/achats', label: 'Achats' }

export function PartnerPurchasePage() {
  const { id } = useParams()
  const client = useQueryClient()
  const url = `/partner/purchases/${id}`

  return (
    <RecordView<PartnerPurchase> url={url} title={({ purchase_order_number }) => purchase_order_number} back={back}>
      {(purchase) => (
        <>
          <PageHead title={purchase.purchase_order_number} back={back} badge={<StatusBadge of={purchaseSteps} value={purchase.step} />} meta={[purchase.supplier_name, purchase.inquiry_number && `Demande ${purchase.inquiry_number}`].filter(Boolean).join(' · ')}>
            <p className="font-headline text-headline-md text-primary-navy tabular-nums">{formatMoney(purchase.total_amount, purchase.currency_code)}</p>
          </PageHead>
          <div className="flex flex-col gap-gutter-lg">
            <PurchaseProgress step={purchase.step} history={purchase.history} />
            {/* Mobile : la mise à jour vient juste après les articles. */}
            <div className="grid items-start gap-gutter-lg xl:grid-cols-[1fr_360px] xl:grid-rows-[auto_1fr]">
              <PurchaseItems purchase={purchase} />
              <Panel title="Mettre à jour l’achat" className="xl:row-span-2"><StepForm purchase={purchase} api="/partner" /></Panel>
              <div className="flex min-w-0 flex-col gap-gutter-lg">
                <FilesCard
                  title="Photos et documents"
                  files={purchase.files}
                  onAttach={async (file) => {
                    await postForm(`${url}/files`, {}, file)
                    await client.invalidateQueries({ queryKey: [url] })
                  }}
                />
                <PurchaseHistory history={purchase.history} />
              </div>
            </div>
          </div>
        </>
      )}
    </RecordView>
  )
}
