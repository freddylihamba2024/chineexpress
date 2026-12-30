import { ChevronLeft, ChevronRight, Maximize2, X } from 'lucide-react'
import { useImperativeHandle, useRef, useState, type Ref } from 'react'
import { ProductImage } from '@/components/shared/ProductImage'
import { cn } from '@/utils/cn'
import type { Product } from '../types'

const round =
  'flex size-11 items-center justify-center rounded-full border border-border-subtle bg-pure-white text-primary-navy hover:bg-primary-navy-container focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none'

function Arrows({ onStep, className }: { onStep: (step: number) => void; className?: string }) {
  return (
    <>
      <button type="button" aria-label="Photo précédente" onClick={() => onStep(-1)} className={cn(round, 'absolute top-1/2 left-3 -translate-y-1/2', className)}>
        <ChevronLeft className="size-5" aria-hidden="true" />
      </button>
      <button type="button" aria-label="Photo suivante" onClick={() => onStep(1)} className={cn(round, 'absolute top-1/2 right-3 -translate-y-1/2', className)}>
        <ChevronRight className="size-5" aria-hidden="true" />
      </button>
    </>
  )
}

export interface GalleryHandle {
  /** Montre la photo de la variante choisie. */
  showImage: (id: number) => void
}

/** Photos à faire glisser sur mobile, avec miniatures et flèches sur ordinateur. */
export function ProductGallery({ product, ref }: { product: Product; ref?: Ref<GalleryHandle> }) {
  const images = product.images.toSorted((a, b) => Number(b.is_primary) - Number(a.is_primary))
  const [selected, setSelected] = useState(0)
  const track = useRef<HTMLDivElement>(null)
  const dialog = useRef<HTMLDialogElement>(null)
  const several = images.length > 1
  const image = images[selected]

  function show(index: number) {
    setSelected(index)
    const element = track.current
    if (element) element.scrollLeft = index * element.clientWidth
  }

  useImperativeHandle(ref, () => ({
    showImage(id) {
      const index = images.findIndex((item) => item.id === id)
      if (index >= 0) show(index)
    },
  }))

  const step = (by: number) => show((selected + by + images.length) % images.length)

  if (!image) return <ProductImage url={null} alt={product.name} className="rounded-md border border-border-subtle bg-pure-white" />

  return (
    <div className="flex min-w-0 items-start gap-gutter-md">
      {several && (
        <ul className="hidden max-h-[32rem] shrink-0 flex-col gap-gutter-sm overflow-y-auto md:flex">
          {images.map(({ id, url }, index) => (
            <li key={id}>
              <button
                type="button"
                aria-label={`Photo ${index + 1}`}
                aria-pressed={index === selected}
                onClick={() => show(index)}
                className={cn(
                  'block size-16 overflow-hidden rounded-md border-2 border-border-subtle bg-pure-white p-gutter-xs hover:border-primary-navy focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none focus-visible:ring-inset',
                  index === selected && 'border-express-orange',
                )}
              >
                <ProductImage url={url} alt="" className="bg-pure-white object-contain" />
              </button>
            </li>
          ))}
        </ul>
      )}

      <div className="relative min-w-0 flex-1 overflow-hidden rounded-md border border-border-subtle bg-pure-white">
        <div
          ref={track}
          onScroll={({ currentTarget }) => {
            if (currentTarget.clientWidth > 0) setSelected(Math.min(images.length - 1, Math.round(currentTarget.scrollLeft / currentTarget.clientWidth)))
          }}
          className="flex snap-x snap-mandatory overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
        >
          {images.map(({ id, url, alt_text }, index) => (
            <div key={id} className="w-full shrink-0 snap-center p-gutter-lg">
              <ProductImage url={url} alt={alt_text ?? product.name} eager={index === 0} className="bg-pure-white object-contain" />
            </div>
          ))}
        </div>
        {several && (
          <>
            <Arrows onStep={step} className="hidden md:flex" />
            <span className="absolute bottom-3 left-3 rounded-full border border-border-subtle bg-pure-white px-gutter-md py-gutter-xs text-body-sm font-semibold tabular-nums">
              <span className="sr-only">Photo </span>
              {selected + 1} / {images.length}
            </span>
          </>
        )}
        <button type="button" aria-label="Agrandir la photo" onClick={() => dialog.current?.showModal()} className={cn(round, 'absolute right-3 bottom-3')}>
          <Maximize2 className="size-5" aria-hidden="true" />
        </button>
      </div>

      <dialog
        ref={dialog}
        aria-label={`Photos : ${product.name}`}
        onClick={({ target, currentTarget }) => {
          if (target === currentTarget) currentTarget.close()
        }}
        onKeyDown={({ key }) => {
          if (several && key === 'ArrowLeft') step(-1)
          if (several && key === 'ArrowRight') step(1)
        }}
        className="m-auto w-[min(94vw,88dvh)] max-w-none overflow-hidden rounded-md bg-pure-white backdrop:bg-dark-text/80"
      >
        <ProductImage url={image.url} alt={image.alt_text ?? product.name} className="bg-pure-white object-contain" />
        {several && <Arrows onStep={step} />}
        <button type="button" aria-label="Fermer" onClick={() => dialog.current?.close()} className={cn(round, 'absolute top-3 right-3')}>
          <X className="size-5" aria-hidden="true" />
        </button>
      </dialog>
    </div>
  )
}
