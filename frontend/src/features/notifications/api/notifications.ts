import { http } from '@/services/http'
import { getPage } from '@/services/request'
import type { Notification } from '../types'

export const listNotifications = (page: number, unreadOnly: boolean) =>
  getPage<Notification>('/me/notifications', { page, ...(unreadOnly && { unread: 1 }) })

export async function markRead(id: number): Promise<void> {
  await http.post(`/me/notifications/${id}/read`)
}

export async function markAllRead(): Promise<void> {
  await http.post('/me/notifications/read-all')
}
