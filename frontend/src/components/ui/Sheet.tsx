import { X } from 'lucide-react'
import { useLayoutEffect, useRef, type ReactNode } from 'react'

interface SheetProps {
  title: string
  onClose: () => void
  children: ReactNode
  /** Actions toujours visibles en bas. */
  footer?: ReactNode
}

/** Panneau qui monte du bas de l'écran. À afficher seulement quand il est ouvert ; <dialog> gère le focus et Échap. */
export function Sheet({ title, onClose, children, footer }: SheetProps) {
  const dialog = useRef<HTMLDialogElement>(null)

  // Avant le retrait du DOM, pour que le focus revienne au bouton d’origine.
  useLayoutEffect(() => {
    const element = dialog.current
    element?.showModal()
    return () => element?.close()
  }, [])

  return (
    <dialog
      ref={dialog}
      aria-label={title}
      onCancel={(event) => {
        event.preventDefault()
        onClose()
      }}
      // Le contenu couvre tout le panneau : un clic sur le <dialog> lui-même vient du fond.
      onClick={(event) => event.target === event.currentTarget && onClose()}
      className="mx-auto mt-auto mb-0 max-h-[85dvh] w-full max-w-xl overflow-hidden rounded-t-lg bg-pure-white text-dark-text backdrop:bg-dark-text/50 open:flex motion-safe:transition-transform motion-safe:duration-200 motion-safe:starting:open:translate-y-full"
    >
      <div className="flex min-h-0 w-full flex-col">
        <div className="flex items-center justify-between border-b border-border-subtle pl-gutter-lg">
          <h2 className="font-title text-title-lg">{title}</h2>
          <button
            type="button"
            aria-label="Fermer"
            onClick={onClose}
            className="flex size-12 items-center justify-center rounded focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none focus-visible:ring-inset"
          >
            <X className="size-5" aria-hidden="true" />
          </button>
        </div>
        <div className="min-h-0 overflow-y-auto overscroll-contain p-gutter-lg">{children}</div>
        {footer && (
          <div className="flex gap-gutter-md border-t border-border-subtle p-gutter-md pb-[max(12px,env(safe-area-inset-bottom))]">{footer}</div>
        )}
      </div>
    </dialog>
  )
}
