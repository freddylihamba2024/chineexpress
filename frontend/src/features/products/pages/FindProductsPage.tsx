import { useQuery } from '@tanstack/react-query'
import { ExternalLink } from 'lucide-react'
import { useState } from 'react'
import { Link } from 'react-router'
import { TextField } from '@/components/forms/TextField'
import { LoadError } from '@/components/shared/Notice'
import { buttonClass } from '@/components/ui/buttonClass'
import { ListHead } from '@/components/workspace/ListHead'
import { Panel, RowCard, RowList } from '@/components/workspace/parts'
import { usePageMeta } from '@/hooks/usePageMeta'
import { formatDateTime } from '@/utils/date'
import { listImports } from '../api/products'
import { marketplaces, translateUrl } from '../marketplaces'
import { sourcePrice } from '../review'

const SHOWN = 5

const steps = [
  'Cherchez, puis ouvrez la fiche du produit choisi.',
  'Cliquez sur l’extension « Chine Express Import », puis sur « Importer ».',
  'Revenez ici pour le relire et l’ajouter au catalogue.',
]

const external = { target: '_blank', rel: 'noopener noreferrer' }

export function FindProductsPage() {
  usePageMeta({ title: 'Trouver des produits', noindex: true })
  const [text, setText] = useState('')
  const keywords = text.trim()
  const { data, error, refetch } = useQuery({
    queryKey: ['admin', 'imports', { page: 1, status: 'needs_review', origin: 'extension' }],
    queryFn: () => listImports({ page: 1, status: 'needs_review', origin: 'extension' }),
    // L'import se fait dans un autre onglet : la liste est à jour dès le retour sur cette page.
    refetchOnWindowFocus: 'always',
    refetchInterval: 15_000,
  })

  return (
    <>
      <ListHead title="Trouver des produits" help="Cherchez chez les fournisseurs, puis importez avec l’extension Chrome.">
        <div className="w-full">
          <TextField label="Produit recherché" type="search" placeholder="Lampe solaire, sac à dos…" autoComplete="off" className="min-h-12 border-2 border-primary-navy font-semibold sm:min-h-14 sm:px-gutter-lg md:text-title-md" value={text} onChange={({ target }) => setText(target.value)} />
        </div>
        <ul className="grid w-full gap-gutter-md sm:grid-cols-3">
          {marketplaces.map(({ name, help, search }) => (
            <li key={name} className="flex flex-col gap-gutter-md rounded-md border border-border-subtle bg-soft-gray p-gutter-md sm:p-gutter-lg">
              <div className="grow">
                <p className="font-title text-title-md text-primary-navy">{name}</p>
                <p className="text-body-sm text-light-on-surface-variant">{help}</p>
              </div>
              {keywords ? (
                <a href={search(keywords)} {...external} aria-label={`Chercher sur ${name} (nouvel onglet)`} className={buttonClass('secondary', 'min-h-11')}>
                  Chercher
                  <ExternalLink className="size-4" aria-hidden="true" />
                </a>
              ) : (
                <button type="button" disabled aria-label={`Chercher sur ${name}`} className={buttonClass('secondary', 'min-h-11')}>Chercher</button>
              )}
            </li>
          ))}
        </ul>
        <p className="w-full text-body-sm text-light-on-surface-variant">
          L’anglais donne souvent plus de résultats sur Alibaba et AliExpress. Pour 1688,{' '}
          {keywords ? <a href={translateUrl(keywords)} {...external} className="font-semibold text-primary-navy underline">traduisez en chinois</a> : 'traduisez en chinois'}, puis collez le résultat ici.
        </p>
      </ListHead>

      <div className="grid items-start gap-gutter-lg lg:grid-cols-[2fr_1fr]">
        <Panel
          title={data && data.total > 0 ? `À relire (${data.total})` : 'À relire'}
          help="Derniers produits envoyés par l’extension."
          action={<Link to="/admin/imports" className={buttonClass('outline', 'min-h-11')}>Tous les imports</Link>}
        >
          {data ? (
            data.total === 0 ? (
              <p>Aucun produit à relire. Vos prochains imports apparaîtront ici.</p>
            ) : (
              <RowList flush>
                {data.rows.slice(0, SHOWN).map(({ id, source_url, platform, extracted, requested_by, created_at }) => (
                  <RowCard
                    key={id}
                    to={`/admin/imports/${id}`}
                    title={extracted?.title ?? source_url}
                    image={extracted?.images?.[0]?.url ?? null}
                    lines={[platform, sourcePrice(extracted?.tiers?.[0]), requested_by && `Importé par ${requested_by}`, formatDateTime(created_at)]}
                    alert={(extracted?.images ?? []).length === 0 && 'Photo manquante'}
                  />
                ))}
              </RowList>
            )
          ) : error ? (
            <LoadError error={error} onRetry={refetch} />
          ) : (
            <p role="status">Chargement…</p>
          )}
        </Panel>
        <Panel title="Importer un produit">
          <ol className="flex flex-col gap-gutter-md">
            {steps.map((step, index) => (
              <li key={step} className="flex items-start gap-gutter-sm">
                <span className="flex size-7 shrink-0 items-center justify-center rounded-full bg-primary-navy-container text-label-md font-semibold text-on-primary-navy-container" aria-hidden="true">{index + 1}</span>
                <span className="pt-gutter-xs">{step}</span>
              </li>
            ))}
          </ol>
          <p className="mt-gutter-lg border-t border-border-subtle pt-gutter-md text-body-sm text-light-on-surface-variant">L’extension s’utilise dans Chrome, sur ordinateur.</p>
        </Panel>
      </div>
    </>
  )
}
