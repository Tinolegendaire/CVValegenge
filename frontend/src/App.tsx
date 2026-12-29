import { useEffect } from 'react';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { BrowserRouter, Link, Route, Routes, useLocation } from 'react-router-dom';
import { AuthProvider } from '@/contexts/AuthContext';
import { NotificationProvider } from '@/contexts/NotificationContext';
import { PublicLayout } from '@/layouts/PublicLayout';
import { DashboardLayout } from '@/layouts/DashboardLayout';
import { AdminRoute, ProtectedRoute } from '@/routes/RouteGuards';
import { HomePage } from '@/pages/public/HomePage';
import {
  ForgotPasswordPage,
  LoginPage,
  RegisterPage,
  ResetPasswordPage,
  VerifyEmailPage,
} from '@/pages/public/AuthPages';
import { LegalPage } from '@/pages/public/LegalPage';
import { DashboardOverviewPage } from '@/pages/app/DashboardOverviewPage';
import { ResumesListPage } from '@/pages/app/ResumesListPage';
import { ResumeEditorPage } from '@/pages/app/ResumeEditorPage';
import { JobAnalysesPage } from '@/pages/app/JobAnalysesPage';
import { ApplicationsPage } from '@/pages/app/ApplicationsPage';
import { CoverLettersPage } from '@/pages/app/CoverLettersPage';
import { BillingPage } from '@/pages/app/BillingPage';
import { BillingReturnPage } from '@/pages/app/BillingReturnPage';
import { ProfilePage, SecuritySettingsPage } from '@/pages/app/AccountPages';
import { AdminDashboardPage } from '@/pages/admin/AdminDashboardPage';

const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      retry: 1,
      refetchOnWindowFocus: false,
      staleTime: 30_000,
    },
  },
});

function ScrollToTop() {
  const { pathname, hash } = useLocation();
  useEffect(() => {
    if (!hash) {
      window.scrollTo(0, 0);
    }
  }, [pathname, hash]);
  return null;
}

function NotFoundPage() {
  return (
    <div className="mx-auto max-w-md px-6 py-12 text-center">
      <h1 className="font-display text-2xl font-bold text-slate-900">Page introuvable</h1>
      <p className="mt-2 text-sm text-slate-600">
        La ressource demandée n'existe pas ou a été déplacée.
      </p>
      <Link
        to="/"
        className="mt-6 inline-flex items-center justify-center rounded-lg bg-blue-800 px-4 py-2 text-sm font-medium text-white hover:bg-blue-900"
      >
        Retour à l'accueil
      </Link>
    </div>
  );
}

export default function App() {
  return (
    <QueryClientProvider client={queryClient}>
      <NotificationProvider>
        <AuthProvider>
          <BrowserRouter>
            <ScrollToTop />
            <Routes>
              <Route element={<PublicLayout />}>
                <Route path="/" element={<HomePage />} />
                <Route path="/login" element={<LoginPage />} />
                <Route path="/register" element={<RegisterPage />} />
                <Route path="/verify-email" element={<VerifyEmailPage />} />
                <Route path="/forgot-password" element={<ForgotPasswordPage />} />
                <Route path="/reset-password" element={<ResetPasswordPage />} />
                <Route path="/legal/:doc" element={<LegalPage />} />
              </Route>

              <Route element={<ProtectedRoute />}>
                <Route element={<DashboardLayout />}>
                  <Route path="/app" element={<DashboardOverviewPage />} />
                  <Route path="/app/resumes" element={<ResumesListPage />} />
                  <Route path="/app/resumes/:id" element={<ResumeEditorPage />} />
                  <Route path="/app/analyses" element={<JobAnalysesPage />} />
                  <Route path="/app/applications" element={<ApplicationsPage />} />
                  <Route path="/app/cover-letters" element={<CoverLettersPage />} />
                  <Route path="/app/billing" element={<BillingPage />} />
                  <Route path="/app/billing/return" element={<BillingReturnPage />} />
                  <Route path="/billing/return" element={<BillingReturnPage />} />
                  <Route path="/app/profile" element={<ProfilePage />} />
                  <Route path="/app/security" element={<SecuritySettingsPage />} />

                  <Route element={<AdminRoute />}>
                    <Route path="/app/admin" element={<AdminDashboardPage />} />
                  </Route>
                </Route>
              </Route>

              <Route path="*" element={<NotFoundPage />} />
            </Routes>
          </BrowserRouter>
        </AuthProvider>
      </NotificationProvider>
    </QueryClientProvider>
  );
}
