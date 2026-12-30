import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { CircleCheck } from 'lucide-react'
import { useForm } from 'react-hook-form'
import { Link, Navigate } from 'react-router'
import { z } from 'zod'
import { FormAlert } from '@/components/forms/FormAlert'
import { TextArea } from '@/components/forms/TextArea'
import { TextField } from '@/components/forms/TextField'
import { Button } from '@/components/ui/Button'
import { buttonClass } from '@/components/ui/buttonClass'
import { Card } from '@/components/ui/Card'
import { ContactRequired } from '@/features/auth/components/ContactRequired'
import { useSession } from '@/features/auth/hooks/useSession'
import { usePageMeta } from '@/hooks/usePageMeta'
import { toApiError } from '@/services/apiError'
import { clearCart, getCart } from '@/store/cart'
import { currencyStore } from '@/store/currency'
import { submitInquiry } from '../api/storefront'
import { CartSummary } from '../components/CartSummary'
import { Notice } from '@/components/shared/Notice'
import { PageContainer } from '@/components/shared/PageContainer'
import { useCartLines } from '../hooks/useCartLines'
import { inquiryMessage, itemErrors, toInquiryItem } from '../inquiry'

const schema = z.object({
  city: z.string().trim().max(120, '120 caractères maximum.'),
  budget: z.string().trim().max(60, '60 caractères maximum.'),
  message: z.string().trim().max(4500, '4 500 caractères maximum.'),
})

/** Connexion exigée par le routeur : le panier, gardé dans le navigateur, est conservé pendant ce détour. */
export function SendInquiryPage() {
  usePageMeta({ title: 'Demander un devis', noindex: true })
  const { data: user } = useSession()
  const cart = useCartLines()
  const client = useQueryClient()
  const form = useForm({ resolver: zodResolver(schema), defaultValues: { city: '', budget: '', message: '' } })
  const { errors } = form.formState

  const send = useMutation({
    mutationFn: (values: z.infer<typeof schema>) =>
      submitInquiry({
        message: inquiryMessage(values),
        preferred_currency: currencyStore.get(),
        items: getCart().map(toInquiryItem),
      }),
    onSuccess: () => {
      clearCart()
      void client.invalidateQueries({ queryKey: ['me'] })
    },
    // Un produit refusé a changé depuis l'affichage : relire le catalogue.
    onError: () => client.invalidateQueries({ queryKey: ['catalog', 'product'] }),
  })

  if (send.isSuccess) {
    return (
      <PageContainer className="max-w-2xl py-section">
        <div role="status">
          <Notice title="Votre demande est envoyée">
            <CircleCheck className="size-10 text-success-green" aria-hidden="true" />
            <h1 className="font-headline text-headline-md text-primary-navy">{send.data.inquiry_number}</h1>
            <p className="text-light-on-surface-variant">Notre équipe vérifie les prix et prépare votre devis.</p>
            <Link to={`/compte/demandes/${send.data.id}`} className={buttonClass('secondary')}>Suivre ma demande</Link>
            <Link to="/catalogue" className="font-label text-label-lg text-express-orange-text hover:underline">Continuer mes achats</Link>
          </Notice>
        </div>
      </PageContainer>
    )
  }

  // Avant l'envoi seulement : le panier est vidé juste avant l'affichage de la confirmation.
  if (send.isIdle && (cart.lines.length === 0 || cart.hasProblem || cart.missing > 0)) return <Navigate to="/panier" replace />

  const error = send.error && toApiError(send.error)
  const details = error ? itemErrors(error.fields, cart.lines.map(({ line }) => line)) : []

  return (
    <PageContainer className="py-gutter-xl md:py-gutter-2xl">
      <h1 className="mb-gutter-xl font-headline text-headline-md text-primary-navy md:text-headline-lg">Demander un devis</h1>
      <div className="grid items-start gap-gutter-xl lg:grid-cols-[1fr_360px]">
        {user?.needs_contact ? (
          <ContactRequired user={user} />
        ) : (
          <Card className="p-gutter-xl">
            <form noValidate onSubmit={(event) => void form.handleSubmit((values) => send.mutate(values))(event)} className="flex flex-col gap-gutter-lg">
              {error && (
                <FormAlert>
                  {error.status === 403 ? 'Seul un compte client peut envoyer une demande.' : details.length > 0 ? details.join(' ') : error.message}
                  {details.length > 0 && <> <Link to="/panier" className="underline">Modifier le panier</Link></>}
                </FormAlert>
              )}
              <TextField label="Ville de livraison (facultatif)" placeholder="Ex. : Kinshasa" autoComplete="address-level2" error={errors.city?.message} {...form.register('city')} />
              <TextField label="Budget (facultatif)" placeholder="Ex. : 500 USD" error={errors.budget?.message} {...form.register('budget')} />
              <TextArea label="Message (facultatif)" placeholder="Délai souhaité, précisions…" error={errors.message?.message} {...form.register('message')} />
              <Button type="submit" className="min-h-12" disabled={send.isPending || cart.isLoading}>
                {send.isPending ? 'Envoi…' : 'Envoyer ma demande'}
              </Button>
            </form>
          </Card>
        )}
        <CartSummary subtotal={cart.subtotal} isPartial={cart.isPartial} orderMinimum={cart.orderMinimum}>
          <ul className="flex flex-col gap-gutter-sm border-t border-border-subtle pt-gutter-lg">
            {cart.lines.map(({ line }) => (
              <li key={line.id} className="flex justify-between gap-gutter-lg">
                <span className="min-w-0 break-words">{line.name}</span>
                <span className="shrink-0 tabular-nums">× {line.quantity}</span>
              </li>
            ))}
          </ul>
          <Link to="/panier" className="font-label text-label-lg text-express-orange-text hover:underline">Modifier le panier</Link>
        </CartSummary>
      </div>
    </PageContainer>
  )
}
