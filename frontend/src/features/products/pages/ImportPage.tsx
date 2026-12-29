import { useQuery } from '@tanstack/react-query'
import { ExternalLink } from 'lucide-react'
import { Link, useParams } from 'react-router'
import { Notice } from '@/components/shared/Notice'
import { PageState } from '@/components/shared/PageState'
import { Badge } from '@/components/ui/Badge'
import { buttonClass } from '@/components/ui/buttonClass'
import { PageHead } from '@/components/workspace/parts'
import { useSession } from '@/features/auth/hooks/useSession'
import { usePageMeta } from '@/hooks/usePageMeta'
import { formatDateTime } from '@/utils/date'
import { getImport, listCategories, suggestPrices } from '../api/products'
import { ImportReview } from '../components/ImportReview'
import { importStatus } from '../status'

export function ImportPage() {
  usePageMeta({ title: 'Relire un import', noindex: true })
  const id = Number(useParams().id)
  const { data: user } = useSession()
  // Une mise à jour en arrière-plan effacerait les corrections en cours.
  const { data, error, refetch } = useQuery({
    queryKey: ['admin', 'imports', id],
    queryFn: async () => {
      const [job, categories] = await Promise.all([getImport(id), listCategories()])
      return { job, categories, pricing: await suggestPrices(job.extracted?.tiers ?? [], undefined, job.extracted?.category_id ? String(job.extracted.category_id) : undefined) }
    },
    refetchOnWindowFocus: false,
    refetchOnReconnect: false,
    gcTime: 0,
  })

  if (!data) return <PageState error={error} onRetry={refetch} back={{ to: '/admin/imports', label: 'Tous les imports' }} />

  const { job, categories, pricing } = data

  return (
    <>
      <PageHead
        title={`Relire l’import n° ${job.id}`}
        back={{ to: '/admin/imports', label: 'Imports' }}
        badge={<Badge tone={importStatus[job.status].tone}>{importStatus[job.status].label}</Badge>}
        meta={
          <>
            {[job.platform, job.extracted?.supplier, formatDateTime(job.created_at), job.requested_by].filter(Boolean).join(' · ')}
            {' · '}
            <a href={job.source_url} target="_blank" rel="noreferrer" className="inline-flex items-center gap-gutter-xs text-express-orange-text hover:underline">
              Page du fournisseur
              <ExternalLink className="size-4" aria-hidden="true" />
            </a>
          </>
        }
      />
      {job.status === 'needs_review' ? (
        <ImportReview key={job.id} job={job} suggested={pricing} categories={categories} canPublish={user?.permissions.includes('products.validate') ?? false} />
      ) : (
        <Notice title={`Import déjà traité : ${importStatus[job.status].label.toLowerCase()}`}>
          <Link to="/admin/imports" className={buttonClass('secondary')}>Tous les imports</Link>
        </Notice>
      )}
    </>
  )
}
