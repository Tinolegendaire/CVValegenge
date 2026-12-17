import { useState } from 'react';
import { Link } from 'react-router-dom';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { analysisApi, resumeApi } from '@/api/endpoints';
import { ApiError } from '@/api/client';
import { useAuth } from '@/contexts/AuthContext';
import { useNotify } from '@/contexts/NotificationContext';
import { jobAnalysisSchema, type JobAnalysisFormValues } from '@/schemas/forms';
import { formatDateShort } from '@/utils/format';
import { Button } from '@/components/Button';
import { FormInput, FormTextarea } from '@/components/FormField';
import { EmptyState, ErrorBanner, SkeletonRows } from '@/components/StateViews';
import type { JobAnalysisItem } from '@/types/api';

export function JobAnalysesPage() {
  const queryClient = useQueryClient();
  const { reloadUser } = useAuth();
  const { notify } = useNotify();
  const [selectedId, setSelectedId] = useState<string | null>(null);
  const [serverError, setServerError] = useState<string | null>(null);

  const resumesQuery = useQuery({
    queryKey: ['resumes'],
    queryFn: () => resumeApi.list(),
  });

  const analysesQuery = useQuery({
    queryKey: ['analyses'],
    queryFn: () => analysisApi.list(),
  });

  const {
    register,
    handleSubmit,
    reset,
    formState: { errors },
  } = useForm<JobAnalysisFormValues>({
    resolver: zodResolver(jobAnalysisSchema),
  });

  const createMutation = useMutation({
    mutationFn: (values: JobAnalysisFormValues) => analysisApi.create(values),
    onSuccess: (created) => {
      setServerError(null);
      setSelectedId(created.id);
      reset({ resumeId: created.resumeId, jobTitle: '', companyName: '', jobOfferText: '' });
      void queryClient.invalidateQueries({ queryKey: ['analyses'] });
      void reloadUser();
      notify('Analyse de l\'offre terminée.', 'success');
    },
    onError: (err) => {
      const msg = err instanceof ApiError ? err.message : 'Erreur lors de l\'analyse.';
      setServerError(msg);
      notify(msg, 'error');
    },
  });

  const analyses = analysesQuery.data?.items ?? [];
  const activeAnalysis: JobAnalysisItem | undefined =
    analyses.find((a) => a.id === selectedId) ?? analyses[0];

  return (
    <div className="space-y-8">
      <div>
        <h1 className="font-display text-2xl font-bold text-slate-900">Analyses d'offres d'emploi</h1>
        <p className="mt-1 text-sm text-slate-600">
          Comparez votre CV à une offre réelle pour identifier les compétences présentes, partielles et manquantes.
        </p>
      </div>

      <div className="grid gap-8 lg:grid-cols-[400px_1fr]">
        <section className="rounded-xl border border-slate-200 bg-white p-6 self-start">
          <h2 className="font-display text-base font-semibold text-slate-900">Nouvelle analyse</h2>

          {serverError && (
            <div role="alert" className="mt-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm text-red-800">
              {serverError}
            </div>
          )}

          <form onSubmit={handleSubmit((v) => createMutation.mutate(v))} className="mt-5 space-y-4" noValidate>
            <div className="space-y-1.5">
              <label htmlFor="analysis-resume" className="block text-sm font-medium text-slate-800">
                CV à comparer
              </label>
              <select
                id="analysis-resume"
                className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus-visible:outline-2 focus-visible:outline-blue-800"
                {...register('resumeId')}
              >
                <option value="">Sélectionnez un CV</option>
                {(resumesQuery.data?.items ?? []).map((r) => (
                  <option key={r.id} value={r.id}>
                    {r.title}
                  </option>
                ))}
              </select>
              {errors.resumeId && (
                <p role="alert" className="text-xs font-medium text-red-700">
                  {errors.resumeId.message}
                </p>
              )}
            </div>

            <FormInput
              label="Intitulé du poste (optionnel)"
              htmlFor="analysis-title"
              placeholder="Ex. Développeur Backend Symfony"
              error={errors.jobTitle?.message}
              {...register('jobTitle')}
            />

            <FormInput
              label="Entreprise (optionnel)"
              htmlFor="analysis-company"
              placeholder="Ex. Acme Tech"
              error={errors.companyName?.message}
              {...register('companyName')}
            />

            <FormTextarea
              label="Texte complet de l'offre d'emploi"
              htmlFor="analysis-text"
              rows={8}
              placeholder="Collez ici les missions, compétences requises et profil recherché…"
              error={errors.jobOfferText?.message}
              {...register('jobOfferText')}
            />

            <Button type="submit" className="w-full" loading={createMutation.isPending}>
              Analyser l'offre
            </Button>
          </form>
        </section>

        <section className="space-y-6">
          {analysesQuery.isLoading ? (
            <SkeletonRows rows={5} />
          ) : analysesQuery.isError ? (
            <ErrorBanner message="Impossible de charger vos analyses." onRetry={() => void analysesQuery.refetch()} />
          ) : analyses.length === 0 ? (
            <EmptyState
              title="Aucune analyse pour le moment"
              description="Collez une offre d'emploi dans le formulaire ci-contre pour obtenir une couverture détaillée des mots-clés."
            />
          ) : (
            <>
              <div className="rounded-xl border border-slate-200 bg-white p-4">
                <label htmlFor="analysis-history-select" className="block text-xs font-medium text-slate-500">
                  Historique des analyses ({analyses.length})
                </label>
                <select
                  id="analysis-history-select"
                  value={activeAnalysis?.id ?? ''}
                  onChange={(e) => setSelectedId(e.target.value)}
                  className="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                >
                  {analyses.map((a) => (
                    <option key={a.id} value={a.id}>
                      {a.extractedJobTitle} {a.companyName ? `· ${a.companyName}` : ''} — {a.coverageScore}% ({formatDateShort(a.createdAt)})
                    </option>
                  ))}
                </select>
              </div>

              {activeAnalysis && (
                <div className="rounded-xl border border-slate-200 bg-white p-6 space-y-6">
                  <div className="flex flex-col gap-4 border-b border-slate-100 pb-5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                      <h2 className="font-display text-xl font-bold text-slate-900">
                        {activeAnalysis.extractedJobTitle}
                      </h2>
                      <p className="mt-1 text-sm text-slate-600">
                        {activeAnalysis.companyName || 'Entreprise non précisée'} · CV : {activeAnalysis.resumeTitle} · {formatDateShort(activeAnalysis.createdAt)}
                      </p>
                    </div>
                    <div className="text-left sm:text-right">
                      <p className="text-xs font-medium text-slate-500">Couverture des critères</p>
                      <p className="font-mono text-3xl font-bold text-blue-800 tabular-nums">
                        {activeAnalysis.coverageScore} %
                      </p>
                      <p className="text-xs text-slate-500 tabular-nums">
                        Requis : {activeAnalysis.scoreExplanation.requiredMatched}/{activeAnalysis.scoreExplanation.requiredTotal} · Souhaités : {activeAnalysis.scoreExplanation.preferredMatched}/{activeAnalysis.scoreExplanation.preferredTotal}
                      </p>
                    </div>
                  </div>

                  <div className="grid gap-4 md:grid-cols-3">
                    <div className="rounded-lg border border-emerald-200 bg-emerald-50/60 p-4">
                      <h3 className="text-xs font-semibold uppercase tracking-wide text-emerald-900">
                        Mots-clés présents ({activeAnalysis.matchedKeywords.length})
                      </h3>
                      <ul className="mt-2.5 flex flex-wrap gap-1.5">
                        {activeAnalysis.matchedKeywords.length === 0 ? (
                          <li className="text-xs text-slate-600">Aucun mot-clé détecté.</li>
                        ) : (
                          activeAnalysis.matchedKeywords.map((kw) => (
                            <li key={kw} className="rounded border border-emerald-300 bg-white px-2 py-0.5 text-xs font-medium text-emerald-900">
                              {kw}
                            </li>
                          ))
                        )}
                      </ul>
                    </div>

                    <div className="rounded-lg border border-amber-200 bg-amber-50/60 p-4">
                      <h3 className="text-xs font-semibold uppercase tracking-wide text-amber-900">
                        Correspondances partielles ({activeAnalysis.partialKeywords.length})
                      </h3>
                      <ul className="mt-2.5 flex flex-wrap gap-1.5">
                        {activeAnalysis.partialKeywords.length === 0 ? (
                          <li className="text-xs text-slate-600">Aucune correspondance partielle.</li>
                        ) : (
                          activeAnalysis.partialKeywords.map((kw) => (
                            <li key={kw} className="rounded border border-amber-300 bg-white px-2 py-0.5 text-xs font-medium text-amber-900">
                              {kw}
                            </li>
                          ))
                        )}
                      </ul>
                    </div>

                    <div className="rounded-lg border border-red-200 bg-red-50/60 p-4">
                      <h3 className="text-xs font-semibold uppercase tracking-wide text-red-900">
                        Mots-clés absents ({activeAnalysis.missingKeywords.length})
                      </h3>
                      <ul className="mt-2.5 flex flex-wrap gap-1.5">
                        {activeAnalysis.missingKeywords.length === 0 ? (
                          <li className="text-xs text-slate-600">Aucun écart critique détecté.</li>
                        ) : (
                          activeAnalysis.missingKeywords.map((kw) => (
                            <li key={kw} className="rounded border border-red-300 bg-white px-2 py-0.5 text-xs font-medium text-red-900">
                              {kw}
                            </li>
                          ))
                        )}
                      </ul>
                    </div>
                  </div>

                  <div>
                    <h3 className="font-display text-sm font-semibold text-slate-900">
                      Recommandations factuelles
                    </h3>
                    <ul className="mt-2.5 list-disc space-y-1.5 pl-5 text-sm text-slate-700">
                      {activeAnalysis.recommendations.map((rec, idx) => (
                        <li key={idx}>{rec}</li>
                      ))}
                    </ul>
                  </div>

                  <div className="flex flex-col gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <p className="text-xs leading-relaxed text-slate-600">
                      {activeAnalysis.scoreExplanation.disclaimer}
                    </p>
                    <Link
                      to={`/app/resumes/${activeAnalysis.resumeId}`}
                      className="inline-flex items-center justify-center rounded-lg bg-blue-800 px-3.5 py-2 text-xs font-medium text-white hover:bg-blue-900 whitespace-nowrap shrink-0"
                    >
                      Adapter le CV
                    </Link>
                  </div>
                </div>
              )}
            </>
          )}
        </section>
      </div>
    </div>
  );
}
