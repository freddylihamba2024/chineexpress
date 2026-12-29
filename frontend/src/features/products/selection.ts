/** Au-delà, la page de publication serait trop longue à relire. */
export const MAX_SELECTED = 50

export const publishUrl = (ids: number[]) => `/admin/imports/publier?produits=${ids.slice(0, MAX_SELECTED).join('-')}`

export const readSelection = (text: string | null): number[] =>
  [...new Set((text ?? '').split('-').filter((id) => /^[1-9]\d{0,9}$/.test(id)).map(Number))].slice(0, MAX_SELECTED)
