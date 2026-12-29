import { FileText, House, PackageCheck, Ship, ShoppingCart } from 'lucide-react'
import { useRef, useState } from 'react'
import map from '@/assets/carte-import.svg'
import { PauseButton } from './PauseButton'
import './ImportRoute.css'

/* Coordonnées de la carte (640 × 390) : Guangzhou, Kinshasa et les deux trajets. */
const china = { x: 527.7, y: 132.2 }
const drc = { x: 145.5, y: 239.1 }
const airRoute = `M${china.x} ${china.y}Q320 0 ${drc.x} ${drc.y}`
const seaRoute =
  'M528.4 138.4C526.8 143.9 523.3 160.9 518.7 171.6C514.2 182.3 506.3 194.9 501.1 202.8C495.9 210.7 493 219.2 487.5 219.2C482 219.2 475.1 206.2 468 202.8C460.9 199.4 456.3 197.6 444.6 198.9C432.9 200.2 416 200.2 397.8 210.6C379.6 221 354.9 241.2 335.4 261.3C315.9 281.4 300.3 313.9 280.8 331.5C261.3 349.1 239.2 360.4 218.4 366.6C197.6 372.8 172.3 374.5 156 368.6C139.8 362.8 128.1 346.8 120.9 331.5C113.8 316.2 110.9 291.2 113.1 276.9C115.3 262.6 130.4 250.9 133.8 245.7'

/** Durée d'une boucle en millisecondes ; même valeur que dans ImportRoute.css. */
const CYCLE = 20_000

/* « at » : moment de la boucle où l'étape est bien visible. */
const steps = [
  { icon: FileText, at: 0.05, title: 'Votre demande et le devis', text: 'Vous choisissez vos produits, puis vous recevez un prix confirmé. Rien n’est acheté sans votre accord.' },
  { icon: ShoppingCart, at: 0.18, title: 'Achat en Chine', text: 'Nous passons la commande pour vous.' },
  { icon: PackageCheck, at: 0.3, title: 'Préparation', text: 'Vos articles sont préparés pour le transport.' },
  { icon: Ship, at: 0.44, title: 'Avion ou bateau', text: 'L’avion est plus rapide, le bateau convient mieux aux gros volumes. Le transport est calculé à part.' },
  { icon: House, at: 0.88, title: 'Livraison en RDC', text: 'Vous suivez votre commande depuis votre compte jusqu’à la réception.' },
]

function Parcel({ name, x, y }: { name: 'depart' | 'arrivee'; x: number; y: number }) {
  return (
    <g data-anim data-box={name}>
      <rect x={x - 13} y={y - 13} width="26" height="26" rx="4" className="fill-gold-container stroke-primary-navy" strokeWidth="2" />
      <path d={`M${x - 13} ${y - 4}h26M${x} ${y - 13}v9`} className="stroke-primary-navy" strokeWidth="2" />
    </g>
  )
}

