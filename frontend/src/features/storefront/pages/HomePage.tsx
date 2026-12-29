import { ArrowRight, Package } from 'lucide-react'
import type { ReactNode } from 'react'
import { Link } from 'react-router'
import { buttonClass } from '@/components/ui/buttonClass'
import { usePageMeta } from '@/hooks/usePageMeta'
import { mediaUrl } from '@/utils/mediaUrl'
import { Faq } from '../components/Faq'
import { HomeHero } from '../components/HomeHero'
import { ImportRoute } from '../components/ImportRoute'
import { LoadError, Notice } from '@/components/shared/Notice'
import { PageContainer } from '@/components/shared/PageContainer'
import { ProductGrid, ProductGridSkeleton } from '../components/ProductGrid'
import { useCategories, useNewProducts } from '../hooks/queries'
import { mainQuestions } from '../questions'

function Section({ title, more, children }: { title: string; more?: { to: string; label: string }; children: ReactNode }) {
  return (
    <PageContainer className="py-gutter-2xl md:py-section">
      <section>
        <div className="mb-gutter-xl flex items-end justify-between gap-gutter-lg">
          <h2 className="font-headline text-headline-sm text-primary-navy md:text-headline-md">{title}</h2>
          {more && (
            <Link to={more.to} className="inline-flex shrink-0 items-center gap-gutter-xs font-label text-label-lg text-express-orange-text hover:underline">
              {more.label}
              <ArrowRight className="size-4" aria-hidden="true" />
            </Link>
          )}
        </div>
        {children}
      </section>
    </PageContainer>
  )
}

function Categories() {
  const { data } = useCategories()
  const main = data?.filter(({ parent_id }) => parent_id === null).slice(0, 10) ?? []
  if (main.length === 0) return null

  return (
    <Section title="Catégories">
      <ul className="grid grid-cols-2 gap-gutter-md sm:grid-cols-3 md:grid-cols-5 md:gap-gutter-lg">
        {main.map(({ id, name, slug, image_url }) => (
          <li key={id}>
            <Link
              to={`/catalogue?categorie=${slug}`}
              className="flex h-full flex-col items-center gap-gutter-sm rounded-md border border-border-subtle bg-pure-white p-gutter-lg text-center font-title text-title-md text-dark-text hover:border-express-orange focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none"
            >
              <span className="flex size-14 items-center justify-center overflow-hidden rounded-full bg-soft-gray text-primary-navy">
                {image_url ? (
                  <img src={mediaUrl(image_url)} alt="" loading="lazy" className="size-full object-cover" />
                ) : (
                  <Package className="size-6" aria-hidden="true" />
                )}
              </span>
              {name}
            </Link>
          </li>
        ))}
      </ul>
    </Section>
  )
}

function NewProducts() {
  const { data, error, refetch } = useNewProducts()

  return (
    <Section title="Nouveautés" more={{ to: '/catalogue', label: 'Tout voir' }}>
      {data ? (
        data.rows.length > 0 ? (
          <ProductGrid products={data.rows} />
        ) : (
          <Notice title="Le catalogue arrive bientôt">
            <p className="text-light-on-surface-variant">Vous pouvez déjà nous décrire le produit que vous cherchez.</p>
            <Link to="/grossistes" className={buttonClass('secondary')}>Décrire un produit</Link>
          </Notice>
        )
      ) : error ? (
        <LoadError error={error} onRetry={refetch} />
      ) : (
        <ProductGridSkeleton count={12} />
      )}
    </Section>
  )
}

export function HomePage() {
  usePageMeta({
    title: 'Acheter en Chine depuis la RDC',
    description: 'Commandez des produits de Chine en gros ou au détail depuis la RDC. Devis clair avant achat, transport calculé séparément.',
  })

  return (
    <>
      <HomeHero />

      <Categories />
      <NewProducts />

      <Section title="De la Chine jusqu’à vous" more={{ to: '/calculateur-fret', label: 'Estimer le transport' }}>
        <ImportRoute />
      </Section>

      <section className="bg-primary-navy text-on-primary-navy">
        <PageContainer className="flex flex-col items-start justify-between gap-gutter-xl py-section md:flex-row md:items-center">
          <div className="max-w-2xl">
            <h2 className="font-headline text-headline-md text-balance">Vous êtes commerçant ? Achetez en gros depuis la Chine.</h2>
            <p className="mt-gutter-sm text-body-md text-primary-navy-container">
              Prix dégressifs selon la quantité et recherche de produits hors catalogue.
            </p>
          </div>
          <Link to="/grossistes" className={buttonClass('primary', 'min-h-11 shrink-0')}>Découvrir l’achat en gros</Link>
        </PageContainer>
      </section>

      <Section title="Questions fréquentes" more={{ to: '/aide', label: 'Toute l’aide' }}>
        <Faq questions={mainQuestions} />
      </Section>
    </>
  )
}
