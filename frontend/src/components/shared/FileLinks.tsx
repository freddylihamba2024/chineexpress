import { useMutation } from '@tanstack/react-query'
import { FileText } from 'lucide-react'
import { FormAlert } from '@/components/forms/FormAlert'
import { toApiError } from '@/services/apiError'
import { readFile } from '@/services/request'
import type { PrivateFile } from '@/types/api'
import { saveBlob } from '@/utils/download'

/** Fichiers privés à télécharger. */
export function FileLinks({ files }: { files: PrivateFile[] }) {
  const open = useMutation({ mutationFn: async ({ id, name }: PrivateFile) => saveBlob(await readFile(id), name) })

  if (files.length === 0) return null

  return (
    <div className="w-full">
      {open.error && <FormAlert>{toApiError(open.error).message}</FormAlert>}
      <ul className="flex flex-wrap gap-gutter-sm">
        {files.map((file) => (
          <li key={file.id} className="max-w-full">
            <button
              type="button"
              disabled={open.isPending}
              onClick={() => open.mutate(file)}
              className="flex min-h-11 max-w-full items-center gap-gutter-sm rounded border border-border-subtle bg-soft-gray px-gutter-md py-gutter-xs text-left text-primary-navy hover:underline focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none"
            >
              <FileText className="size-4 shrink-0" aria-hidden="true" />
              <span className="min-w-0 break-all">{file.name}</span>
            </button>
          </li>
        ))}
      </ul>
    </div>
  )
}
