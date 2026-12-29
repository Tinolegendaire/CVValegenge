import { apiClient } from './client';
import type {
  AIProposalItem,
  ApplicationItem,
  AuthResponse,
  CoverLetterItem,
  JobAnalysisItem,
  PaymentHistoryItem,
  PlanPublicItem,
  ResumeDetail,
  ResumeSummary,
  ResumeTemplateItem,
  ResumeVersionItem,
  TranslateResumeResponse,
  UserContext,
  UserSessionItem,
} from '@/types/api';

export const authApi = {
  register: (payload: Record<string, unknown>) =>
    apiClient.post<{ message: string }>('/auth/register', payload),
  verifyEmail: (token: string) =>
    apiClient.post<{ message: string }>('/auth/verify-email', { token }),
  login: (email: string, password: string) =>
    apiClient.post<AuthResponse>('/auth/login', { email, password }),
  refresh: () =>
    apiClient.post<AuthResponse>('/auth/refresh', undefined, { 'X-Requested-With': 'XMLHttpRequest' }),
  logout: () =>
    apiClient.post<{ message: string }>('/auth/logout', undefined, { 'X-Requested-With': 'XMLHttpRequest' }),
  forgotPassword: (email: string) =>
    apiClient.post<{ message: string }>('/auth/forgot-password', { email }),
  resetPassword: (token: string, newPassword: string) =>
    apiClient.post<{ message: string }>('/auth/reset-password', { token, newPassword }),
  me: () => apiClient.get<UserContext>('/auth/me'),
};

export const accountApi = {
  updateProfile: (payload: Record<string, unknown>) =>
    apiClient.put<UserContext['profile']>('/users/me/profile', payload),
  changePassword: (currentPassword: string, newPassword: string) =>
    apiClient.post<{ message: string }>('/users/me/password', { currentPassword, newPassword }),
  listSessions: () => apiClient.get<{ items: UserSessionItem[] }>('/users/me/sessions'),
  revokeSession: (sessionId: string) => apiClient.delete<{ message: string }>(`/users/me/sessions/${sessionId}`),
  exportGdpr: () => apiClient.downloadBlob('/users/me/gdpr-export'),
  deleteAccount: () => apiClient.delete<{ message: string }>('/users/me'),
};

export const templateApi = {
  listPublic: () => apiClient.get<{ items: ResumeTemplateItem[] }>('/templates/public'),
  listForUser: () => apiClient.get<{ currentTier: string; items: ResumeTemplateItem[] }>('/templates'),
};

export const resumeApi = {
  list: () => apiClient.get<{ items: ResumeSummary[] }>('/resumes'),
  get: (id: string) => apiClient.get<ResumeDetail>(`/resumes/${id}`),
  create: (payload: { title: string; targetRole?: string; locale: 'fr' | 'en'; templateCode: string }) =>
    apiClient.post<ResumeDetail>('/resumes', payload),
  update: (id: string, payload: Record<string, unknown>) =>
    apiClient.patch<ResumeDetail>(`/resumes/${id}`, payload),
  syncSections: (id: string, sections: unknown[]) =>
    apiClient.put<ResumeDetail>(`/resumes/${id}/sections`, { sections }),
  syncExperiences: (id: string, items: unknown[]) =>
    apiClient.put<ResumeDetail>(`/resumes/${id}/experiences`, { items }),
  syncEducations: (id: string, items: unknown[]) =>
    apiClient.put<ResumeDetail>(`/resumes/${id}/educations`, { items }),
  syncSkills: (id: string, items: unknown[]) =>
    apiClient.put<ResumeDetail>(`/resumes/${id}/skills`, { items }),
  syncCredentials: (id: string, payload: { certifications?: unknown[]; languages?: unknown[]; projects?: unknown[] }) =>
    apiClient.put<ResumeDetail>(`/resumes/${id}/credentials`, payload),
  duplicate: (id: string) => apiClient.post<ResumeDetail>(`/resumes/${id}/duplicate`),
  translate: (id: string, targetLocale: 'en' | 'fr') =>
    apiClient.post<TranslateResumeResponse>(`/resumes/${id}/translate`, { targetLocale }),
  delete: (id: string) => apiClient.delete<{ message: string }>(`/resumes/${id}`),
  listVersions: (id: string) => apiClient.get<{ items: ResumeVersionItem[] }>(`/resumes/${id}/versions`),
  createVersion: (id: string, label: string) =>
    apiClient.post<ResumeVersionItem>(`/resumes/${id}/versions`, { label }),
  restoreVersion: (id: string, versionId: string) =>
    apiClient.post<ResumeDetail>(`/resumes/${id}/versions/${versionId}/restore`),
  uploadPhoto: (id: string, file: File) => {
    const form = new FormData();
    form.append('photo', file);
    return apiClient.post<{ hasPhoto: boolean; photoUrl: string }>(`/resumes/${id}/photo`, form);
  },
  deletePhoto: (id: string) => apiClient.delete<{ hasPhoto: boolean }>(`/resumes/${id}/photo`),
};

export const exportApi = {
  exportDocument: (resumeId: string, format: 'pdf' | 'docx') =>
    apiClient.downloadBlob('/exports', { resumeId, format }),
  simulateAts: (resumeId: string) =>
    apiClient.get<{
      resumeId: string;
      extractedPlainText: string;
      technicalChecksPassed: boolean;
      structuralIssues: string[];
      disclaimer: string;
    }>(`/exports/ats-simulator/${resumeId}`),
};

