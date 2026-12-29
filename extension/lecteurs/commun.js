/*
 * Outils des lecteurs, chargés dans la page juste avant l'un d'eux, au clic seulement.
 * Aucune requête, aucune modification de la page.
 *
 * Chaque lecteur appelle lire() avec ce qu'il a trouvé dans les données de son site. Pour ce qui manque,
 * lire() essaie les données destinées aux moteurs de recherche (JSON-LD), puis les balises visibles.
 */
window.__chineExpressImport = (() => {
  const isObject = (value) => value !== null && typeof value === 'object'
  const text = (value) => (typeof value === 'string' || typeof value === 'number' ? String(value).replace(/\s+/g, ' ').trim() : '')
  const filled = (value) => text(value) !== ''
  const list = (value) => Array.isArray(value) && value.length > 0
  const unique = (values) => [...new Set(values.filter(Boolean))]

  /** « 1,299.00 », « 1 299,00 € » et « 8,000 » : la virgule n'est décimale que devant un ou deux chiffres finaux. */
  const number = (value) => {
    const found = text(value).replace(/(\d) (?=\d{3})/g, '$1').match(/-?\d[\d.,]*/)?.[0].replace(/[.,]+$/, '')
    if (!found) return null
    return Number(/,\d{1,2}$/.test(found) ? found.replace(/\./g, '').replace(',', '.') : found.replace(/,/g, ''))
  }

  /** Premier objet qui convient, du plus proche de la racine au plus profond. */
  const search = (root, accept) => {
    const queue = [root]
    const seen = new Set()
    while (queue.length > 0 && seen.size < 20000) {
      const node = queue.shift()
      if (!isObject(node) || seen.has(node) || node instanceof Node || node === window) continue
      seen.add(node)
      const found = accept(node)
      if (found !== undefined) return found
      queue.push(...Object.values(node))
    }
    return undefined
  }
  /** Premier champ de ce nom dont la valeur convient, ou undefined. */
  const field = (root, names, valid) =>
    [names]
      .flat()
      .map((name) => search(root, (node) => (valid(node[name]) ? node[name] : undefined)))
      .find((value) => value !== undefined)

  /** « //…/photo.jpg_720x720q50.jpg » → adresse complète de la photo d'origine. */
  const image = (value) => {
    if (typeof value !== 'string' || value === '') return null
    try {
      const address = new URL(value.replace(/(\.(?:jpe?g|png|webp))_.*$/i, '$1'), location.href)
      if (!/^https?:$/.test(address.protocol)) return null
      address.protocol = 'https:'
      return address.href
    } catch {
      return null
    }
  }

  const price = (low, high, devise, affiche = '') => {
    const prix = number(low)
    return prix === null || prix <= 0 ? [] : [{ min: null, max: null, prix, prixMax: number(high), devise: devise || null, affiche: text(affiche) }]
  }

  /** Le « $ » seul est laissé à vérifier : plusieurs pays l'utilisent. */
  const currencyOf = (label) => (/US ?\$|\$ ?US|USD/i.test(label) ? 'USD' : /€|EUR/.test(label) ? 'EUR' : /CN¥|CNY|RMB/i.test(label) ? 'CNY' : null)
  const visiblePrice = (selector) => {
    const label = text(document.querySelector(selector)?.textContent)
    return price(label, null, currencyOf(label), label)
  }

  const captcha = () => {
    const blocked = document.querySelector('#nocaptcha, #baxia-punish, iframe[src*="punish"]') !== null || /captcha|验证码拦截/i.test(document.title)
    if (blocked) delete window.__chineExpressImport
    return blocked
  }

  const meta = (...names) => names.map((name) => text(document.querySelector(`meta[property="${name}"], meta[name="${name}"]`)?.content)).find(filled) ?? ''

  const readSeo = () => {
    for (const script of document.querySelectorAll('script[type="application/ld+json"]')) {
      try {
        const found = search(JSON.parse(script.textContent), (node) => ([node['@type']].flat().some((type) => /^(schema:)?Product(Group)?$/.test(type)) ? node : undefined))
        if (found) return found
      } catch {
        // Données mal écrites par le site : on passe au bloc suivant.
      }
    }
    return null
  }
  const seoPrice = (seo) => {
    const offers = [seo?.offers].flat().filter(isObject).flatMap((offer) => (list(offer.offers) && !offer.lowPrice ? offer.offers : [offer]))
    const lows = offers.map((offer) => number(offer.lowPrice ?? offer.price ?? offer.priceSpecification?.price)).filter((value) => value > 0)
    const highs = offers.map((offer) => number(offer.highPrice ?? offer.price)).filter((value) => value > 0)
    if (lows.length === 0) return []
    return price(Math.min(...lows), Math.max(...lows, ...highs), text(offers[0].priceCurrency ?? offers[0].priceSpecification?.priceCurrency))
  }

  /* Noms des champs seulement, jamais leur contenu : de quoi régler un lecteur sans rien divulguer. */
  const shape = (value, depth) => {
    if (Array.isArray(value)) return value.length > 0 ? [shape(value[0], depth)] : []
    if (!isObject(value)) return typeof value
    if (depth === 0) return '…'
    return Object.fromEntries(Object.entries(value).slice(0, 60).map(([key, child]) => [key.slice(0, 40), shape(child, depth - 1)]))
  }

  /**
   * @param {{ plateforme: string, numero: string | null, donnees: unknown, champs?: object, balises?: object, simple?: boolean }} lecture
   *   « champs » vient des données du site, « balises » de ce qui est visible à l'écran.
   */
  const lire = ({ plateforme, numero, donnees, champs = {}, balises = {}, simple = false }) => {
    delete window.__chineExpressImport
    const seo = readSeo()
    const sources = {}
    const empty = (value) => value === null || value === undefined || value === '' || (Array.isArray(value) && value.length === 0)
    const pick = (name, fromSeo, fromTags, none = null) => {
      const found = [['page', champs[name]], ['seo', fromSeo], ['balises', balises[name]], ['balises', fromTags]].find(([, value]) => !empty(value))
      if (!found) return none
      sources[name] = found[0]
      return found[1]
    }

    const images = pick('images', unique([seo?.image].flat().map((item) => image(item?.url ?? item?.contentUrl ?? item))), unique([image(meta('og:image'))]), [])
    const prix = pick('prix', seoPrice(seo), price(meta('product:price:amount', 'og:price:amount'), null, meta('product:price:currency', 'og:price:currency')), [])
    const caracteristiques = pick(
      'caracteristiques',
      [seo?.additionalProperty].flat().filter(isObject).map((row) => ({ nom: text(row.name), valeur: text(row.value) })).filter(({ nom, valeur }) => nom && valeur),
      [],
      [],
    )
    const seoWeight = isObject(seo?.weight) ? text(`${text(seo.weight.value)} ${text(seo.weight.unitText ?? seo.weight.unitCode)}`) : text(seo?.weight)

    return {
      etat: 'lu',
      simple,
      produit: {
        plateforme,
        site: location.hostname.replace(/^www\./, ''),
        numero,
        // Sans numéro de produit, il peut se trouver dans la suite de l'adresse (« ?id=12 »).
        lien: location.origin + location.pathname + (numero ? '' : location.search),
        titre: pick('titre', text(seo?.name), text(document.querySelector('h1')?.textContent) || meta('og:title')),
        images,
        prix,
        minimum: pick('minimum', null, prix[0]?.min),
        variantes: pick('variantes', [], [], []),
        poids: pick('poids', seoWeight, caracteristiques.find(({ nom }) => /weight|poids|毛重|重量/i.test(nom))?.valeur),
        caracteristiques,
        fournisseur: pick('fournisseur', text([seo?.offers].flat()[0]?.seller?.name), ''),
      },
      diagnostic: { plateforme, sources, donneesTrouvees: isObject(donnees), seoTrouve: seo !== null, structure: shape(donnees ?? null, 4) },
    }
  }

  return { isObject, text, filled, list, unique, number, search, field, image, price, visiblePrice, captcha, lire }
})()
