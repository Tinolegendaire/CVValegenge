import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { MemoryRouter, Route, Routes } from 'react-router-dom';
import { describe, expect, it, vi } from 'vitest';
import { AuthProvider } from '@/contexts/AuthContext';
import { NotificationProvider } from '@/contexts/NotificationContext';
import { ResumesListPage } from '@/pages/app/ResumesListPage';
import { authApi, resumeApi, templateApi } from '@/api/endpoints';
import type { TranslateResumeResponse } from '@/types/api';

describe('Direct English CV conversion', () => {
  it('calls translate endpoint with en locale and navigates to the new English copy', async () => {
    vi.spyOn(authApi, 'refresh').mockRejectedValue(new Error('No session'));
    vi.spyOn(templateApi, 'listForUser').mockResolvedValue({ currentTier: 'FREE', items: [] });
    vi.spyOn(resumeApi, 'list').mockResolvedValue({
      items: [
        {
          id: 'res-fr-1',
          title: 'CV Développeuse Symfony',
          targetRole: 'Lead Backend',
          locale: 'fr',
          templateCode: 'ats-modern-clean',
          templateName: 'Moderne Épuré',
          currentVersion: 2,
          updatedAt: '2026-12-19T10:00:00Z',
        },
      ],
    });

    const translatedCopy: TranslateResumeResponse = {
      id: 'res-en-2',
      title: 'CV Développeuse Symfony (EN)',
      targetRole: 'Lead Backend',
      locale: 'en',
      accentColor: '#0F172A',
      fontFamily: 'Calibri',
      fontSizePt: 11,
      currentVersion: 1,
      template: {
        id: 'tpl-1',
        code: 'ats-modern-clean',
        name: 'Moderne Épuré',
        requiredTier: 'FREE',
        allowedColors: ['#0F172A'],
        allowedFonts: ['Calibri'],
      },
      personalInformation: {
        fullName: 'Camille Laurent',
        professionalTitle: 'Senior Backend Developer',
        email: 'camille@example.com',
        phone: '',
        city: 'Lyon',
        country: 'France',
        linkedinUrl: null,
        portfolioUrl: null,
        summary: '',
        hasPhoto: false,
        photoUrl: null,
      },
      sections: [],
      experiences: [],
      educations: [],
      skills: [],
      certifications: [],
      languages: [],
      projects: [],
      updatedAt: '2026-12-20T10:00:00Z',
      createdAt: '2026-12-20T10:00:00Z',
      translationMode: 'structured_fallback',
      notice: 'Copie structurée en anglais créée.',
    };

    const translateSpy = vi.spyOn(resumeApi, 'translate').mockResolvedValue(translatedCopy);
    const qc = new QueryClient({ defaultOptions: { queries: { retry: false } } });

    render(
      <QueryClientProvider client={qc}>
        <NotificationProvider>
          <AuthProvider>
            <MemoryRouter initialEntries={['/app/resumes']}>
              <Routes>
                <Route path="/app/resumes" element={<ResumesListPage />} />
                <Route path="/app/resumes/:id" element={<div>Editor opened for res-en-2</div>} />
              </Routes>
            </MemoryRouter>
          </AuthProvider>
        </NotificationProvider>
      </QueryClientProvider>
    );

    const convertBtn = await screen.findByRole('button', { name: '→ EN' });
    fireEvent.click(convertBtn);

    await waitFor(() => {
      expect(translateSpy).toHaveBeenCalledWith('res-fr-1', 'en');
    });
    expect(await screen.findByText('Editor opened for res-en-2')).toBeInTheDocument();
  });
});
