import type { DeliveryStatus, ShipmentStatus } from './types'

type Tone = 'success' | 'warning' | 'error' | 'neutral'

export const shipmentStatus: Record<ShipmentStatus, { label: string; tone: Tone }> = {
  preparing: { label: 'En préparation', tone: 'neutral' },
  picked_up: { label: 'Prise en charge', tone: 'neutral' },
  in_transit: { label: 'En transit', tone: 'neutral' },
  customs: { label: 'En douane', tone: 'neutral' },
  arrived: { label: 'Arrivée en RDC', tone: 'neutral' },
  out_for_delivery: { label: 'En livraison', tone: 'neutral' },
  delivered: { label: 'Livrée', tone: 'success' },
  exception: { label: 'Incident', tone: 'error' },
  cancelled: { label: 'Annulée', tone: 'error' },
}

export const deliveryStatus: Record<DeliveryStatus, string> = {
  pending: 'Livraison à planifier',
  scheduled: 'Livraison prévue',
  out_for_delivery: 'En cours de livraison',
  delivered: 'Remise au destinataire',
  failed: 'Livraison non aboutie',
  returned: 'Retournée',
}

export const transportMode: Record<string, string> = { air: 'Aérien', sea: 'Maritime', road: 'Routier', multimodal: 'Multimodal', other: 'Autre' }
