import { ProductImage } from '@/components/shared/ProductImage'
import { Panel } from '@/components/workspace/parts'
import type { InquiryItem } from '../types/staff'

export function InquiryItems({ items, message }: { items: InquiryItem[]; message?: string | null }) {
  return (
    <Panel title="Articles demandés">
      <ul className="flex flex-col gap-gutter-md">
        {items.map((item) => (
          <li key={item.id} className="flex gap-gutter-lg rounded-md border border-border-subtle p-gutter-md">
            <div className="w-16 shrink-0 sm:w-24"><ProductImage url={item.image_url} alt="" className="rounded" /></div>
            <div className="min-w-0 flex-1 break-words">
              <div className="flex flex-wrap justify-between gap-x-gutter-md">
                <p className="min-w-0 font-title text-title-md text-primary-navy">{item.product_name}</p>
                <p className="font-label text-label-lg text-primary-navy tabular-nums">Quantité : {item.quantity}</p>
              </div>
              {item.specifications && <p className="text-light-on-surface-variant">{Object.entries(item.specifications).map(([name, value]) => `${name} : ${value}`).join(' · ')}</p>}
              {item.note && <p className="whitespace-pre-line">Note du client : {item.note}</p>}
              {item.reference_url && <a href={item.reference_url} target="_blank" rel="noreferrer" className="line-clamp-1 break-all text-express-orange-text underline">{item.reference_url}</a>}
            </div>
          </li>
        ))}
      </ul>
      {message && <p className="mt-gutter-md rounded-md bg-soft-gray p-gutter-md break-words whitespace-pre-line">{message}</p>}
    </Panel>
  )
}
