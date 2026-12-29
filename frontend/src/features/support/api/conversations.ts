import { get, getPage, postForm } from '@/services/request'
import type { Conversation, Thread } from '../types'

const MINE = '/me/conversations'

export const listConversations = (page: number) => getPage<Conversation>(MINE, { page })

/** Fil actualisé toutes les 20 secondes, seulement quand l'onglet est visible. */
export const threadQuery = <T extends Thread>(api: string, id: number) => ({
  queryKey: [`${api}/${id}`],
  queryFn: () => get<T>(`${api}/${id}`),
  refetchInterval: ({ state }: { state: { error: unknown } }) => (state.error ? (false as const) : 20_000),
})

export const openConversation = (input: { subject: string; message: string; order_id: string }, file: File | null) => postForm<Thread>(MINE, input, file)
