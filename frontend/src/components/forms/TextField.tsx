import { useId, type InputHTMLAttributes, type ReactNode, type Ref } from 'react'
import { cn } from '@/utils/cn'

interface TextFieldProps extends InputHTMLAttributes<HTMLInputElement> {
  label: string
  error?: string | undefined
  hint?: string
  /** Élément aligné à droite du libellé, par exemple un lien. */
  aside?: ReactNode
  ref?: Ref<HTMLInputElement>
}

export function TextField({ label, error, hint, aside, className, ...props }: TextFieldProps) {
  const id = useId()
  const messageId = `${id}-message`
  const message = error ?? hint

  return (
    <div>
      <div className="mb-gutter-xs flex justify-between gap-gutter-sm">
        <label htmlFor={id} className="font-label text-label-md text-dark-text">
          {label}
        </label>
        {aside}
      </div>
      <input
        id={id}
        aria-invalid={error ? true : undefined}
        aria-describedby={message ? messageId : undefined}
        className={cn(
          'min-h-11 w-full rounded border bg-pure-white px-gutter-md text-body-lg text-dark-text md:text-body-md',
          'placeholder:text-secondary-text focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none',
          error ? 'border-error' : 'border-border-subtle',
          className,
        )}
        {...props}
      />
      {message && (
        <p id={messageId} className={cn('mt-gutter-xs text-body-sm', error ? 'text-error' : 'text-secondary-text')}>
          {message}
        </p>
      )}
    </div>
  )
}
