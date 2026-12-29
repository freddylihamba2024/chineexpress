import { zodResolver } from '@hookform/resolvers/zod'
import { ChartNoAxesColumnDecreasing, PackageSearch, Ship } from 'lucide-react'
import { useForm } from 'react-hook-form'
import { Link, useNavigate } from 'react-router'
import { z } from 'zod'
import { FormAlert } from '@/components/forms/FormAlert'
import { TextArea } from '@/components/forms/TextArea'
import { TextField } from '@/components/forms/TextField'
import { Button } from '@/components/ui/Button'
import { buttonClass } from '@/components/ui/buttonClass'
import { Card } from '@/components/ui/Card'
import { usePageMeta } from '@/hooks/usePageMeta'
import { addCustom, MAX_LINES, MAX_QUANTITY } from '@/store/cart'
import { PageContainer } from '@/components/shared/PageContainer'

const benefits = [
  { icon: ChartNoAxesColumnDecreasing, title: 'Prix dégressifs', text: 'Plus la quantité augmente, plus le prix unitaire peut baisser.' },
  { icon: PackageSearch, title: 'Produits sur demande', text: 'Un lien ou une description suffit pour lancer la recherche.' },
  { icon: Ship, title: 'Transport coordonné', text: 'Envoi aérien ou maritime, avec groupage possible.' },
]

const schema = z.object({
  name: z.string().trim().min(3, 'Décrivez le produit en quelques mots.').max(250, '250 caractères maximum.'),
  link: z.union([
    z.literal(''),
    z.url({ protocol: /^https?$/, error: 'Collez l’adresse complète, commençant par https://' }).max(1500, 'Lien trop long.'),
  ]),
  quantity: z
    .string()
    .trim()
    .regex(/^\d{1,7}$/, 'Indiquez un nombre.')
    .refine((value) => Number(value) >= 1 && Number(value) <= MAX_QUANTITY, 'Entre 1 et 1 000 000.'),
  note: z.string().trim().max(2000, '2 000 caractères maximum.'),
})

export function WholesalePage() {
  usePageMeta({
    title: 'Achat en gros depuis la Chine',
    description: 'Commerçants de la RDC : prix dégressifs, recherche de produits hors catalogue et transport coordonné depuis la Chine.',
  })
  const navigate = useNavigate()
  const form = useForm({ resolver: zodResolver(schema), defaultValues: { name: '', link: '', quantity: '', note: '' } })
  const { errors } = form.formState

  const submit = form.handleSubmit(({ name, link, quantity, note }) => {
    if (addCustom({ name, referenceUrl: link || null, note: note || null, quantity: Number(quantity) })) void navigate('/panier')
    else form.setError('root', { message: `Le panier contient déjà ${MAX_LINES} articles. Envoyez d’abord cette demande.` })
  })

  return (
    <>
      <section className="bg-primary-navy text-on-primary-navy">
        <PageContainer className="flex flex-col items-start gap-gutter-lg py-section">
          <h1 className="max-w-3xl font-display text-display-lg-mobile text-balance md:text-display-lg">Développez votre commerce avec des produits achetés en Chine.</h1>
          <Link to="/catalogue?gros=1" className={buttonClass('primary', 'min-h-11')}>Voir les prix de gros</Link>
        </PageContainer>
      </section>
      <PageContainer className="grid items-start gap-gutter-2xl py-section lg:grid-cols-2">
        <ul className="flex flex-col gap-gutter-lg">
          {benefits.map(({ icon: Icon, title, text }) => (
            <li key={title}>
              <Card className="flex gap-gutter-lg p-gutter-xl">
                <Icon className="size-7 shrink-0 text-express-orange-text" aria-hidden="true" />
                <div>
                  <h2 className="font-title text-title-lg text-primary-navy">{title}</h2>
                  <p className="mt-gutter-xs text-light-on-surface-variant">{text}</p>
                </div>
              </Card>
            </li>
          ))}
        </ul>
        <Card className="p-gutter-xl">
          <h2 className="font-headline text-headline-sm text-primary-navy">Demander un produit hors catalogue</h2>
          <form noValidate onSubmit={(event) => void submit(event)} className="mt-gutter-lg flex flex-col gap-gutter-lg">
            {errors.root && <FormAlert>{errors.root.message}</FormAlert>}
            <TextField label="Produit recherché" placeholder="Ex. : sacs à dos imperméables 30 L" error={errors.name?.message} {...form.register('name')} />
            <TextField label="Lien du produit (facultatif)" type="url" inputMode="url" placeholder="https://…" error={errors.link?.message} {...form.register('link')} />
            <TextField label="Quantité" inputMode="numeric" error={errors.quantity?.message} {...form.register('quantity')} />
            <TextArea label="Précisions (facultatif)" placeholder="Couleur, taille, matière, qualité…" error={errors.note?.message} {...form.register('note')} />
            <Button type="submit" className="min-h-12">Ajouter à ma demande de devis</Button>
          </form>
        </Card>
      </PageContainer>
    </>
  )
}
