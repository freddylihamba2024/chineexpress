interface Marketplace {
  name: string
  help: string
  search: (keywords: string) => string
}

const encode = encodeURIComponent

/** Sites lus en détail par l'extension (« SITES » dans extension/fenetre.js). */
export const marketplaces: Marketplace[] = [
  { name: 'Alibaba', help: 'Vente en gros, prix par quantité', search: (keywords) => `https://www.alibaba.com/trade/search?SearchText=${encode(keywords)}` },
  { name: 'AliExpress', help: 'Petites quantités, prix au détail', search: (keywords) => `https://www.aliexpress.com/w/wholesale.html?SearchText=${encode(keywords)}` },
  // Sans « charset », 1688 attend du GBK et lit mal les caractères chinois.
  { name: '1688', help: 'Prix usine en yuans, recherche en chinois', search: (keywords) => `https://s.1688.com/selloffer/offer_search.htm?charset=utf8&keywords=${encode(keywords)}` },
]

export const translateUrl = (keywords: string) => `https://translate.google.com/?sl=auto&tl=zh-CN&op=translate&text=${encode(keywords)}`
