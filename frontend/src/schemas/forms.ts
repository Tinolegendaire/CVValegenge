import { z } from 'zod';

export const loginSchema = z.object({
  email: z.string().email('Adresse e-mail invalide.'),
  password: z.string().min(1, 'Le mot de passe est requis.'),
});

export const registerSchema = z.object({
  firstName: z.string().min(2, 'Minimum 2 caractères.').max(80),
  lastName: z.string().min(2, 'Minimum 2 caractères.').max(80),
  email: z.string().email('Adresse e-mail invalide.').max(180),
  password: z
    .string()
    .min(12, 'Minimum 12 caractères requis.')
    .regex(
      /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z\d]).+$/,
      'Doit contenir majuscule, minuscule, chiffre et caractère spécial.'
    ),
  locale: z.enum(['fr', 'en']),
  acceptTerms: z.boolean().refine((v) => v === true, {
    message: 'Vous devez accepter les conditions.',
  }),
  aiConsent: z.boolean(),
});

export const profileSchema = z.object({
  firstName: z.string().min(2).max(80),
  lastName: z.string().min(2).max(80),
  locale: z.enum(['fr', 'en']),
  defaultTargetRole: z.string().max(120).nullable().optional(),
  aiConsent: z.boolean(),
});

export const changePasswordSchema = z.object({
  currentPassword: z.string().min(1, 'Mot de passe actuel requis.'),
  newPassword: z
    .string()
    .min(12, 'Minimum 12 caractères.')
    .regex(
      /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z\d]).+$/,
      'Doit contenir majuscule, minuscule, chiffre et caractère spécial.'
    ),
});

export const jobAnalysisSchema = z.object({
  resumeId: z.string().uuid('Sélectionnez un CV valide.'),
  jobTitle: z.string().max(160).optional(),
  companyName: z.string().max(140).optional(),
  jobOfferText: z.string().min(40, 'Collez au moins 40 caractères de l\'offre d\'emploi.'),
});

export const applicationSchema = z.object({
  companyName: z.string().min(1, 'Nom d\'entreprise requis.').max(140),
  jobTitle: z.string().min(1, 'Titre du poste requis.').max(160),
  resumeId: z.string().optional(),
  status: z.enum(['DRAFT', 'APPLIED', 'SCREENING', 'INTERVIEW', 'OFFER', 'REJECTED', 'WITHDRAWN']),
  appliedAt: z.string().optional(),
  interviewAt: z.string().optional(),
  notes: z.string().max(4000).optional(),
});

export type LoginFormValues = z.infer<typeof loginSchema>;
export type RegisterFormValues = z.infer<typeof registerSchema>;
export type ProfileFormValues = z.infer<typeof profileSchema>;
export type ChangePasswordFormValues = z.infer<typeof changePasswordSchema>;
export type JobAnalysisFormValues = z.infer<typeof jobAnalysisSchema>;
export type ApplicationFormValues = z.infer<typeof applicationSchema>;
