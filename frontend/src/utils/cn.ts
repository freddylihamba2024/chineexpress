import { clsx, type ClassValue } from 'clsx'
import { extendTailwindMerge } from 'tailwind-merge'

// Sans cette déclaration, tailwind-merge prendrait « text-title-md » pour une couleur.
const twMerge = extendTailwindMerge({
  extend: {
    theme: {
      text: [
        'display-lg', 'display-lg-mobile', 'headline-lg', 'headline-md', 'headline-sm', 'title-lg', 'title-md',
        'body-lg', 'body-md', 'body-sm', 'label-lg', 'label-md', 'label-sm',
      ],
      spacing: [
        'gutter-xs', 'gutter-sm', 'gutter-md', 'gutter-lg', 'gutter-xl', 'gutter-2xl',
        'section', 'page-margin', 'page-margin-mobile',
      ],
    },
  },
})

export function cn(...inputs: ClassValue[]): string {
  return twMerge(clsx(inputs))
}
