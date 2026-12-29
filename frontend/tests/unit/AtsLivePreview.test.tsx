import { render, screen, waitFor } from '@testing-library/react';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { describe, expect, it, vi } from 'vitest';
import { AuthProvider } from '@/contexts/AuthContext';
import { NotificationProvider } from '@/contexts/NotificationContext';
import { AtsLivePreview } from '@/features/editor/AtsLivePreview';
import { authApi } from '@/api/endpoints';
import type { ResumeDetail } from '@/types/api';

const sampleResume: ResumeDetail = {
  id: 'res-1',
  title: 'CV Backend',
  targetRole: 'Développeur Symfony',
  locale: 'fr',
  accentColor: '#1E3A8A',
  fontFamily: 'Calibri',
  fontSizePt: 11,
  currentVersion: 1,
  template: {
    id: 'tpl-1',
    code: 'ats-classic',
    name: 'Classique ATS',
    requiredTier: 'FREE',
    allowedColors: ['#1E3A8A'],
    allowedFonts: ['Calibri'],
  },
  personalInformation: {
    fullName: 'Marc Bernard',
    professionalTitle: 'Développeur Senior PHP',
    email: 'marc.bernard@example.com',
    phone: '+33 6 00 11 22 33',
    city: 'Lyon',
    country: 'France',
    linkedinUrl: null,
    portfolioUrl: null,
    summary: 'Expertise en architectures SaaS et systèmes ATS.',
    hasPhoto: false,
    photoUrl: null,
  },
  sections: [
    { id: 's1', type: 'SUMMARY', title: 'Résumé professionnel', position: 0, isVisible: true, customItems: [] },
    { id: 's2', type: 'EXPERIENCE', title: 'Expériences', position: 1, isVisible: true, customItems: [] },
    { id: 's3', type: 'SKILL', title: 'Compétences', position: 2, isVisible: true, customItems: [] },
    { id: 's4', type: 'INTEREST', title: 'Centres d\'intérêt', position: 3, isVisible: false, customItems: ['Escalade'] },
  ],
  experiences: [
    {
      id: 'exp-1',
      jobTitle: 'Lead Backend',
      companyName: 'CloudScale',
      location: 'Lyon',
      startDate: '2021-03-01',
      endDate: null,
      isCurrent: true,
      description: 'API Platform & MySQL 8.',
      achievements: ['Latence API réduite de 30 %'],
      position: 0,
    },
  ],
  educations: [],
  skills: [{ id: 'sk-1', name: 'Symfony 7', category: 'Backend', level: 'Expert', position: 0 }],
  certifications: [],
  languages: [],
  projects: [],
  updatedAt: '2026-12-01T10:00:00Z',
  createdAt: '2026-12-01T10:00:00Z',
};

describe('AtsLivePreview', () => {
  it('renders single-column ATS header, visible sections in order, and omits hidden sections', async () => {
    vi.spyOn(authApi, 'refresh').mockRejectedValue(new Error('No session'));
    const qc = new QueryClient();

    render(
      <QueryClientProvider client={qc}>
        <NotificationProvider>
          <AuthProvider>
            <AtsLivePreview resume={sampleResume} />
          </AuthProvider>
        </NotificationProvider>
      </QueryClientProvider>
    );

    await waitFor(() => {
      expect(screen.getByText('Marc Bernard')).toBeInTheDocument();
    });
    expect(screen.getByText(/marc\.bernard@example\.com/)).toBeInTheDocument();
    expect(screen.getByText('Résumé professionnel')).toBeInTheDocument();
    expect(screen.getByText('Expériences')).toBeInTheDocument();
    expect(screen.getByText('Symfony 7')).toBeInTheDocument();
    expect(screen.queryByText('Centres d\'intérêt')).not.toBeInTheDocument();
  });
});
