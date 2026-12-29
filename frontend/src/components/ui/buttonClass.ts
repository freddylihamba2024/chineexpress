import { cn } from '@/utils/cn'

const variants = {
  primary: 'bg-express-orange text-on-express-orange hover:opacity-90',
  secondary: 'bg-primary-navy text-on-primary-navy hover:bg-primary-navy-hover',
  outline: 'border border-border-subtle bg-pure-white text-primary-navy hover:bg-soft-gray',
  danger: 'border border-error bg-pure-white text-error hover:bg-error-container',
} as const

export type ButtonVariant = keyof typeof variants

/** Même apparence pour un bouton et pour un lien. */
export function buttonClass(variant: ButtonVariant = 'primary', className?: string): string {
  return cn(
    'inline-flex items-center justify-center gap-gutter-sm rounded px-gutter-lg py-gutter-sm font-label text-label-lg',
    'transition focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:ring-offset-2 focus-visible:outline-none',
    'disabled:cursor-not-allowed disabled:opacity-60',
    variants[variant],
    className,
  )
}
