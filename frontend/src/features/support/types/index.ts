export type ConversationStatus = 'open' | 'pending' | 'closed'

export interface Conversation {
  id: number
  subject: string | null
  status: ConversationStatus
  order_id: number | null
  order_number: string | null
  last_message: string | null
  last_sender: Message['sender_type'] | null
  unread: number
  updated_at: string
}

export interface Message {
  id: number
  sender_type: 'customer' | 'staff' | 'system'
  sender_name: string | null
  message: string
  /** « /api/v1/files/12 » */
  attachment_url: string | null
  created_at: string
}

export interface Thread {
  conversation: Conversation
  /** 50 au plus, du plus ancien au plus récent. */
  messages: Message[]
}

export interface StaffConversation extends Conversation {
  customer_id: number
  customer_name: string
  assigned_to: number | null
  assigned_name: string | null
}

export interface StaffThread extends Thread {
  conversation: StaffConversation
}
