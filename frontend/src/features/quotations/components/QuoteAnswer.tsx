import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { FormAlert } from '@/components/forms/FormAlert'
import { TextArea } from '@/components/forms/TextArea'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { payUrl } from '@/constants/orderStatus'
import { toApiError } from '@/services/apiError'
import { formatUsd, toCents } from '@/utils/money'
import { acceptQuote, rejectQuote } from '../api/quotations'
import type { Quote } from '../types'
import { AddressPicker } from './AddressPicker'

type Mode = 'accept' | 'revise' | 'reject'

export interface Answer {
  title: string
  text: string
  link?: { to: string; label: string }
}

interface QuoteAnswerProps {
  quote: Quote
  onAnswered: (answer: Answer) => void
}

export function QuoteAnswer({ quote, onAnswered }: QuoteAnswerProps) {
  const client = useQueryClient()
  const [mode, setMode] = useState<Mode | null>(null)
  const [addressId, setAddressId] = useState<number | null>(null)
  const [text, setText] = useState('')

  const send = useMutation({
    mutationFn: async (answer: Mode): Promise<Answer> => {
      const message = text.trim()

      if (answer === 'accept') {
        const order = await acceptQuote(quote.id, { delivery_address_id: addressId!, ...(message && { note: message }) })
        return {
          title: `Commande ${order.order_number} créée`,
          text: `Total à payer : ${formatUsd(toCents(order.total_amount))}, hors transport.`,
          link: { to: payUrl(order.id, 'merchandise'), label: 'Payer ma commande' },
        }
      }

      await rejectQuote(quote.id, { wants_revision: answer === 'revise', ...(message && { reason: message }) })
      return answer === 'revise'
        ? { title: 'Révision demandée', text: 'Notre équipe étudie votre message et prépare un nouveau devis.', link: { to: '/compte/messages', label: 'Voir mes messages' } }
        : { title: 'Devis refusé', text: 'Votre réponse est enregistrée.' }
    },
    onSuccess: onAnswered,
    // Même après un refus : le devis a pu expirer ou être retiré.
    onSettled: () => client.invalidateQueries({ queryKey: ['me'] }),
  })

  function choose(next: Mode | null) {
    setMode(next)
    setText('')
    send.reset()
  }

  const error = send.error && toApiError(send.error)
  const incomplete = (mode === 'accept' && addressId === null) || (mode === 'revise' && text.trim() === '')

  if (mode === null) {
    return (
      <div className="flex flex-col gap-gutter-md">
        <Button className="min-h-12" onClick={() => choose('accept')}>Accepter le devis</Button>
        <Button variant="outline" className="min-h-11" onClick={() => choose('revise')}>Demander une révision</Button>
        <Button variant="outline" className="min-h-11" onClick={() => choose('reject')}>Refuser</Button>
      </div>
    )
  }

  const titles = { accept: 'Accepter le devis', revise: 'Demander une révision', reject: 'Refuser le devis' }

  return (
    <Card className="flex flex-col gap-gutter-lg p-gutter-xl">
      <h2 className="font-headline text-headline-sm text-primary-navy">{titles[mode]}</h2>
      {error && <FormAlert>{Object.values(error.fields)[0] ?? error.message}</FormAlert>}
      {mode === 'accept' && <AddressPicker value={addressId} onChange={setAddressId} />}
      {mode === 'revise' && <p>Ce devis sera remplacé par un nouveau.</p>}
      <TextArea
        label={{ accept: 'Remarque (facultatif)', revise: 'Que faut-il changer ?', reject: 'Motif (facultatif)' }[mode]}
        value={text}
        maxLength={2000}
        onChange={(event) => setText(event.target.value)}
      />
      {mode === 'accept' && (
        <p>
          Vous vous engagez à payer <strong>{formatUsd(toCents(quote.total_amount))}</strong>. L’achat en Chine commence après votre paiement. Le transport sera payé séparément.
        </p>
      )}
      <div className="flex flex-wrap gap-gutter-md">
        <Button className="min-h-11" variant={mode === 'accept' ? 'primary' : 'secondary'} disabled={incomplete || send.isPending} onClick={() => send.mutate(mode)}>
          {send.isPending ? 'Envoi…' : { accept: 'Confirmer la commande', revise: 'Envoyer', reject: 'Confirmer le refus' }[mode]}
        </Button>
        <Button className="min-h-11" variant="outline" disabled={send.isPending} onClick={() => choose(null)}>Retour</Button>
      </div>
    </Card>
  )
}
