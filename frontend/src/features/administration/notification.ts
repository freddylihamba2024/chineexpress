import type { Field } from '@/components/workspace/RecordForm'

export const messageFields: Field[] = [
  { name: 'title', label: 'Titre', required: true, wide: true },
  { name: 'body', label: 'Message', type: 'textarea', required: true },
]
