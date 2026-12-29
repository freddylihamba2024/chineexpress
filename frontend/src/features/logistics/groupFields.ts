import type { Field } from '@/components/workspace/RecordForm'
import { labelOptions, transportModes, type Option } from '@/constants/statuses'

const { other: _other, ...modes } = transportModes

export const groupFields = (carriers: Option[]): Field[] => [
  { name: 'transport_mode', label: 'Transport', type: 'select', required: true, options: labelOptions(modes) },
  { name: 'shipping_partner_id', label: 'Transporteur', type: 'select', options: carriers },
  { name: 'closes_at', label: 'Date limite', type: 'date' },
  { name: 'notes', label: 'Notes', type: 'textarea' },
]
