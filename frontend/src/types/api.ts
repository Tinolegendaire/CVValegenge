export type PlanTier = 'FREE' | 'PRO' | 'PREMIUM';

export type AccountStatus = 'PENDING_VERIFICATION' | 'ACTIVE' | 'SUSPENDED' | 'DELETED';

export type SectionType =
  | 'SUMMARY'
  | 'EXPERIENCE'
  | 'EDUCATION'
  | 'SKILL'
  | 'CERTIFICATION'
  | 'LANGUAGE'
  | 'PROJECT'
  | 'ACHIEVEMENT'
  | 'INTEREST';

export type ApplicationStatus =
  | 'DRAFT'
  | 'APPLIED'
  | 'SCREENING'
  | 'INTERVIEW'
  | 'OFFER'
  | 'REJECTED'
  | 'WITHDRAWN';

export interface QuotaMetric {
  used: number;
  limit: number;
}

export interface UserSubscriptionContext {
  planCode: PlanTier;
  planName: string;
  status: string;
  endsAt: string | null;
  cancelAtPeriodEnd: boolean;
  features: Record<string, boolean>;
  quotas: Record<string, QuotaMetric>;
}

export interface UserContext {
  id: string;
  email: string;
  roles: string[];
  status: AccountStatus;
  profile: {
    firstName: string;
    lastName: string;
    locale: 'fr' | 'en';
    defaultTargetRole: string | null;
    aiConsent: boolean;
  };
  subscription: UserSubscriptionContext;
}

export interface AuthResponse {
  accessToken: string;
  expiresIn: number;
  user: UserContext;
}

export interface ResumeTemplateItem {
  id: string;
  code: string;
  name: string;
  description: string;
  requiredTier: PlanTier;
  isAccessible?: boolean;
  allowedColors: string[];
  allowedFonts: string[];
  layoutConfig: Record<string, unknown>;
}

export interface PersonalInformation {
  fullName: string;
  professionalTitle: string;
  email: string;
  phone: string;
  city: string;
  country: string;
  linkedinUrl: string | null;
  portfolioUrl: string | null;
  summary: string;
  hasPhoto: boolean;
  photoUrl: string | null;
}

export interface ResumeSection {
  id: string;
  type: SectionType;
  title: string;
  position: number;
  isVisible: boolean;
  customItems: string[];
}

export interface ExperienceItem {
  id: string;
  jobTitle: string;
  companyName: string;
  location: string;
  startDate: string;
  endDate: string | null;
  isCurrent: boolean;
  description: string;
  achievements: string[];
  position: number;
}

export interface EducationItem {
  id: string;
  degree: string;
  institution: string;
  fieldOfStudy: string;
  startDate: string;
  endDate: string | null;
  isCurrent: boolean;
  description: string;
  position: number;
}

export interface SkillItem {
  id: string;
  name: string;
  category: string;
  level: string;
  position: number;
}

export interface CertificationItem {
  id: string;
  name: string;
  issuer: string;
  issuedAt: string | null;
  expiresAt: string | null;
  credentialId: string | null;
  position: number;
}

export interface LanguageItem {
  id: string;
  name: string;
  proficiency: string;
  position: number;
}

export interface ProjectItem {
  id: string;
  name: string;
  role: string;
  url: string | null;
  startDate: string | null;
  endDate: string | null;
  description: string;
  position: number;
}

export interface ResumeDetail {
  id: string;
  title: string;
  targetRole: string | null;
  locale: 'fr' | 'en';
  accentColor: string;
  fontFamily: string;
  fontSizePt: number;
  currentVersion: number;
  template: {
    id: string;
    code: string;
    name: string;
    requiredTier: PlanTier;
    allowedColors: string[];
    allowedFonts: string[];
  };
  personalInformation: PersonalInformation;
  sections: ResumeSection[];
  experiences: ExperienceItem[];
  educations: EducationItem[];
  skills: SkillItem[];
  certifications: CertificationItem[];
  languages: LanguageItem[];
  projects: ProjectItem[];
  updatedAt: string;
  createdAt: string;
}

export interface TranslateResumeResponse extends ResumeDetail {
  translationMode: 'llm' | 'structured_fallback';
  notice: string;
}

export interface ResumeSummary {
  id: string;
  title: string;
  targetRole: string | null;
  locale: 'fr' | 'en';
  templateCode: string;
  templateName: string;
  currentVersion: number;
  updatedAt: string;
}

export interface ResumeVersionItem {
  id: string;
  versionNumber: number;
  label: string;
  createdAt: string;
}

export interface JobAnalysisItem {
  id: string;
  resumeId: string;
  resumeTitle: string;
  extractedJobTitle: string;
  companyName: string;
  coverageScore: number;
  requiredSkills: {
    technical?: string[];
    soft?: string[];
    certifications?: string[];
    experienceYears?: number | null;
    degrees?: string[];
  };
  preferredSkills: {
    technical?: string[];
  };
  matchedKeywords: string[];
  missingKeywords: string[];
  partialKeywords: string[];
  recommendations: string[];
  scoreExplanation: {
    method: string;
    disclaimer: string;
    requiredMatched: number;
    requiredTotal: number;
    preferredMatched: number;
    preferredTotal: number;
  };
  createdAt: string;
}

export interface AIProposalItem {
  id: string;
  resumeId: string;
  targetSection: 'SUMMARY' | 'EXPERIENCE';
  targetEntityId: string | null;
  originalContent: string;
  proposedContent: string;
  rationale: string;
  userModifiedContent: string | null;
  status: 'PENDING' | 'ACCEPTED' | 'MODIFIED' | 'REJECTED';
}

export interface ApplicationItem {
  id: string;
  companyName: string;
  companyWebsite: string | null;
  resumeId: string | null;
  resumeTitle: string | null;
  jobTitle: string;
  status: ApplicationStatus;
  appliedAt: string | null;
  interviewAt: string | null;
  notes: string;
  history: Array<{ status: string; changedAt: string; note: string }>;
}

export interface CoverLetterItem {
  id: string;
  resumeId: string | null;
  title: string;
  content: string;
  tone: string;
  updatedAt: string;
}

export interface PlanPublicItem {
  id: string;
  code: PlanTier;
  name: string;
  priceMonthlyCents: number;
  priceYearlyCents: number;
  currency: string;
  quotas: Record<string, number>;
  features: Record<string, boolean>;
}

export interface PaymentHistoryItem {
  id: string;
  amountCents: number;
  currency: string;
  status: string;
  paidAt: string;
}

export interface UserSessionItem {
  id: string;
  deviceLabel: string;
  createdAt: string;
  expiresAt: string;
}