export const analysisApi = {
  list: () => apiClient.get<{ items: JobAnalysisItem[] }>('/analyses'),
  create: (payload: { resumeId: string; jobOfferText: string; jobTitle?: string; companyName?: string }) =>
    apiClient.post<JobAnalysisItem>('/analyses', payload),
};

export const aiApi = {
  generateProposals: (payload: {
    resumeId: string;
    mode: string;
    questionnaire?: Record<string, unknown>;
    jobOfferText?: string;
  }) => apiClient.post<{ items: AIProposalItem[] }>('/ai/proposals/generate', payload),
  listProposals: (resumeId: string) =>
    apiClient.get<{ items: AIProposalItem[] }>(`/ai/resumes/${resumeId}/proposals`),
  resolveProposal: (proposalId: string, action: 'ACCEPT' | 'MODIFY' | 'REJECT', modifiedText?: string) =>
    apiClient.patch<AIProposalItem>(`/ai/proposals/${proposalId}/resolve`, { action, modifiedText }),
};

export const careerApi = {
  listApplications: (status?: string) =>
    apiClient.get<{ items: ApplicationItem[] }>(status ? `/applications?status=${encodeURIComponent(status)}` : '/applications'),
  createApplication: (payload: Record<string, unknown>) =>
    apiClient.post<ApplicationItem>('/applications', payload),
  updateApplication: (id: string, payload: Record<string, unknown>) =>
    apiClient.patch<ApplicationItem>(`/applications/${id}`, payload),
  deleteApplication: (id: string) =>
    apiClient.delete<{ message: string }>(`/applications/${id}`),
  listCoverLetters: () => apiClient.get<{ items: CoverLetterItem[] }>('/cover-letters'),
  generateCoverLetter: (payload: Record<string, unknown>) =>
    apiClient.post<CoverLetterItem>('/cover-letters/generate', payload),
  updateCoverLetter: (id: string, payload: Record<string, unknown>) =>
    apiClient.put<CoverLetterItem>(`/cover-letters/${id}`, payload),
  deleteCoverLetter: (id: string) =>
    apiClient.delete<{ message: string }>(`/cover-letters/${id}`),
};

export const billingApi = {
  listPlans: () => apiClient.get<{ items: PlanPublicItem[] }>('/plans'),
  currentSubscription: () => apiClient.get<UserContext['subscription']>('/subscriptions/current'),
  cancelSubscription: () => apiClient.post<{ message: string; endsAt: string | null }>('/subscriptions/cancel'),
  createCheckout: (planCode: 'PRO' | 'PREMIUM', interval: 'monthly' | 'yearly') =>
    apiClient.post<{ checkoutUrl: string; sessionId: string }>('/payments/checkout', { planCode, interval }),
  checkoutStatus: (sessionId: string) =>
    apiClient.get<{ confirmed: boolean; activePlanCode: string; activePlanName: string }>(
      `/payments/checkout-status?session_id=${encodeURIComponent(sessionId)}`
    ),
  paymentHistory: () => apiClient.get<{ items: PaymentHistoryItem[] }>('/payments/history'),
};

export const adminApi = {
  stats: () =>
    apiClient.get<{
      totalUsers: number;
      activeUsers: number;
      totalResumes: number;
      totalAnalyses: number;
      totalRevenueCents: number;
    }>('/admin/stats'),
  listUsers: (q?: string) =>
    apiClient.get<{
      items: Array<{
        id: string;
        email: string;
        fullName: string;
        status: string;
        roles: string[];
        planCode: string;
        createdAt: string;
      }>;
    }>(q ? `/admin/users?q=${encodeURIComponent(q)}` : '/admin/users'),
  suspendUser: (userId: string, reason: string) =>
    apiClient.post<{ status: string }>(`/admin/users/${userId}/suspend`, { reason }),
  reactivateUser: (userId: string) =>
    apiClient.post<{ status: string }>(`/admin/users/${userId}/reactivate`),
  listTemplates: () =>
    apiClient.get<{
      items: Array<{ id: string; code: string; name: string; description: string; requiredTier: string; isActive: boolean }>;
    }>('/admin/templates'),
  updateTemplate: (id: string, payload: Record<string, unknown>) =>
    apiClient.patch<{ message: string }>(`/admin/templates/${id}`, payload),
  listKeywords: () =>
    apiClient.get<{
      items: Array<{ id: string; canonicalName: string; category: string; aliases: string[]; isActive: boolean }>;
    }>('/admin/keywords'),
  createKeyword: (payload: { canonicalName: string; category: string; aliases: string[] }) =>
    apiClient.post<{ id: string; canonicalName: string; category: string; aliases: string[]; isActive: boolean }>(
      '/admin/keywords',
      payload
    ),
  listAuditLogs: () =>
    apiClient.get<{
      items: Array<{
        id: string;
        actorUserId: string | null;
        action: string;
        resourceType: string;
        resourceId: string | null;
        severity: string;
        createdAt: string;
      }>;
    }>('/admin/audit-logs'),
  updatePlan: (code: string, payload: Record<string, unknown>) =>
    apiClient.put<{ message: string }>(`/admin/plans/${code}`, payload),
};
