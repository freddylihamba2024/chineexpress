const plain = (text: string) => text.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase()

/** Recherche dans une liste déjà chargée, sans tenir compte des accents ni des majuscules. */
export const matches = (search: string, ...values: (string | null)[]) => values.some((value) => value !== null && plain(value).includes(plain(search.trim())))
