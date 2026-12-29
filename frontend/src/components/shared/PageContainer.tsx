import type { HTMLAttributes } from 'react'
import { cn } from '@/utils/cn'

/** Largeur et marges communes aux pages publiques. */
export function PageContainer({ className, ...props }: HTMLAttributes<HTMLDivElement>) {
  return <div className={cn('mx-auto w-full max-w-7xl px-page-margin-mobile md:px-page-margin', className)} {...props} />
}
