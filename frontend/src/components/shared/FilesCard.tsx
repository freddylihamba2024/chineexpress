import { useMutation } from '@tanstack/react-query'
import { FilePicker } from '@/components/forms/FilePicker'
import { Card } from '@/components/ui/Card'
import { toApiError } from '@/services/apiError'
import type { PrivateFile } from '@/types/api'
import { FileLinks } from './FileLinks'

interface FilesCardProps {
  title: string
  files: PrivateFile[]
  /** Absent : lecture seule. */
  onAttach?: ((file: File) => Promise<unknown>) | undefined
}

export function FilesCard({ title, files, onAttach }: FilesCardProps) {
  const attach = useMutation({ mutationFn: async (file: File) => onAttach?.(file) })
  const error = attach.error && toApiError(attach.error)

  if (files.length === 0 && !onAttach) return null

  return (
    <Card className="flex flex-col gap-gutter-md p-gutter-lg sm:p-gutter-xl">
      <div className="flex flex-wrap items-center justify-between gap-gutter-md">
        <h2 className="font-title text-title-lg text-primary-navy">{title}</h2>
        {onAttach && (
          <FilePicker
            label={attach.isPending ? 'Envoi…' : 'Joindre un fichier'}
            file={null}
            disabled={attach.isPending}
            error={error ? (error.fields.file ?? error.message) : undefined}
            onChange={(file) => file && attach.mutate(file)}
          />
        )}
      </div>
      {files.length === 0 ? <p className="text-light-on-surface-variant">Aucun fichier pour le moment.</p> : <FileLinks files={files} />}
    </Card>
  )
}
