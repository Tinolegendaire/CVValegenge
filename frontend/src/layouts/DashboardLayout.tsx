import { useState } from 'react';
import { Link, NavLink, Outlet, useNavigate } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import {
  LayoutDashboard,
  FileText,
  Target,
  Briefcase,
  Mail,
  CreditCard,
  UserCircle,
  ShieldCheck,
  SlidersHorizontal,
  LogOut,
  Menu,
  X,
} from 'lucide-react';
import { useAuth } from '@/contexts/AuthContext';
import { cn } from '@/utils/format';

export function DashboardLayout() {
  const { t, i18n } = useTranslation();
  const { user, logout } = useAuth();
  const navigate = useNavigate();
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);

  const isAdmin = user?.roles.some((r) => r === 'ROLE_ADMIN' || r === 'ROLE_SUPER_ADMIN') ?? false;
  const hasPremium = user?.subscription.planCode === 'PREMIUM';

  const handleLogout = async () => {
    await logout();
    navigate('/login');
  };

  const toggleLocale = () => {
    const next = i18n.language === 'en' ? 'fr' : 'en';
    void i18n.changeLanguage(next);
    window.localStorage.setItem('profilats_locale', next);
  };

  const navItems = [
    { to: '/app', label: t('nav.dashboard'), icon: LayoutDashboard, end: true },
    { to: '/app/resumes', label: t('nav.resumes'), icon: FileText },
    { to: '/app/analyses', label: t('nav.analyses'), icon: Target },
    { to: '/app/applications', label: t('nav.applications'), icon: Briefcase, premium: true },
    { to: '/app/cover-letters', label: t('nav.coverLetters'), icon: Mail, premium: true },
    { to: '/app/billing', label: t('nav.billing'), icon: CreditCard },
    { to: '/app/profile', label: t('nav.profile'), icon: UserCircle },
    { to: '/app/security', label: t('nav.settings'), icon: ShieldCheck },
  ];

  const renderLinks = () => (
    <nav aria-label="Menu espace membre" className="space-y-1">
      {navItems.map((item) => {
        const Icon = item.icon;
        return (
          <NavLink
            key={item.to}
            to={item.to}
            end={item.end}
            onClick={() => setMobileMenuOpen(false)}
            className={({ isActive }) =>
              cn(
                'flex items-center justify-between rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                isActive ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900'
              )
            }
          >
            <span className="flex items-center gap-2.5 truncate">
              <Icon className="h-4 w-4 shrink-0" aria-hidden="true" />
              <span className="truncate">{item.label}</span>
            </span>
            {item.premium && !hasPremium && (
              <span className="text-[11px] text-slate-400">Premium</span>
            )}
          </NavLink>
        );
      })}

      {isAdmin && (
        <div className="pt-4 mt-4 border-t border-slate-200">
          <NavLink
            to="/app/admin"
            onClick={() => setMobileMenuOpen(false)}
            className={({ isActive }) =>
              cn(
                'flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                isActive ? 'bg-blue-800 text-white' : 'text-slate-700 hover:bg-slate-100'
              )
            }
          >
            <SlidersHorizontal className="h-4 w-4 shrink-0" aria-hidden="true" />
            <span>{t('nav.admin')}</span>
          </NavLink>
        </div>
      )}
    </nav>
  );

  return (
    <div className="min-h-screen flex bg-slate-50 text-slate-900">
      <aside className="hidden lg:flex lg:w-64 lg:flex-col border-r border-slate-200 bg-white">
        <div className="flex h-16 items-center border-b border-slate-200 px-6">
          <Link to="/" className="font-display text-lg font-bold tracking-tight text-slate-900">
            ProfilATS
          </Link>
        </div>
        <div className="flex-1 overflow-y-auto p-4">{renderLinks()}</div>
        <div className="border-t border-slate-200 p-4 text-xs text-slate-600 space-y-2">
          <div className="truncate font-medium text-slate-900">
            {user?.profile.firstName} {user?.profile.lastName}
          </div>
          <div className="text-slate-500">
            Forfait {user?.subscription.planName}
          </div>
          <button
            type="button"
            onClick={handleLogout}
            className="mt-2 inline-flex w-full items-center gap-2 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100"
          >
            <LogOut className="h-3.5 w-3.5" aria-hidden="true" />
            {t('common.logout')}
          </button>
        </div>
      </aside>

      <div className="flex min-w-0 flex-1 flex-col">
        <header className="flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 sm:px-8">
          <div className="flex items-center gap-3">
            <button
              type="button"
              onClick={() => setMobileMenuOpen((v) => !v)}
              aria-label="Ouvrir le menu"
              className="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden"
            >
              {mobileMenuOpen ? <X className="h-5 w-5" /> : <Menu className="h-5 w-5" />}
            </button>
            <span className="text-sm text-slate-600">
              Espace candidat · Forfait {user?.subscription.planName}
            </span>
          </div>

          <div className="flex items-center gap-4">
            <button
              type="button"
              onClick={toggleLocale}
              className="text-xs font-medium text-slate-600 hover:text-slate-900 underline underline-offset-2"
            >
              {i18n.language === 'en' ? 'FR' : 'EN'}
            </button>
            <Link
              to="/app/resumes"
              className="rounded-lg bg-blue-800 px-3.5 py-1.5 text-xs font-medium text-white hover:bg-blue-900 whitespace-nowrap"
            >
              {t('nav.resumes')}
            </Link>
          </div>
        </header>

        {mobileMenuOpen && (
          <div className="border-b border-slate-200 bg-white p-4 lg:hidden">
            {renderLinks()}
            <button
              type="button"
              onClick={handleLogout}
              className="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-slate-700"
            >
              <LogOut className="h-3.5 w-3.5" aria-hidden="true" />
              {t('common.logout')}
            </button>
          </div>
        )}

        <main className="flex-1 p-4 sm:p-6">
          <div className="mx-auto max-w-7xl">
            <Outlet />
          </div>
        </main>
      </div>
    </div>
  );
}
