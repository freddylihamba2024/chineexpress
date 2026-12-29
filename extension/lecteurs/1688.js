/* Fiche produit 1688.com, en chinois et en yuans : données de window.context ou de window.__INIT_DATA. */
;(() => {
  const { isObject, text, filled, list, unique, number, search, field, image, price, captcha, lire } = window.__chineExpressImport
  if (captcha()) return { etat: 'captcha' }

  const numero = location.pathname.match(/\/offer\/(\d+)\.html/)?.[1] ?? null
  /* Données d'une fiche ouverte juste avant : écartées si leur numéro n'est pas celui de l'adresse. */
  const donnees =
    [window.context?.result, window.__INIT_DATA, window.__INITIAL_DATA__].find(
      (root) => isObject(root) && search(root, (node) => (text(node.offerId) === numero ? true : undefined)),
    ) ?? null

  const rows = (field(donnees, ['currentPrices', 'skuRangePrices', 'offerPriceRanges'], (value) => list(value) && filled(value[0]?.price)) ?? [])
    .map((row) => ({ min: number(row.beginAmount), prix: number(row.price) }))
    .filter(({ prix }) => prix > 0)
  // Le prix va jusqu'au début du palier suivant.
  const tiers = rows.map(({ min, prix }, index) => {
    const next = rows[index + 1]?.min
    return { min, max: next > min ? next - 1 : null, prix, devise: 'CNY', affiche: `${prix} ¥` }
  })
  const scale = text(field(donnees, 'skuPriceScale', filled)).split('-')
  const weight = field(donnees, 'unitWeight', (value) => number(value) > 0)

  return lire({
    plateforme: '1688',
    numero,
    donnees,
    champs: {
      titre: text(field(donnees, ['offerTitle', 'subject'], filled)),
      images: unique(
        (
          field(donnees, ['offerImgList', 'imageList', 'images', 'mainImage'], (value) => list(value) && (typeof value[0] === 'string' || filled(value[0]?.fullPathImageURI))) ?? []
        ).map((item) => image(item?.fullPathImageURI ?? item)),
      ),
      prix: tiers.length > 0 ? tiers : price(scale[0], scale[1], 'CNY'),
      minimum: number(field(donnees, ['beginNum', 'beginAmount'], (value) => number(value) > 0)),
      variantes: (field(donnees, 'skuProps', list) ?? [])
        .map((property) => ({
          nom: text(property?.prop),
          valeurs: (Array.isArray(property?.value) ? property.value : [])
            .map((value) => ({ nom: text(value?.name), image: image(value?.imageUrl) }))
            .filter(({ nom }) => nom !== ''),
        }))
        .filter(({ nom, valeurs }) => nom !== '' && valeurs.length > 0),
      poids: weight === undefined ? null : `${number(weight)} kg`,
      caracteristiques: (field(donnees, 'featureAttributes', list) ?? [])
        .map((row) => ({ nom: text(row?.name), valeur: text(row?.value) || [row?.values].flat().map(text).filter(Boolean).join(', ') }))
        .filter(({ nom, valeur }) => nom !== '' && valeur !== ''),
      fournisseur: text(field(donnees, 'companyName', filled)),
    },
  })
})()
