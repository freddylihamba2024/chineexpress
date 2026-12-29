import type { HTMLAttributes } from 'react'
import { cn } from '@/utils/cn'

export function Card({ className, ...props }: HTMLAttributes<HTMLDivElement>) {
  return (
    <div className={cn('rounded-md border border-border-subtle bg-pure-white p-gutter-lg', className)} {...props} />
  )
}
