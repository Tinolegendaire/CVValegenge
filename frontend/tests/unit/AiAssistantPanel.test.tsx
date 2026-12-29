import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { describe, expect, it, vi } from 'vitest';
import { NotificationProvider } from '@/contexts/NotificationContext';
import { AiAssistantPanel } from '@/features/editor/AiAssistantPanel';
import { aiApi } from '@/api/endpoints';

describe('AiAssistantPanel', () => {
  it('shows strict truthfulness notice and lets user explicitly accept or reject proposals', async () => {
    vi.spyOn(aiApi, 'listProposals').mockResolvedValue({
      items: [
        {
          id: 'prop-1',
          resumeId: 'res-1',
          targetSection: 'SUMMARY',
          targetEntityId: null,
          originalContent: 'Développeur PHP.',
          proposedContent: 'Développeur Backend PHP/Symfony avec 5 ans d\'expérience en API REST.',
          rationale: 'Formulation claire sans ajout de compétence absente.',
          userModifiedContent: null,
          status: 'PENDING',
        },
      ],
    });
    const resolveSpy = vi.spyOn(aiApi, 'resolveProposal').mockResolvedValue({
      id: 'prop-1',
      resumeId: 'res-1',
      targetSection: 'SUMMARY',
      targetEntityId: null,
      originalContent: 'Développeur PHP.',
      proposedContent: 'Développeur Backend PHP/Symfony avec 5 ans d\'expérience en API REST.',
      rationale: 'Formulation claire sans ajout de compétence absente.',
      userModifiedContent: null,
      status: 'ACCEPTED',
    });

    const qc = new QueryClient({ defaultOptions: { queries: { retry: false } } });

    render(
      <QueryClientProvider client={qc}>
        <NotificationProvider>
          <AiAssistantPanel resumeId="res-1" />
        </NotificationProvider>
      </QueryClientProvider>
    );

    expect(screen.getByText(/règle de véracité stricte/i)).toBeInTheDocument();
    expect(await screen.findByText(/développeur backend php\/symfony/i)).toBeInTheDocument();

    fireEvent.click(screen.getByRole('button', { name: /accepter/i }));

    await waitFor(() => {
      expect(resolveSpy).toHaveBeenCalledWith('prop-1', 'ACCEPT', undefined);
    });
  });
});
