import { zodResolver } from '@hookform/resolvers/zod'
import { useQueryClient } from '@tanstack/react-query'
import { ShieldAlert } from 'lucide-react'
import { useState } from 'react'
import { useForm, useWatch } from 'react-hook-form'
import { useNavigate } from 'react-router'
import { z } from 'zod'
import { applyApiError } from '@/components/forms/applyApiError'
import { FilePicker } from '@/components/forms/FilePicker'
import { FormAlert } from '@/components/forms/FormAlert'
import { RadioCards } from '@/components/forms/RadioCards'
import { SelectField } from '@/components/forms/SelectField'
import { TextField } from '@/components/forms/TextField'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import type { Purpose } from '@/constants/orderStatus'
import type { PaymentMethod } from '@/services/reference'
import { today } from '@/utils/date'
import { formatCdf, formatUsd } from '@/utils/money'
import { cleanAmount, suggestedAmount } from '../amount'
import { declarePayment } from '../api/payments'
import { purposeLabel } from '../status'
import type { Currency, PaymentInstruction } from '../types'

const schema = z
  .object({
    purpose: z.enum(['merchandise', 'shipping']),
    part: z.enum(['deposit', 'total']),
    method: z.string().min(1),
    currency_code: z.enum(['USD', 'CDF']),
    amount: z.string().transform(cleanAmount).pipe(z.string().regex(/^(?=.*[1-9])\d{1,12}(\.\d{1,2})?$/, 'Indiquez un montant valide.')),
    transaction_reference: z.string().trim().max(190, 'Référence trop longue.'),
    paid_at: z.string().min(1, 'Indiquez la date.').refine((date) => date <= today(), 'Cette date est dans le futur.'),
  })
  .refine(({ method, transaction_reference }) => method === 'CASH' || transaction_reference !== '', {
    path: ['transaction_reference'],
    message: 'Indiquez la référence de la transaction.',
  })

type Part = 'deposit' | 'total'

interface PaymentFormProps {
  orderId: number
  /** Reste à déclarer en centimes, paiements en vérification déduits. */
  remaining: Record<Purpose, number>
  /** Acompte accepté : ce qu'il reste à verser pour l'atteindre, en centimes. */
  deposit?: { percent: number; cents: number; message: string | null } | null
  initialPurpose: Purpose
  methods: PaymentMethod[]
  instructions: PaymentInstruction[]
  rate: number | null
}

