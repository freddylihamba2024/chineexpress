import { useMutation } from '@tanstack/react-query'
import { Download } from 'lucide-react'
import { buttonClass } from '@/components/ui/buttonClass'
import { toApiError } from '@/services/apiError'
import { readBlob } from '@/services/request'
import { saveBlob } from '@/utils/download'

interface PdfButtonProps {
  /** Adresse du PDF dans l'API. */
  url: string
  name: string
  children: string
}

/** Télécharge un devis, une facture ou un reçu. */
export function PdfButton({ url, name, children }: PdfButtonProps) {
  const download = useMutation({ mutationFn: async () => saveBlob(await readBlob(url), `${name}.pdf`) })

  return (
    <div className="flex flex-col items-start gap-gutter-xs">
      <button type="button" disabled={download.isPending} onClick={() => download.mutate()} className={buttonClass('outline', 'min-h-11 w-full')}>
        <Download className="size-4 shrink-0" aria-hidden="true" />
        {download.isPending ? 'Préparation…' : children}
      </button>
      {download.error && <p role="alert" className="text-error">{toApiError(download.error).message}</p>}
    </div>
  )
}
