import { Outlet, Link } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { useAuth } from '@/contexts/AuthContext';

export function PublicLayout() {
  const { t, i18n } = useTranslation();
  const { isAuthenticated } = useAuth();

  const toggleLocale = () => {
    const next = i18n.language === 'en' ? 'fr' : 'en';
    void i18n.changeLanguage(next);
    window.localStorage.setItem('profilats_locale', next);
  };

  return (
    <div className="min-h-screen flex flex-col bg-slate-50 text-slate-900">
      <header className="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur-sm">
        <div className="flex w-full items-center justify-between gap-6 px-4 py-2.5 sm:px-6 lg:px-8">
          <Link
            to="/"
            className="font-display text-lg font-bold tracking-tight text-slate-900 whitespace-nowrap shrink-0"
          >
            {t('common.brand')}
          </Link>

          <nav aria-label="Navigation principale" className="hidden md:flex items-center gap-6 text-sm font-medium text-slate-600">
            <a href="/#features" className="hover:text-slate-900 hover:underline underline-offset-4 whitespace-nowrap shrink-0">
              {t('nav.features')}
            </a>
            <a href="/#templates" className="hover:text-slate-900 hover:underline underline-offset-4 whitespace-nowrap shrink-0">
              {t('nav.templates')}
            </a>
            <a href="/#pricing" className="hover:text-slate-900 hover:underline underline-offset-4 whitespace-nowrap shrink-0">
              {t('nav.pricing')}
            </a>
            <a href="/#faq" className="hover:text-slate-900 hover:underline underline-offset-4 whitespace-nowrap shrink-0">
              {t('nav.faq')}
            </a>
            {!isAuthenticated && (
              <Link to="/login" className="hover:text-slate-900 hover:underline underline-offset-4 whitespace-nowrap shrink-0">
                {t('common.login')}
              </Link>
            )}
          </nav>

          <div className="flex items-center gap-3 shrink-0">
            {!isAuthenticated && (
              <Link
                to="/login"
                className="text-xs font-medium text-slate-700 hover:text-slate-900 whitespace-nowrap shrink-0 md:hidden"
              >
                {t('common.login')}
              </Link>
            )}
            <Link
              to={isAuthenticated ? '/app' : '/register'}
              className="inline-flex items-center justify-center rounded-lg bg-blue-800 px-4 py-2 text-xs font-medium text-white hover:bg-blue-900 whitespace-nowrap shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
            >
              {isAuthenticated ? t('nav.dashboard') : t('common.register')}
            </Link>
          </div>
        </div>
      </header>

      <main className="flex-1">
        <Outlet />
      </main>

      <footer className="border-t border-slate-200 bg-white py-4">
        <div className="flex w-full flex-col gap-3 px-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
          <div>
            <p className="font-display text-sm font-semibold text-slate-900">ProfilATS</p>
            <p className="mt-0.5 text-xs text-slate-500">
              Plateforme d'édition et d'analyse de CV compatibles ATS · Conforme RGPD
            </p>
          </div>
          <div className="flex flex-wrap items-center gap-6 text-xs text-slate-600">
            <Link to="/legal/privacy" className="hover:text-slate-900 hover:underline">
              Confidentialité & RGPD
            </Link>
            <Link to="/legal/terms" className="hover:text-slate-900 hover:underline">
              Conditions d'utilisation
            </Link>
            <button
              type="button"
              onClick={toggleLocale}
              className="font-medium text-slate-700 hover:text-slate-900 underline underline-offset-2"
            >
              {i18n.language === 'en' ? 'Français' : 'English'}
            </button>
          </div>
        </div>
      </footer>
    </div>
  );
}
