/* Fiche produit alibaba.com : données de window.detailData. */
;(() => {
  const { isObject, text, filled, list, unique, number, search, field, image, price, captcha, lire } = window.__chineExpressImport
  if (captcha()) return { etat: 'captcha' }

  const numero = location.pathname.match(/[_/](\d{6,})\.html/)?.[1] ?? null
  const page = isObject(window.detailData) ? window.detailData : null
  /* Le numéro doit être celui de l'adresse : la page contient aussi des produits recommandés. */
  const product =
    page && search(page, (node) => (text(node.productId) === numero && (filled(node.subject) || list(node.mediaItems)) ? node : undefined))
  if (!product) return lire({ plateforme: 'ALIBABA', numero, donnees: page })

  // « dollarPrice » est en USD même si la page est affichée dans une autre devise.
  const ladder = (field(product, 'productLadderPrices', list) ?? []).filter(isObject).map((row) => {
    const usd = number(row.dollarPrice)
    const max = number(row.max)
    return {
      min: number(row.min),
      max: max > 0 ? max : null,
      prix: usd ?? number(row.price),
      devise: usd === null ? null : 'USD',
      affiche: text(row.formatPrice) || text(row.price),
    }
  }).filter(({ prix }) => prix !== null)
  const range = field(product, 'productRangePrices', isObject)
  const rangePrice = range
    ? price(
        range.dollarPriceRangeLow ?? range.priceRangeLow,
        range.dollarPriceRangeHigh ?? range.priceRangeHigh,
        filled(range.dollarPriceRangeLow) ? 'USD' : null,
        range.priceRangeText ?? range.formatPrice,
      )
    : []

  const properties = ['productKeyIndustryProperties', 'productBasicProperties', 'productOtherProperties'].flatMap((name) => field(product, name, list) ?? [])
  const weight = field(page, 'unitWeight', (value) => number(value) > 0)

  return lire({
    plateforme: 'ALIBABA',
    numero,
    donnees: product,
    champs: {
      titre: text(product.subject),
      images: unique(
        (field(product, 'mediaItems', list) ?? [])
          .filter((item) => item?.type !== 'video')
          .map((item) => image(item?.imageUrl?.big ?? item?.imageUrl?.normal ?? item?.imageUrl)),
      ),
      prix: ladder.length > 0 ? ladder : rangePrice,
      minimum: number(field(product, ['moq', 'minOrderQuantity'], filled)),
      variantes: (field(product, 'skuAttrs', list) ?? [])
        .map((attribute) => ({
          nom: text(attribute?.name),
          valeurs: (attribute?.values ?? [])
            .map((value) => ({ nom: text(value?.name), image: image(value?.largeImage ?? value?.originImage ?? value?.smallImage) }))
            .filter(({ nom }) => nom !== ''),
        }))
        .filter(({ nom, valeurs }) => nom !== '' && valeurs.length > 0),
      poids: weight === undefined ? null : /[a-z]/i.test(text(weight)) ? text(weight) : `${weight} kg`,
      caracteristiques: [...new Map(properties.map((row) => [text(row?.attrName), text(row?.attrValue)]))]
        .filter(([nom, valeur]) => nom !== '' && valeur !== '')
        .map(([nom, valeur]) => ({ nom, valeur })),
      fournisseur: text(field(page, 'companyName', filled)),
    },
  })
})()
