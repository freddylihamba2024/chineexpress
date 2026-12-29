import { Link } from 'react-router'
import { useQuery } from '@tanstack/react-query'
import { buttonClass } from '@/components/ui/buttonClass'
import { ListPage } from '@/components/workspace/ListPage'
import { RowCard, StatusBadge } from '@/components/workspace/parts'
import { statusOptions } from '@/constants/statuses'
import { useCan } from '@/features/auth/hooks/useCan'
import { formatMoney } from '@/utils/money'
import { listCategories } from '../api/products'
import { StatusActions } from '../components/StatusActions'
import { productStatus } from '../status'
import type { AdminProductRow } from '../types'

export function ProductsPage() {
  const can = useCan()
  const { data: categories = [] } = useQuery({ queryKey: ['catalog', 'categories'], queryFn: listCategories })

  return (
    <ListPage<AdminProductRow>
      title="Produits"
      url="/admin/products"
      search="Nom ou référence"
      filters={[
        { param: 'statut', api: 'status', label: 'Statut', options: statusOptions(productStatus) },
        { param: 'categorie', api: 'category_id', label: 'Catégorie', options: categories.map(({ id, name }) => [String(id), name]) },
      ]}
      actions={can('products.create') && <Link to="/admin/produits/nouveau" className={buttonClass('primary', 'min-h-11')}>Nouveau produit</Link>}
      empty="Aucun produit"
      row={(product) => (
        <RowCard
          key={product.id}
          to={`/admin/produits/${product.id}`}
          title={product.name}
          image={product.image_url}
          lines={[product.category?.name ?? 'Sans catégorie', product.minimum_order_quantity !== null && `min. ${product.minimum_order_quantity}`]}
          end={product.price_from === null ? 'Sur devis' : formatMoney(product.price_from, 'USD')}
          badges={<StatusBadge of={productStatus} value={product.status} />}
        >
          {can('products.validate') && <StatusActions product={product} />}
        </RowCard>
      )}
    />
  )
}
