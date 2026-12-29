import { createPersistentStore } from './persistentStore'

export type DisplayCurrency = 'USD' | 'CDF'

export const currencyStore = createPersistentStore<DisplayCurrency>('ce.currency', (raw) => (raw === 'CDF' ? 'CDF' : 'USD'))
