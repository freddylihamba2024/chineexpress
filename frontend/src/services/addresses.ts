import type { Address, AddressInput } from '@/types/address'
import { get, post, put, remove } from './request'

export const listAddresses = () => get<Address[]>('/me/addresses')
export const addAddress = (input: AddressInput) => post<Address>('/me/addresses', input)
/** L'identifiant change si une commande utilise déjà l'adresse. */
export const updateAddress = (id: number, input: AddressInput) => put<Address>(`/me/addresses/${id}`, input)
export const removeAddress = (id: number) => remove(`/me/addresses/${id}`)