/** Le trajet des marchandises de la Chine à la RDC, étape par étape, en boucle avec pause. */
export function ImportRoute() {
  const root = useRef<HTMLDivElement>(null)
  const [paused, setPaused] = useState(false)

  const goTo = (at: number) =>
    root.current?.getAnimations({ subtree: true }).forEach((animation) => {
      // Les transitions de survol ne font pas partie de la boucle.
      if (animation instanceof CSSAnimation) animation.currentTime = at * CYCLE
    })

  return (
    <div ref={root} className="import-route grid gap-gutter-lg lg:grid-cols-[3fr_2fr] lg:gap-gutter-xl" data-paused={paused}>
      <div className="relative flex flex-col justify-center overflow-hidden rounded-lg bg-primary-navy text-on-primary-navy">
        <div className="relative" aria-hidden="true">
          <img src={map} alt="" width={640} height={390} className="block h-auto w-full" />
          <svg viewBox="0 0 640 390" fill="none" className="absolute inset-0 size-full">
            <g strokeWidth="2" strokeDasharray="3 7" strokeLinecap="round" className="stroke-pure-white/50">
              <path d={airRoute} />
              <path d={seaRoute} />
            </g>
            <path data-anim data-trace="bateau" d={seaRoute} pathLength={1} strokeWidth="3" className="stroke-gold-accent" />
            <path data-anim data-trace="avion" d={airRoute} pathLength={1} strokeWidth="3" className="stroke-express-orange" />

            <circle data-anim data-pulse="depart" cx={china.x} cy={china.y} r="38" strokeWidth="3" className="stroke-pure-white" />
            <circle data-anim data-pulse="arrivee" cx={drc.x} cy={drc.y} r="38" strokeWidth="3" className="stroke-pure-white" />
            {[china, drc].map(({ x, y }) => (
              <circle key={x} cx={x} cy={y} r="7" strokeWidth="3" className="fill-pure-white stroke-primary-navy" />
            ))}
            <g data-anim data-box="devis">
              <path d={`M${drc.x - 11} ${drc.y - 14}h15l7 7v21h-22z`} strokeWidth="2" strokeLinejoin="round" className="fill-pure-white stroke-primary-navy" />
              <path d={`M${drc.x - 6} ${drc.y - 2}h12m-12 5h12m-12 5h7`} strokeWidth="2" className="stroke-express-orange" />
            </g>
            <Parcel name="depart" {...china} />
            <Parcel name="arrivee" {...drc} />

            {/* Vus de dessus et tournés vers la droite : ils s'orientent seuls le long du trajet. */}
            <g data-anim data-move="bateau" style={{ offsetPath: `path("${seaRoute}")` }}>
              <path d="M-23-9H10Q19-7 25 0Q19 7 10 9H-23Z" strokeWidth="2" className="fill-pure-white stroke-primary-navy" />
              <path d="M-19-5h7v10h-7zM-3-5h7v10h-7z" className="fill-express-orange" />
              <path d="M-11-5h7v10h-7zM5-5h6v10H5z" className="fill-gold-accent" />
            </g>
            <g data-anim data-move="avion" style={{ offsetPath: `path("${airRoute}")` }}>
              <path
                d="M24 0C24-3 19-4 14-4H6L-6-21H-12L-5-4H-14L-19-10H-23L-20 0L-23 10H-19L-14 4H-5L-12 21H-6L6 4H14C19 4 24 3 24 0Z"
                strokeWidth="2"
                strokeLinejoin="round"
                className="fill-pure-white stroke-primary-navy"
              />
            </g>
          </svg>
          <span className="absolute top-[41%] right-[1%] rounded-full bg-gold-accent px-1.5 sm:px-gutter-sm font-label text-label-md text-on-gold-accent">Chine</span>
          <span className="absolute top-[66%] left-[2%] rounded-full bg-express-orange px-gutter-sm font-label text-label-md text-on-express-orange">RDC</span>
        </div>

        <ul className="flex flex-wrap justify-center gap-x-gutter-xl gap-y-gutter-xs px-gutter-lg pt-gutter-sm pb-gutter-lg text-body-sm">
          <li className="flex items-center gap-gutter-sm">
            <span className="h-[3px] w-6 rounded-full bg-express-orange" aria-hidden="true" />
            Par avion
          </li>
          <li className="flex items-center gap-gutter-sm">
            <span className="h-[3px] w-6 rounded-full bg-gold-accent" aria-hidden="true" />
            Par bateau
          </li>
        </ul>
        <PauseButton paused={paused} onToggle={() => setPaused(!paused)} className="top-0 right-0" />
      </div>

      <ol className="flex flex-col justify-between">
        {steps.map(({ icon: Icon, at, title, text }, index) => (
          <li key={title} className="relative flex gap-gutter-md p-gutter-md">
            <span
              data-anim
              data-current={index + 1}
              className="absolute inset-0 rounded-md border border-border-subtle bg-pure-white"
              aria-hidden="true"
            />
            {index < steps.length - 1 && (
              <span className="absolute top-gutter-md -bottom-gutter-md left-[31px] w-0.5 bg-light-outline-variant" aria-hidden="true">
                <span data-anim data-step={index + 2} className="block h-full bg-express-orange" />
              </span>
            )}
            <span className="relative flex size-10 shrink-0 items-center justify-center rounded-full border border-light-outline-variant bg-pure-white text-primary-navy" aria-hidden="true">
              <Icon className="size-5" />
              <span data-anim data-step={index + 1} className="absolute -inset-px flex items-center justify-center rounded-full bg-express-orange text-on-express-orange">
                <Icon className="size-5" />
              </span>
            </span>
            <div className="relative min-w-0">
              <h3 className="font-title text-title-md text-primary-navy">
                {/* Le bouton couvre toute l'étape ; sans animation, il n'aurait aucun effet. */}
                <button
                  type="button"
                  onClick={() => goTo(at)}
                  className="text-left outline-none after:absolute after:-inset-y-gutter-md after:-right-gutter-md after:-left-16 after:rounded-md hover:underline focus-visible:after:ring-2 focus-visible:after:ring-primary-navy motion-reduce:hidden"
                >
                  {index + 1}. {title}
                </button>
                <span className="hidden motion-reduce:inline">
                  {index + 1}. {title}
                </span>
              </h3>
              <p className="mt-gutter-xs text-body-md text-pretty text-light-on-surface-variant">{text}</p>
            </div>
          </li>
        ))}
      </ol>
    </div>
  )
}
