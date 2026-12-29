/*
 * Fiche produit aliexpress.com. Selon la version de la page, les données sont dans window.runParams ou
 * window._d_c_ ; sinon elles ne sont visibles qu'à l'écran, d'où la lecture des balises.
 */
;(() => {
  const { isObject, text, filled, list, unique, number, field, image, price, visiblePrice, captcha, lire } = window.__chineExpressImport
  if (captcha()) return { etat: 'captcha' }

  const roots = [window.runParams?.data, window._d_c_?.DCData].filter(isObject)
  const donnees = roots.length > 0 ? roots : null
  const all = (selector, root = document) => [...root.querySelectorAll(selector)]

  // Prix le plus bas et le plus haut des variantes, promotion comprise.
  const amounts = (field(donnees, 'skuPriceList', list) ?? [])
    .map((sku) => sku?.skuVal?.skuActivityAmount ?? sku?.skuVal?.skuAmount)
    .filter((amount) => number(amount?.value) > 0)
  const values = amounts.map(({ value }) => number(value))

  return lire({
    plateforme: 'ALIEXPRESS',
    numero: location.pathname.match(/\/item\/(\d+)\.html/)?.[1] ?? null,
    donnees,
    champs: {
      titre: text(field(donnees, 'subject', filled)),
      images: unique((field(donnees, 'imagePathList', list) ?? []).map(image)),
      prix: values.length > 0 ? price(Math.min(...values), Math.max(...values), text(amounts[0].currency)) : [],
      variantes: (field(donnees, 'productSKUPropertyList', list) ?? [])
        .map((property) => ({
          nom: text(property?.skuPropertyName),
          valeurs: (property?.skuPropertyValues ?? [])
            .map((value) => ({ nom: text(value?.propertyValueDisplayName) || text(value?.propertyValueName), image: image(value?.skuPropertyImagePath) }))
            .filter(({ nom }) => nom !== ''),
        }))
        .filter(({ nom, valeurs }) => nom !== '' && valeurs.length > 0),
      caracteristiques: (field(donnees, 'props', (value) => list(value) && filled(value[0]?.attrName)) ?? [])
        .map((row) => ({ nom: text(row?.attrName), valeur: text(row?.attrValue) }))
        .filter(({ nom, valeur }) => nom !== '' && valeur !== ''),
      fournisseur: text(field(donnees, 'storeName', filled)),
    },
    balises: {
      titre: text(document.querySelector('[data-pl="product-title"]')?.textContent),
      prix: visiblePrice('[class*="price-default--current"], [class*="price--currentPrice"], .product-price-value'),
      variantes: all('[class*="sku-item--property"]')
        .map((block) => ({
          nom: text(block.querySelector('[class*="sku-item--title"]')?.textContent).split(':')[0].trim(),
          valeurs: all('[class*="sku-item--skus"] > *', block)
            .map((value) => ({ nom: text(value.title) || text(value.querySelector('img')?.alt) || text(value.textContent), image: image(value.querySelector('img')?.src) }))
            .filter(({ nom }) => nom !== ''),
        }))
        .filter(({ nom, valeurs }) => nom !== '' && valeurs.length > 0),
      caracteristiques: all('[class*="specification--prop"]')
        .map((row) => ({ nom: text(row.querySelector('[class*="specification--title"]')?.textContent), valeur: text(row.querySelector('[class*="specification--desc"]')?.textContent) }))
        .filter(({ nom, valeur }) => nom !== '' && valeur !== ''),
      fournisseur: text(document.querySelector('[class*="store-header--storeName"], [data-pl="store-name"]')?.textContent),
    },
  })
})()
