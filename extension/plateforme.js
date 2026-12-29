/*
 * Échanges avec Chine Express RDC. La session est celle déjà ouverte dans Chrome :
 * l'extension ne demande ni ne garde aucun mot de passe, et son jeton disparaît avec la fenêtre.
 */
class Refus extends Error {
  constructor(message, code) {
    super(message)
    this.code = code
  }
}

let jeton = null

async function appeler(chemin, corps) {
  let response
  try {
    response = await fetch(`${PLATEFORME}/api/v1${chemin}`, {
      method: 'POST',
      credentials: 'include',
      // La requête se termine même si la fenêtre se ferme : sinon la session du site serait perdue.
      keepalive: chemin === '/auth/refresh',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...(jeton && { Authorization: `Bearer ${jeton}` }) },
      body: JSON.stringify(corps ?? {}),
    })
  } catch {
    throw new Refus('La plateforme ne répond pas.', 0)
  }

  const body = await response.json().catch(() => null)
  if (!response.ok) throw new Refus(Object.values(body?.error?.fields ?? {})[0] ?? body?.error?.message ?? 'La plateforme ne répond pas.', body?.error ? response.status : 0)
  return body.data
}

/** Ouvre la session et renvoie l'utilisateur. */
async function connecter() {
  const session = await appeler('/auth/refresh')
  jeton = session.access_token
  return session.user
}

/** Prix du fournisseur, du plus petit palier au plus grand. Une fourchette compte pour son prix le plus haut. */
function paliers({ prix, minimum }) {
  return prix
    .map(({ min, prix: low, prixMax, devise }) => ({
      min_quantity: Math.max(1, Math.round(min ?? minimum ?? 1)),
      price: String(Number(Math.max(low, prixMax ?? 0).toFixed(4))),
      currency: /^[A-Z]{3}$/.test(devise ?? '') ? devise : null,
    }))
    .filter(({ price }) => /^\d{1,8}(\.\d+)?$/.test(price) && Number(price) > 0)
    .sort((a, b) => a.min_quantity - b.min_quantity)
    .slice(0, 100)
}

/** Produit lu → format de l'API, dans ses limites de longueur et de nombre. */
function versApi(produit) {
  const cut = (value, length) => (value ? String(value).slice(0, length) : null)
  const address = (url) => (url && url.length <= 1000 ? url : null)
  return {
    source_url: produit.lien,
    title: cut(produit.titre, 500),
    minimum_order_quantity: produit.minimum >= 1 ? Math.round(produit.minimum) : null,
    weight: cut(produit.poids, 60),
    supplier: cut(produit.fournisseur, 200),
    images: produit.images.filter(address).slice(0, 100).map((url) => ({ url })),
    tiers: paliers(produit),
    options: produit.variantes
      .flatMap(({ nom, valeurs }) => valeurs.map((value) => ({ name: cut(nom, 100), value: cut(value.nom, 160), image_url: address(value.image) })))
      .filter(({ name, value }) => name && value)
      .slice(0, 100),
    attributes: produit.caracteristiques
      .map(({ nom, valeur }) => ({ name: cut(nom, 100), value: cut(valeur, 255) }))
      .filter(({ name, value }) => name && value)
      .slice(0, 100),
  }
}
