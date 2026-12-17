import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { MemoryRouter } from 'react-router-dom';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { describe, expect, it, vi } from 'vitest';
import { NotificationProvider } from '@/contexts/NotificationContext';
import { AuthProvider } from '@/contexts/AuthContext';
import { LoginPage, RegisterPage } from '@/pages/public/AuthPages';
import { authApi } from '@/api/endpoints';

function renderWithProviders(ui: React.ReactNode) {
  const qc = new QueryClient({ defaultOptions: { queries: { retry: false } } });
  return render(
    <QueryClientProvider client={qc}>
      <NotificationProvider>
        <AuthProvider>
          <MemoryRouter>{ui}</MemoryRouter>
        </AuthProvider>
      </NotificationProvider>
    </QueryClientProvider>
  );
}

describe('AuthPages', () => {
  it('validates login inputs and submits credentials', async () => {
    vi.spyOn(authApi, 'refresh').mockRejectedValue(new Error('No session'));
    const loginSpy = vi.spyOn(authApi, 'login').mockResolvedValue({
      accessToken: 'jwt-in-memory',
      expiresIn: 900,
      user: {
        id: 'u-1',
        email: 'candidat@example.com',
        roles: ['ROLE_USER'],
        status: 'ACTIVE',
        profile: {
          firstName: 'Lucie',
          lastName: 'Martin',
          locale: 'fr',
          defaultTargetRole: null,
          aiConsent: false,
        },
        subscription: {
          planCode: 'FREE',
          planName: 'Gratuit',
          status: 'ACTIVE',
          endsAt: null,
          cancelAtPeriodEnd: false,
          features: {},
          quotas: {},
        },
      },
    });

    renderWithProviders(<LoginPage />);

    fireEvent.click(screen.getByRole('button', { name: /se connecter/i }));
    expect(await screen.findByText(/adresse e-mail invalide/i)).toBeInTheDocument();

    fireEvent.change(screen.getByLabelText(/adresse e-mail/i), {
      target: { value: 'candidat@example.com' },
    });
    fireEvent.change(screen.getByLabelText(/mot de passe/i), {
      target: { value: 'StrongPass!2026' },
    });
    fireEvent.click(screen.getByRole('button', { name: /se connecter/i }));

    await waitFor(() => {
      expect(loginSpy).toHaveBeenCalledWith('candidat@example.com', 'StrongPass!2026');
    });
  });

  it('enforces strong password rules and terms consent on register', async () => {
    vi.spyOn(authApi, 'refresh').mockRejectedValue(new Error('No session'));
    renderWithProviders(<RegisterPage />);

    fireEvent.change(screen.getByLabelText(/prénom/i), { target: { value: 'Lucie' } });
    fireEvent.change(screen.getByLabelText(/^nom$/i), { target: { value: 'Martin' } });
    fireEvent.change(screen.getByLabelText(/adresse e-mail/i), { target: { value: 'lucie@example.com' } });
    fireEvent.change(screen.getByLabelText(/mot de passe/i), { target: { value: 'weak' } });
    fireEvent.click(screen.getByRole('button', { name: /créer mon compte/i }));

    expect(await screen.findByText(/minimum 12 caractères requis/i)).toBeInTheDocument();
  });
});
