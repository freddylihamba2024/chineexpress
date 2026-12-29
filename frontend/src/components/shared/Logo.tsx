import { Link } from 'react-router'
import fullInverted from '@/assets/logo-complet-inverse.svg'
import compactInverted from '@/assets/logo-inverse.svg'
import compact from '@/assets/logo.svg'
import { cn } from '@/utils/cn'

interface LogoProps {
  /** Version pour fond marine. */
  inverted?: boolean
  className?: string
}

export function Logo({ inverted = false, className }: LogoProps) {
  return (
    <Link
      to="/"
      aria-label="Chine Express RDC, accueil"
      className={cn('shrink-0 rounded focus-visible:ring-2 focus-visible:ring-express-orange focus-visible:outline-none', className)}
    >
      <img src={inverted ? compactInverted : compact} alt="" width={126} height={48} className="h-12 w-auto" />
    </Link>
  )
}

/** Logo entier avec son slogan, sur fond marine : illisible en petit. */
export function FullLogo({ className }: { className?: string }) {
  return (
    <Link
      to="/"
      aria-label="Chine Express RDC, accueil"
      className={cn('shrink-0 rounded focus-visible:ring-2 focus-visible:ring-express-orange focus-visible:outline-none', className)}
    >
      <img src={fullInverted} alt="" width={256} height={244} />
    </Link>
  )
}
