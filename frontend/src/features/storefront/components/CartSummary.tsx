import type { ReactNode } from 'react'
import { Card } from '@/components/ui/Card'
import { Price } from './Price'

interface CartSummaryProps {
  subtotal: number
  isPartial: boolean
  /** En centimes ; 0 : aucune règle. */
  orderMinimum: number
  children?: ReactNode
}

/** Aucun total « à payer » ici : les frais et le transport ne sont pas encore connus. */
export function CartSummary({ subtotal, isPartial, orderMinimum, children }: CartSummaryProps) {
  return (
    <Card className="flex flex-col gap-gutter-lg p-gutter-xl">
      <h2 className="font-headline text-headline-sm text-primary-navy">Estimation</h2>
      <dl className="flex flex-col gap-gutter-md">
        <div className="flex justify-between gap-gutter-lg font-title text-title-md text-primary-navy">
          <dt>Marchandise</dt>
          <dd>{subtotal > 0 ? <Price cents={subtotal} /> : 'Sur devis'}</dd>
        </div>
        {orderMinimum > 0 && (
          <div className="flex justify-between gap-gutter-lg text-light-on-surface-variant">
            <dt>Minimum par commande</dt>
            <dd><Price cents={orderMinimum} /></dd>
          </div>
        )}
        <div className="flex justify-between gap-gutter-lg text-light-on-surface-variant">
          <dt>Frais de service</dt>
          <dd>Dans le devis</dd>
        </div>
        <div className="flex justify-between gap-gutter-lg text-light-on-surface-variant">
          <dt>Transport international</dt>
          <dd>Payé séparément</dd>
        </div>
      </dl>
      {isPartial && subtotal > 0 && <p className="text-body-sm text-light-on-surface-variant">Certains articles, sans prix affiché, ne sont pas comptés.</p>}
      <p className="text-light-on-surface-variant">Aucun paiement maintenant : vous recevez d’abord un devis à accepter ou refuser.</p>
      {children}
    </Card>
  )
}
