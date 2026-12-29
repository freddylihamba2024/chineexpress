import { Package } from 'lucide-react'
import { useState } from 'react'
import { cn } from '@/utils/cn'
import { mediaUrl } from '@/utils/mediaUrl'

interface ProductImageProps {
  url: string | null
  alt: string
  /** Image visible dès l'ouverture de la page. */
  eager?: boolean
  className?: string
}

export function ProductImage({ url, alt, eager = false, className }: ProductImageProps) {
  const [failedUrl, setFailedUrl] = useState<string | null>(null)

  if (url === null || url === failedUrl) {
    return (
      <span className={cn('flex aspect-square w-full items-center justify-center bg-soft-gray text-light-on-surface-variant', className)}>
        <Package className="size-1/4 max-w-12" aria-hidden="true" />
      </span>
    )
  }

  return (
    <img
      src={mediaUrl(url)}
      alt={alt}
      loading={eager ? 'eager' : 'lazy'}
      decoding="async"
      onError={() => setFailedUrl(url)}
      className={cn('aspect-square w-full bg-soft-gray object-cover', className)}
    />
  )
}
