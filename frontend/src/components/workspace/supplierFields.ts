import { labelOptions, supplierTypes } from '@/constants/statuses'
import type { Field, List } from './RecordForm'

export const supplierFields: Field[] = [
  { name: 'name', label: 'Nom', required: true },
  { name: 'supplier_type', label: 'Type', type: 'select', options: labelOptions(supplierTypes) },
  { name: 'city', label: 'Ville' },
  { name: 'profile_url', label: 'Lien du profil', type: 'url' },
  { name: 'notes', label: 'Notes', type: 'textarea' },
]

export const contactColumns = ['contact_name', 'phone', 'email', 'messaging_app', 'messaging_handle']

export const contactList: List = {
  name: 'contacts',
  title: 'Contacts',
  help: 'Le premier est le contact principal.',
  blank: Object.fromEntries(contactColumns.map((name) => [name, ''])),
  add: 'Ajouter un contact',
  fields: [
    { name: 'contact_name', label: 'Nom' },
    { name: 'phone', label: 'Téléphone', type: 'tel' },
    { name: 'email', label: 'E-mail', type: 'email' },
    { name: 'messaging_app', label: 'Messagerie' },
    { name: 'messaging_handle', label: 'Identifiant' },
  ],
}
