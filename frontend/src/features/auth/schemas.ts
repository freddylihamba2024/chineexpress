import { z } from 'zod'

const required = (message: string) => z.string().trim().min(1, message)
const identifier = required('Indiquez votre e-mail ou votre numéro.')
const email = z.union([z.literal(''), z.email('E-mail invalide.')])
const password = z.string().min(8, 'Au moins 8 caractères.').max(72, '72 caractères maximum.')

export const loginSchema = z.object({
  identifier,
  password: z.string().min(1, 'Indiquez votre mot de passe.'),
})

export const registerSchema = z
  .object({
    account_type: z.enum(['individual', 'business']),
    first_name: required('Indiquez votre prénom.'),
    last_name: required('Indiquez votre nom.'),
    company_name: z.string().trim(),
    phone: required('Indiquez votre numéro.'),
    email,
    password,
  })
  .refine(({ account_type, company_name }) => account_type !== 'business' || company_name !== '', {
    path: ['company_name'],
    message: 'Indiquez le nom de l’entreprise.',
  })

export const forgotSchema = z.object({ identifier })

const code = z.string().trim().regex(/^\d{6}$/, 'Le code contient 6 chiffres.')

export const resetSchema = z.object({ code, password })

export const contactCodeSchema = z.object({ code })

export const identitySchema = z.object({
  first_name: required('Indiquez votre prénom.').max(100, 'Prénom trop long.'),
  last_name: required('Indiquez votre nom.').max(100, 'Nom trop long.'),
  email,
})

export const companySchema = z.object({
  company_name: required('Indiquez le nom de l’entreprise.').max(200, 'Nom trop long.'),
  rccm_number: z.string().trim().max(80, 'Numéro trop long.'),
  tax_number: z.string().trim().max(80, 'Numéro trop long.'),
})

export const changePasswordSchema = z.object({
  current_password: z.string().min(1, 'Indiquez votre mot de passe actuel.'),
  password,
})
