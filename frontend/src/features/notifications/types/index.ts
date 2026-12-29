export interface Notification {
  id: number
  title: string
  body: string
  target: { type: string; id: number } | null
  read_at: string | null
  created_at: string
}