export function PaymentForm({ orderId, remaining, deposit = null, initialPurpose, methods, instructions, rate }: PaymentFormProps) {
  const client = useQueryClient()
  const navigate = useNavigate()
  const [proof, setProof] = useState<File | null>(null)
  const purposes = (['merchandise', 'shipping'] as const).filter((purpose) => remaining[purpose] > 0)
  const firstPurpose = purposes.includes(initialPurpose) ? initialPurpose : purposes[0]!
  // D'abord un moyen pour lequel l'équipe a indiqué où payer.
  const firstMethod = methods.find(({ code }) => instructions.some(({ payment_method }) => payment_method === code)) ?? methods[0]
  /** À verser maintenant, selon l'objet et le choix entre acompte et totalité. */
  const dueNow = (purpose: Purpose, part: Part) => (purpose === 'merchandise' && deposit && part === 'deposit' ? deposit.cents : remaining[purpose])
  const form = useForm({
    resolver: zodResolver(schema),
    defaultValues: {
      purpose: firstPurpose as Purpose,
      part: 'deposit' as Part,
      method: firstMethod?.code ?? '',
      currency_code: 'USD' as Currency,
      amount: suggestedAmount(dueNow(firstPurpose, 'deposit'), 'USD', rate),
      transaction_reference: '',
      paid_at: today(),
    },
  })
  const { errors, isSubmitting } = form.formState
  const [purpose, part, method, currency] = useWatch({ control: form.control, name: ['purpose', 'part', 'method', 'currency_code'] })
  const due = dueNow(purpose, part)
  const where = instructions.filter(({ payment_method }) => payment_method === method)

  const suggest = () => form.setValue('amount', suggestedAmount(dueNow(form.getValues('purpose'), form.getValues('part')), form.getValues('currency_code'), rate), { shouldValidate: false })

  const submit = form.handleSubmit(async ({ method: code, part: _part, ...values }) => {
    try {
      const payment = await declarePayment(orderId, { ...values, payment_method_id: String(methods.find((item) => item.code === code)?.id) }, proof)
      await client.invalidateQueries({ queryKey: ['me'] })
      void navigate(`/compte/paiements/${payment.id}`, { replace: true })
    } catch (error) {
      applyApiError(form, error)
    }
  })

  return (
    <form noValidate onSubmit={(event) => void submit(event)} className="flex flex-col gap-gutter-lg">
      {errors.root && <FormAlert>{errors.root.message}</FormAlert>}
      <Card className="flex flex-col gap-gutter-lg p-gutter-lg sm:p-gutter-xl">
        <RadioCards
          legend="Que payez-vous ?"
          className="sm:grid-cols-2"
          choices={purposes.map((value) => ({ value, label: purposeLabel[value], detail: `Reste à payer : ${formatUsd(remaining[value])}` }))}
          {...form.register('purpose', { onChange: suggest })}
        />
        {deposit && purpose === 'merchandise' && (
          <div>
            <RadioCards
              legend="Montant à régler"
              className="sm:grid-cols-2"
              choices={[
                { value: 'deposit', label: `Acompte minimum (${deposit.percent} %) : ${formatUsd(deposit.cents)}`, detail: `Lance l’achat en Chine. Reste ensuite : ${formatUsd(remaining.merchandise - deposit.cents)}` },
                { value: 'total', label: `Totalité : ${formatUsd(remaining.merchandise)}`, detail: 'Solde complet, hors transport international' },
              ]}
              {...form.register('part', { onChange: suggest })}
            />
            <p className="mt-gutter-sm break-words whitespace-pre-line text-light-on-surface-variant">{deposit.message ?? 'Le solde se paie avant l’expédition. Le transport international se paie à part.'}</p>
          </div>
        )}
        <RadioCards legend="Moyen de paiement" className="sm:grid-cols-3" choices={methods.map(({ code, name }) => ({ value: code, label: name }))} {...form.register('method')} />
      </Card>

      <Card className="flex flex-col items-start gap-gutter-md p-gutter-lg sm:p-gutter-xl">
        <Badge>Étape 1</Badge>
        <h2 className="font-title text-title-lg text-primary-navy tabular-nums">Payez {formatUsd(due)}{rate !== null && `, soit environ ${formatCdf(due, rate)}`}</h2>
        {where.length > 0 ? (
          where.map(({ label, details }) => (
            <p key={label + details} className="w-full rounded-md bg-soft-gray p-gutter-lg break-words whitespace-pre-line"><strong>{label}</strong>{'\n'}{details}</p>
          ))
        ) : (
          <p className="w-full rounded-md bg-soft-gray p-gutter-lg">Demandez à notre équipe où envoyer ce paiement avant de payer.</p>
        )}
      </Card>

      <Card className="flex flex-col gap-gutter-lg p-gutter-lg sm:p-gutter-xl">
        <div className="flex flex-col items-start gap-gutter-md">
          <Badge>Étape 2</Badge>
          <h2 className="font-title text-title-lg text-primary-navy">Déclarez votre paiement</h2>
        </div>
        <div className="grid gap-gutter-lg sm:grid-cols-2">
          <TextField label="Montant payé" inputMode="decimal" error={errors.amount?.message} {...form.register('amount')} />
          <SelectField label="Devise" {...form.register('currency_code', { onChange: suggest })}>
            <option value="USD">Dollars (USD)</option>
            {rate !== null && <option value="CDF">Francs congolais (CDF)</option>}
          </SelectField>
          <TextField
            label={method === 'CASH' ? 'Référence (facultatif)' : 'Référence de la transaction'}
            placeholder="Ex. : MP261228.1530"
            autoComplete="off"
            error={errors.transaction_reference?.message}
            {...form.register('transaction_reference')}
          />
          <TextField label="Date du paiement" type="date" max={today()} error={errors.paid_at?.message} {...form.register('paid_at')} />
        </div>
        {currency === 'CDF' && <p className="text-light-on-surface-variant">Le montant est converti au taux du jour du paiement.</p>}
        <div className="flex flex-col gap-gutter-sm rounded-md border border-dashed border-light-on-surface-variant p-gutter-lg">
          <FilePicker label="Joindre la preuve" file={proof} onChange={setProof} disabled={isSubmitting} />
          <p className="text-body-sm text-light-on-surface-variant">Une capture d’écran ou un reçu : image ou PDF, 8 Mo au plus.</p>
        </div>
        <p className="flex items-center gap-gutter-sm rounded-md bg-gold-container p-gutter-md text-on-gold-container">
          <ShieldAlert className="size-5 shrink-0" aria-hidden="true" />
          N’envoyez jamais votre code secret.
        </p>
        <Button type="submit" className="min-h-12 sm:self-start" disabled={isSubmitting}>
          {isSubmitting ? 'Envoi…' : 'Envoyer ma déclaration'}
        </Button>
      </Card>
    </form>
  )
}
