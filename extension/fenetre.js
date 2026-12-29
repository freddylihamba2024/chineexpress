/**
 * Sites lus en détail. Les autres passent par lecteurs/general.js.
 * Pour en ajouter un : une ligne ici et un fichier dans lecteurs/.
 */
const SITES = [
  { nom: 'Alibaba', site: /(^|\.)alibaba\.com$/, page: /^\/product-detail\/.*\d{6,}\.html/, file: 'lecteurs/alibaba.js' },
  { nom: 'AliExpress', site: /(^|\.)aliexpress\.(com|us|ru)$/, page: /^\/item\/\d+\.html/, file: 'lecteurs/aliexpress.js' },
  { nom: '1688', site: /(^|\.)1688\.com$/, page: /^\/offer\/\d+\.html/, file: 'lecteurs/1688.js' },
]

const content = document.getElementById('contenu')
const status = document.getElementById('etat')
const mainButton = document.getElementById('importer')

/** Crée une balise. Le texte de la page n'est jamais interprété comme du HTML. */
function el(tag, props = {}, ...children) {
  const node = Object.assign(document.createElement(tag), props)
  node.append(...children.filter((child) => child !== null && child !== undefined))
  return node
}

function message(title, help) {
  content.replaceChildren(el('p', { className: 'message' }, title, el('br'), el('small', {}, help)))
}

const section = (title, ...children) => el('section', {}, el('h2', {}, title), ...children)
const table = (rows) => el('table', {}, el('tbody', {}, ...rows.map(([name, value]) => el('tr', {}, el('th', { scope: 'row' }, name), el('td', {}, value)))))

function amount({ prix, prixMax, devise, affiche }) {
  if (devise === null) return `${affiche || prix} (devise à vérifier)`
  const format = (value) => new Intl.NumberFormat('fr-FR', { style: 'currency', currency: devise }).format(value)
  return prixMax && prixMax !== prix ? `${format(prix)} – ${format(prixMax)}` : format(prix)
}

function quantity({ min, max }) {
  if (min === null) return 'Prix indicatif'
  return max === null ? `${min} et plus` : `${min} à ${max}`
}

function show(product, name, simple) {
  const { titre, images, prix, minimum, variantes, poids, caracteristiques, fournisseur, numero, site } = product
  const missing = [
    [titre, 'titre'],
    [images.length, 'photos'],
    [prix.length, 'prix'],
    [minimum, 'minimum de commande'],
    [variantes.length, 'variantes'],
    [poids, 'poids'],
    [caracteristiques.length, 'caractéristiques'],
  ]
    .filter(([value]) => !value)
    .map(([, name]) => name)

  content.replaceChildren(
    ...[
      simple && el('section', {}, el('strong', {}, 'Lecture simple : '), 'ce site n’a pas de lecteur dédié. Relisez bien le résultat.'),
      missing.length > 0 && el('section', { className: 'manque' }, el('strong', {}, 'Non trouvé : '), `${missing.join(', ')}.`),
      el(
        'section',
        { className: 'produit' },
        images[0] && el('img', { src: images[0], alt: '' }),
        el('div', {}, el('p', { className: 'titre' }, titre ?? 'Sans titre'), el('p', { className: 'discret' }, numero ? `${name} n° ${numero}` : site, fournisseur ? ` · ${fournisseur}` : '')),
      ),
      images.length > 0 && section(`Photos (${images.length})`, el('div', { className: 'photos' }, ...images.map((src) => el('img', { src, alt: '' })))),
      el('div', { id: 'proposition', hidden: true }),
      section('Prix du fournisseur', prix.length > 0 ? table(prix.map((row) => [quantity(row), amount(row)])) : 'À demander au fournisseur'),
      section('Commande', table([['Minimum', minimum ? `${minimum} pièces` : 'Non indiqué'], ['Poids par pièce', poids ?? 'Non indiqué']])),
      variantes.length > 0 &&
        section('Variantes', ...variantes.flatMap(({ nom, valeurs }) => [el('p', { className: 'discret' }, nom), el('div', { className: 'etiquettes' }, ...valeurs.map((value) => el('span', {}, value.nom)))])),
      caracteristiques.length > 0 &&
        el('section', {}, el('details', {}, el('summary', {}, `Caractéristiques (${caracteristiques.length})`), table(caracteristiques.map(({ nom, valeur }) => [nom, valeur])))),
    ].filter(Boolean),
  )
}

