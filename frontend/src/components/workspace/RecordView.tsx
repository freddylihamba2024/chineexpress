import { useQuery } from '@tanstack/react-query'
import type { ReactNode } from 'react'
import { PageState } from '@/components/shared/PageState'
import { usePageMeta } from '@/hooks/usePageMeta'
import { get } from '@/services/request'

interface RecordViewProps<Item> {
  url: string
  title: (item: Item) => string
  back: { to: string; label: string }
  children: (item: Item) => ReactNode
}

/** Charge un dossier puis l'affiche. */
export function RecordView<Item>({ url, title, back, children }: RecordViewProps<Item>) {
  const { data, error, refetch } = useQuery({ queryKey: [url], queryFn: () => get<Item>(url) })
  usePageMeta({ title: data ? title(data) : back.label, noindex: true })

  if (!data) return <PageState error={error} onRetry={refetch} back={back} />

  return <>{children(data)}</>
}
