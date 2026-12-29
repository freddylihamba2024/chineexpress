/*
 * Tout autre site : la plupart décrivent leur produit pour Google (JSON-LD) et pour les partages (Open Graph).
 * Les variantes et les prix par quantité n'y figurent presque jamais.
 */
;(() => {
  const { text, unique, image, visiblePrice, captcha, lire } = window.__chineExpressImport
  if (captcha()) return { etat: 'captcha' }

  // Dernier recours : les grandes photos affichées.
  const large = [...document.images].filter((img) => img.naturalWidth >= 300 && img.naturalHeight >= 300 && img.clientWidth >= 200)
  const price = document.querySelector('[itemprop="price"]')
  const result = lire({
    plateforme: 'AUTRE',
    numero: null,
    donnees: null,
    simple: true,
    balises: {
      titre: text(document.querySelector('[itemprop="name"]')?.textContent),
      prix: visiblePrice('[itemprop="price"]:not(meta)').map((row) => ({ ...row, devise: row.devise ?? (text(document.querySelector('[itemprop="priceCurrency"]')?.content) || null) })),
    },
  })

  // Une page sans prix ni données de produit n'est pas une fiche : accueil, article, liste…
  if (!result.diagnostic.seoTrouve && !price && result.produit.prix.length === 0) return { etat: 'inconnu' }
  if (result.produit.images.length < 2) result.produit.images = unique([...result.produit.images, ...large.map((img) => image(img.currentSrc || img.src))]).slice(0, 12)
  return result
})()