function diagnosticButton(value) {
  document.getElementById('diagnostic').addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(JSON.stringify(value, null, 2))
      status.textContent = 'Diagnostic copié : il ne contient que des noms de champs et le lien.'
    } catch {
      status.textContent = 'La copie a échoué. Réessayez.'
    }
  })
}

/** Le bouton principal change de rôle selon l'étape. */
function next(text, label, action) {
  status.textContent = text
  mainButton.textContent = label
  mainButton.disabled = !action
  mainButton.onclick = action ?? null
}

const openPage = (path) => () => chrome.tabs.create({ url: PLATEFORME + path })

function showPrices({ tiers, margin_percent, cny_rate }) {
  const known = tiers.filter(({ unit_price }) => unit_price !== null)
  const help = tiers.some(({ currency }) => currency === 'CNY') && cny_rate === null ? 'Enregistrez le taux du yuan dans l’administration.' : 'À fixer à la relecture.'
  const box = document.getElementById('proposition')
  box.replaceChildren(
    section(
      `Votre prix de vente (marge ${Number(margin_percent)} %)`,
      known.length > 0
        ? table(known.map(({ min_quantity, unit_price }) => [`Dès ${min_quantity}`, el('span', { className: 'prix' }, amount({ prix: Number(unit_price), devise: 'USD' }))]))
        : help,
    ),
  )
  box.hidden = false
}

async function send(product) {
  next('Import en cours…', 'Importer')
  try {
    const { id } = await appeler('/admin/imports/capture', product)
    next('Importé. Relisez-le avant de l’ajouter au catalogue.', 'Relire et ajouter', openPage(`/admin/imports/${id}`))
  } catch (error) {
    if (error.code === 409) return next(error.message, 'Voir les imports', openPage('/admin/imports'))
    next(error.message, 'Réessayer', () => send(product))
  }
}

async function connect(product) {
  next('Connexion à la plateforme…', 'Importer')
  try {
    const user = await connecter()
    if (!user.permissions.includes('products.create')) return next('Votre compte ne permet pas d’importer des produits.', 'Importer')
    if (!product.title) return next('Sans titre, ce produit ne peut pas être importé.', 'Importer')
    if (product.tiers.length > 0) showPrices(await appeler('/admin/imports/prices', { tiers: product.tiers }))
    next('Rien n’est publié avant votre relecture.', 'Importer', () => send(product))
  } catch (error) {
    if (error.code === 401) return next('Connectez-vous à la plateforme, puis rouvrez cette fenêtre.', 'Se connecter', openPage('/admin/imports'))
    next(error.message, 'Réessayer', () => connect(product))
  }
}

async function start() {
  const [tab] = await chrome.tabs.query({ active: true, currentWindow: true })
  const url = URL.canParse(tab?.url ?? '') ? new URL(tab.url) : null
  if (!url || !/^https?:$/.test(url.protocol)) return message('Ouvrez une fiche produit.', 'Alibaba, AliExpress, 1688 ou un autre fournisseur, puis cliquez de nouveau sur cette icône.')

  const known = SITES.find(({ site }) => site.test(url.hostname))
  if (known && !known.page.test(url.pathname)) return message(`Ouvrez une fiche produit ${known.nom}.`, 'Puis cliquez de nouveau sur cette icône.')

  // MAIN : les données du produit sont dans les variables de la page. Le dernier fichier renvoie le résultat.
  const files = ['lecteurs/commun.js', known?.file ?? 'lecteurs/general.js']
  const [{ result }] = await chrome.scripting.executeScript({ target: { tabId: tab.id }, world: 'MAIN', files })
  if (result?.etat === 'captcha') return message('Le site demande une vérification.', 'Résolvez-la dans la page, puis cliquez de nouveau sur cette icône.')
  if (result?.etat === 'inconnu') return message('Aucun produit reconnu sur cette page.', 'Ouvrez la fiche d’un produit précis, puis réessayez.')
  if (!result) return message('La page n’a pas pu être lue.', 'Attendez la fin du chargement, puis réessayez.')

  const { produit, diagnostic } = result
  const detected = document.getElementById('site')
  detected.textContent = `${known?.nom ?? 'Autre site'} détecté`
  detected.hidden = false
  show(produit, known?.nom, result.simple)
  document.getElementById('actions').hidden = false
  diagnosticButton({ version: chrome.runtime.getManifest().version, lien: produit.lien, ...diagnostic })
  await connect(versApi(produit))
}

start().catch((error) => {
  console.error(error)
  message('La page n’a pas pu être lue.', 'Rechargez la page, puis réessayez.')
})
