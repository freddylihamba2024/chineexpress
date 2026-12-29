import { ProductImage } from '@/components/shared/ProductImage'
import { Facts, Panel, Timeline } from '@/components/workspace/parts'
import { purchaseStatuses, purchaseSteps } from '@/constants/statuses'
import { cn } from '@/utils/cn'
import { formatDate } from '@/utils/date'
import { formatMoney } from '@/utils/money'
import type { PartnerPurchaseRow, PurchaseContent } from '../types'

export function PurchaseItems({ purchase }: { purchase: PartnerPurchaseRow & PurchaseContent }) {
  const money = (amount: string) => formatMoney(amount, purchase.currency_code)

  return (
    <Panel title="Articles et coûts">
      <ul className="mb-gutter-md divide-y divide-border-subtle">
        {purchase.items.map((item) => (
          <li key={item.id} className="flex gap-gutter-md py-gutter-md">
            <div className="w-12 shrink-0"><ProductImage url={item.image_url} alt="" className="rounded" /></div>
            <span className="min-w-0 flex-1 break-words">
              <span className="font-title text-title-md text-primary-navy">{item.description}</span>
              <span className="block text-light-on-surface-variant tabular-nums">{item.quantity} × {money(item.unit_cost)}</span>
              {item.specifications && <span className="block text-light-on-surface-variant">{Object.entries(item.specifications).map(([name, value]) => `${name} : ${value}`).join(' · ')}</span>}
            </span>
            <span className="shrink-0 font-title text-title-md text-primary-navy tabular-nums">{money(item.line_total)}</span>
          </li>
        ))}
      </ul>
      <Facts
        rows={[
          ['Référence chez le fournisseur', purchase.supplier_order_reference],
          ['Marchandise prête le', purchase.expected_ready_at && formatDate(purchase.expected_ready_at)],
          ['Marchandise', money(purchase.merchandise_total)],
          ['Transport en Chine', money(purchase.supplier_shipping_cost)],
          ['Total de l’achat', money(purchase.total_amount), 'total'],
        ]}
      />
    </Panel>
  )
}

const steps = Object.keys(purchaseSteps).filter((step) => step !== 'issue')

/** Les sept étapes en Chine ; une difficulté garde la dernière étape atteinte. */
export function PurchaseProgress({ step, history }: { step: string; history: PurchaseContent['history'] }) {
  const reached = step === 'issue' ? Math.max(0, ...history.map(({ status }) => steps.indexOf(status))) : steps.indexOf(step)

  return (
    <Panel title="Étapes de l’achat" action={step === 'issue' && <strong className="text-error">Difficulté signalée</strong>}>
      <p className="lg:hidden">Étape actuelle : {reached + 1} sur {steps.length}, {purchaseSteps[steps[reached] ?? '']?.label}</p>
      <ol className="grid grid-cols-7 gap-gutter-sm text-center text-body-sm font-semibold max-lg:hidden">
        {steps.map((name, index) => (
          <li
            key={name}
            aria-current={index === reached ? 'step' : undefined}
            className={cn('flex items-center justify-center rounded p-gutter-sm', index < reached ? 'bg-success-container text-on-success-container' : index === reached ? 'bg-express-orange text-on-express-orange' : 'bg-soft-gray text-light-on-surface-variant')}
          >
            {index + 1}. {purchaseSteps[name]?.label}
          </li>
        ))}
      </ol>
    </Panel>
  )
}

export function PurchaseHistory({ history }: Pick<PurchaseContent, 'history'>) {
  if (history.length === 0) return null

  return (
    <Panel title="Historique">
      <Timeline entries={history.map(({ status, note, changed_at, changed_by }) => ({ title: (purchaseSteps[status] ?? purchaseStatuses[status])?.label ?? status, date: changed_at, by: changed_by, text: note }))} />
    </Panel>
  )
}
