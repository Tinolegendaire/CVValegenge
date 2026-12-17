import { Link } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { analysisApi, resumeApi } from '@/api/endpoints';
import { useAuth } from '@/contexts/AuthContext';
import { formatDateShort } from '@/utils/format';
import { SkeletonRows } from '@/components/StateViews';

export function DashboardOverviewPage() {
  const { user } = useAuth();

  const resumesQuery = useQuery({
    queryKey: ['resumes'],
    queryFn: () => resumeApi.list(),
  });

  const analysesQuery = useQuery({
    queryKey: ['analyses'],
    queryFn: () => analysisApi.list(),
  });

  const quotas = user?.subscription.quotas ?? {};

  return (
    <div className="space-y-8">
      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 className="font-display text-2xl font-bold text-slate-900">
            Bonjour {user?.profile.firstName}
          </h1>
          <p className="mt-1 text-sm text-slate-600">
            Forfait {user?.subscription.planName} · Suivi de vos CV et quotas mensuels
          </p>
        </div>
        <Link
          to="/app/resumes"
          className="inline-flex items-center justify-center rounded-lg bg-blue-800 px-4 py-2 text-sm font-medium text-white hover:bg-blue-900 whitespace-nowrap"
        >
          Gérer mes CV
        </Link>
      </div>

      {/* Quotas Strip */}
      <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {[
          { key: 'RESUMES', label: 'CV actifs' },
          { key: 'EXPORTS', label: 'Exports ce mois' },
          { key: 'ANALYSES', label: 'Analyses d\'offres' },
          { key: 'AI_REQUESTS', label: 'Requêtes Assistant IA' },
        ].map(({ key, label }) => {
          const q = quotas[key] ?? { used: 0, limit: 0 };
          return (
            <div key={key} className="rounded-xl border border-slate-200 bg-white p-5">
              <p className="text-xs font-medium text-slate-500">{label}</p>
              <p className="mt-2 font-mono text-2xl font-semibold text-slate-900 tabular-nums">
                {q.used} <span className="text-sm font-normal text-slate-400">/ {q.limit}</span>
              </p>
            </div>
          );
        })}
      </div>

      <div className="grid gap-6 lg:grid-cols-2">
        <section className="rounded-xl border border-slate-200 bg-white p-6">
          <div className="flex items-center justify-between border-b border-slate-100 pb-4">
            <h2 className="font-display text-base font-semibold text-slate-900">CV récents</h2>
            <Link to="/app/resumes" className="text-xs font-medium text-blue-800 hover:underline">
              Tout voir
            </Link>
          </div>
          <div className="mt-4">
            {resumesQuery.isLoading ? (
              <SkeletonRows rows={3} />
            ) : (resumesQuery.data?.items ?? []).length === 0 ? (
              <p className="py-6 text-sm text-slate-500">Aucun CV créé pour le moment.</p>
            ) : (
              <ul className="divide-y divide-slate-100">
                {resumesQuery.data?.items.slice(0, 5).map((r) => (
                  <li key={r.id} className="flex items-center justify-between py-3">
                    <div className="min-w-0 pr-4">
                      <Link to={`/app/resumes/${r.id}`} className="block truncate text-sm font-medium text-slate-900 hover:text-blue-800">
                        {r.title}
                      </Link>
                      <p className="text-xs text-slate-500">
                        {r.templateName} · v{r.currentVersion} · {formatDateShort(r.updatedAt)}
                      </p>
                    </div>
                    <Link
                      to={`/app/resumes/${r.id}`}
                      className="rounded-md border border-slate-200 px-3 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50 whitespace-nowrap"
                    >
                      Ouvrir
                    </Link>
                  </li>
                ))}
              </ul>
            )}
          </div>
        </section>

        <section className="rounded-xl border border-slate-200 bg-white p-6">
          <div className="flex items-center justify-between border-b border-slate-100 pb-4">
            <h2 className="font-display text-base font-semibold text-slate-900">Analyses récentes</h2>
            <Link to="/app/analyses" className="text-xs font-medium text-blue-800 hover:underline">
              Analyser une offre
            </Link>
          </div>
          <div className="mt-4">
            {analysesQuery.isLoading ? (
              <SkeletonRows rows={3} />
            ) : (analysesQuery.data?.items ?? []).length === 0 ? (
              <p className="py-6 text-sm text-slate-500">Aucune analyse d'offre enregistrée.</p>
            ) : (
              <ul className="divide-y divide-slate-100">
                {analysesQuery.data?.items.slice(0, 5).map((a) => (
                  <li key={a.id} className="flex items-center justify-between py-3">
                    <div className="min-w-0 pr-4">
                      <p className="truncate text-sm font-medium text-slate-900">{a.extractedJobTitle}</p>
                      <p className="text-xs text-slate-500">
                        {a.resumeTitle} · {formatDateShort(a.createdAt)}
                      </p>
                    </div>
                    <span className="font-mono text-sm font-semibold text-slate-900 tabular-nums whitespace-nowrap">
                      {a.coverageScore} %
                    </span>
                  </li>
                ))}
              </ul>
            )}
          </div>
        </section>
      </div>
    </div>
  );
}
