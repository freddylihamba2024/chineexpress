const number = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 4 })

/** « 3 colis · 12,5 kg · 0,08 m³ », sans les mesures inconnues. */
export const measures = (item: { package_count?: number; weight_kg: string | null; volume_m3: string | null }) =>
  [item.package_count !== undefined && `${item.package_count} colis`, item.weight_kg && `${number.format(Number(item.weight_kg))} kg`, item.volume_m3 && `${number.format(Number(item.volume_m3))} m³`].filter(Boolean).join(' · ')
