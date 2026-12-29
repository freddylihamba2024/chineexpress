import { zodResolver } from '@hookform/resolvers/zod'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useForm, useWatch } from 'react-hook-form'
import { useNavigate, useSearchParams } from 'react-router'
import { z } from 'zod'
import { applyApiError } from '@/components/forms/applyApiError'
import { FilePicker } from '@/components/forms/FilePicker'
import { FormAlert } from '@/components/forms/FormAlert'
import { SelectField } from '@/components/forms/SelectField'
import { TextArea } from '@/components/forms/TextArea'
import { TextField } from '@/components/forms/TextField'
import { BackLink } from '@/components/shared/BackLink'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { usePageMeta } from '@/hooks/usePageMeta'
import { recentOrdersQuery } from '@/services/orders'
import { openConversation } from '../api/conversations'

const schema = z.object({
  subject: z.string().trim().min(1, 'Indiquez le sujet.').max(200, 'Sujet trop long.'),
  order_id: z.string(),
  message: z.string().trim().min(1, 'Écrivez votre message.').max(5000, 'Message trop long.'),
})

export function NewConversationPage() {
  usePageMeta({ title: 'Écrire à l’équipe', noindex: true })
  const client = useQueryClient()
  const navigate = useNavigate()
  const [params] = useSearchParams()
  const [file, setFile] = useState<File | null>(null)
  const { data: orders = [] } = useQuery(recentOrdersQuery)
  const form = useForm({ resolver: zodResolver(schema), defaultValues: { subject: '', order_id: params.get('commande') ?? '', message: '' } })
  const { errors, isSubmitting } = form.formState
  const wanted = useWatch({ control: form.control, name: 'order_id' })
  const orderId = orders.some(({ id }) => String(id) === wanted) ? wanted : ''

  const submit = form.handleSubmit(async (values) => {
    try {
      const { conversation } = await openConversation({ ...values, order_id: orderId }, file)
      await client.invalidateQueries({ queryKey: ['/me/conversations'] })
      void navigate(`/compte/messages/${conversation.id}`, { replace: true })
    } catch (error) {
      applyApiError(form, error)
    }
  })

  return (
    <>
      <BackLink to="/compte/messages">Mes messages</BackLink>
      <h1 className="mt-gutter-xs mb-gutter-xl font-headline text-headline-md text-primary-navy">Écrire à l’équipe</h1>
      <Card className="max-w-2xl p-gutter-lg sm:p-gutter-xl">
        <form noValidate onSubmit={(event) => void submit(event)} className="flex flex-col gap-gutter-lg">
          {errors.root && <FormAlert>{errors.root.message}</FormAlert>}
          <TextField label="Sujet" placeholder="Ex. : Question sur le délai d’expédition" error={errors.subject?.message} {...form.register('subject')} />
          {orders.length > 0 && (
            <SelectField label="Commande concernée (facultatif)" {...form.register('order_id')} value={orderId}>
              <option value="">Aucune commande en particulier</option>
              {orders.map(({ id, order_number, first_item }) => <option key={id} value={id}>{order_number}{first_item && `, ${first_item}`}</option>)}
            </SelectField>
          )}
          <TextArea label="Message" maxLength={5000} error={errors.message?.message} {...form.register('message')} />
          <div className="flex flex-col justify-between gap-gutter-md sm:flex-row sm:items-start">
            <FilePicker label="Joindre un fichier" file={file} onChange={setFile} disabled={isSubmitting} />
            <Button type="submit" className="min-h-11 shrink-0" disabled={isSubmitting}>{isSubmitting ? 'Envoi…' : 'Envoyer'}</Button>
          </div>
        </form>
      </Card>
    </>
  )
}
