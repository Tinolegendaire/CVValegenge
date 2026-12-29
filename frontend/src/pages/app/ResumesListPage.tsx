import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { resumeApi, templateApi } from '@/api/endpoints';
import { ApiError } from '@/api/client';
import { useAuth } from '@/contexts/AuthContext';
import { useNotify } from '@/contexts/NotificationContext';
import { formatDateShort } from '@/utils/format';
import { Button } from '@/components/Button';
import { FormInput } from '@/components/FormField';
import { ConfirmDialog } from '@/components/ConfirmDialog';
import { EmptyState, ErrorBanner, SkeletonRows } from '@/components/StateViews';
import { Copy, Edit3, Languages, Plus, Trash2 } from 'lucide-react';

export function ResumesListPage() {
  const navigate = useNavigate();
  const queryClient = useQueryClient();
  const { reloadUser } = useAuth();
  const { notify } = useNotify();

  const [showCreate, setShowCreate] = useState(false);
  const [title, setTitle] = useState('');
  const [targetRole, setTargetRole] = useState('');
  const [locale, setLocale] = useState<'fr' | 'en'>('fr');
  const [templateCode, setTemplateCode] = useState('ats-modern-clean');
  const [deleteTarget, setDeleteTarget] = useState<{ id: string; title: string } | null>(null);

  const resumesQuery = useQuery({
    queryKey: ['resumes'],
    queryFn: () => resumeApi.list(),
  });

  const templatesQuery = useQuery({
    queryKey: ['user-templates'],
    queryFn: () => templateApi.listForUser(),
  });

  const createMutation = useMutation({
    mutationFn: () => resumeApi.create({ title: title || 'Nouveau CV ATS', targetRole, locale, templateCode }),
    onSuccess: async (created) => {
      await queryClient.invalidateQueries({ queryKey: ['resumes'] });
      await reloadUser();
      notify('CV créé.', 'success');
      setShowCreate(false);
      navigate(`/app/resumes/${created.id}`);
    },
    onError: (err) => {
      notify(err instanceof ApiError ? err.message : 'Impossible de créer le CV.', 'error');
    },
  });

  const duplicateMutation = useMutation({
    mutationFn: (id: string) => resumeApi.duplicate(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: ['resumes'] });
      await reloadUser();
      notify('CV dupliqué.', 'success');
    },
    onError: (err) => {
      notify(err instanceof ApiError ? err.message : 'Duplication impossible.', 'error');
    },
  });

  const translateMutation = useMutation({
    mutationFn: ({ id, targetLocale }: { id: string; targetLocale: 'en' | 'fr' }) =>
      resumeApi.translate(id, targetLocale),
    onSuccess: async (created) => {
      await queryClient.invalidateQueries({ queryKey: ['resumes'] });
      await reloadUser();
      notify(created.notice, created.translationMode === 'llm' ? 'success' : 'info');
      navigate(`/app/resumes/${created.id}`);
    },
    onError: (err) => {
      notify(err instanceof ApiError ? err.message : 'Conversion impossible.', 'error');
    },
  });

  const deleteMutation = useMutation({
    mutationFn: (id: string) => resumeApi.delete(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: ['resumes'] });
      await reloadUser();
      notify('CV supprimé.', 'info');
      setDeleteTarget(null);
    },
    onError: (err) => {
      notify(err instanceof ApiError ? err.message : 'Suppression impossible.', 'error');
    },
  });

  return (
    <div className="space-y-6">
      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 className="font-display text-2xl font-bold text-slate-900">Mes CV</h1>
          <p className="mt-1 text-sm text-slate-600">
            Créez des variantes ciblées pour chaque offre d'emploi et restaurez vos anciennes versions.
          </p>
        </div>
        <Button onClick={() => setShowCreate((v) => !v)}>
          <Plus className="h-4 w-4" aria-hidden="true" />
          Nouveau CV
        </Button>
      </div>

      {showCreate && (
        <form
          onSubmit={(e) => {
            e.preventDefault();
            createMutation.mutate();
          }}
          className="rounded-xl border border-slate-200 bg-white p-6 space-y-4"
        >
          <h2 className="font-display text-base font-semibold text-slate-900">Créer un CV ATS</h2>
          <div className="grid gap-4 sm:grid-cols-2">
            <FormInput
              label="Titre du document"
              htmlFor="new-resume-title"
              placeholder="Ex. CV Développeur Backend"
              required
              value={title}
              onChange={(e) => setTitle(e.target.value)}
            />
            <FormInput
              label="Poste visé (facultatif)"
              htmlFor="new-resume-role"
              placeholder="Ex. Ingénieur Symfony"
              value={targetRole}
              onChange={(e) => setTargetRole(e.target.value)}
            />
            <div className="space-y-1.5">
              <label htmlFor="new-resume-locale" className="block text-sm font-medium text-slate-800">
                Langue du CV
              </label>
              <select
                id="new-resume-locale"
                value={locale}
                onChange={(e) => setLocale(e.target.value === 'en' ? 'en' : 'fr')}
                className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
              >
                <option value="fr">Français</option>
                <option value="en">English</option>
              </select>
            </div>
            <div className="space-y-1.5">
              <label htmlFor="new-resume-template" className="block text-sm font-medium text-slate-800">
                Modèle ATS
              </label>
              <select
                id="new-resume-template"
                value={templateCode}
                onChange={(e) => setTemplateCode(e.target.value)}
                className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
              >
                {(templatesQuery.data?.items ?? []).map((tpl) => (
                  <option key={tpl.code} value={tpl.code} disabled={tpl.isAccessible === false}>
                    {tpl.name} ({tpl.requiredTier}){tpl.isAccessible === false ? ' — Verrouillé' : ''}
                  </option>
                ))}
              </select>
            </div>
          </div>
          <div className="flex justify-end gap-3">
            <Button variant="secondary" onClick={() => setShowCreate(false)}>
              Annuler
            </Button>
            <Button type="submit" loading={createMutation.isPending}>
              Créer et ouvrir l'éditeur
            </Button>
          </div>
        </form>
      )}

      {resumesQuery.isLoading ? (
        <SkeletonRows rows={4} />
      ) : resumesQuery.isError ? (
        <ErrorBanner message="Erreur lors du chargement de vos CV." onRetry={() => resumesQuery.refetch()} />
      ) : (resumesQuery.data?.items ?? []).length === 0 ? (
        <EmptyState
          title="Aucun CV enregistré"
          description="Créez votre premier CV optimisé pour les logiciels de recrutement ATS."
          actionLabel="Créer mon premier CV"
          onAction={() => setShowCreate(true)}
        />
      ) : (
        <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
          <table className="w-full text-left text-sm">
            <thead className="border-b border-slate-200 bg-slate-50 text-xs font-medium text-slate-500">
              <tr>
                <th className="px-5 py-3">Titre</th>
                <th className="px-5 py-3">Modèle</th>
                <th className="px-5 py-3 text-right">Version</th>
                <th className="px-5 py-3">Mis à jour</th>
                <th className="px-5 py-3 text-right">Actions</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {resumesQuery.data?.items.map((r) => (
                <tr key={r.id} className="hover:bg-slate-50/60">
                  <td className="px-5 py-3.5">
                    <Link to={`/app/resumes/${r.id}`} className="font-medium text-slate-900 hover:text-blue-800">
                      {r.title}
                    </Link>
                    {r.targetRole && <p className="text-xs text-slate-500">{r.targetRole}</p>}
                  </td>
                  <td className="px-5 py-3.5 text-slate-600">
                    {r.templateName} · <span className="font-mono text-xs uppercase">{r.locale}</span>
                  </td>
                  <td className="px-5 py-3.5 text-right font-mono text-slate-700 tabular-nums">
                    v{r.currentVersion}
                  </td>
                  <td className="px-5 py-3.5 text-slate-500 tabular-nums">{formatDateShort(r.updatedAt)}</td>
                  <td className="px-5 py-3.5 text-right">
                    <div className="inline-flex items-center gap-2">
                      <Link
                        to={`/app/resumes/${r.id}`}
                        className="inline-flex items-center gap-1 rounded-md border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100"
                      >
                        <Edit3 className="h-3.5 w-3.5" aria-hidden="true" />
                        Éditer
                      </Link>
                      <button
                        type="button"
                        disabled={translateMutation.isPending}
                        onClick={() =>
                          translateMutation.mutate({
                            id: r.id,
                            targetLocale: r.locale === 'en' ? 'fr' : 'en',
                          })
                        }
                        title={r.locale === 'en' ? 'Convertir en français' : 'Convertir en anglais'}
                        className="inline-flex items-center gap-1 rounded-md border border-blue-200 bg-blue-50/70 px-2.5 py-1 text-xs font-medium text-blue-800 hover:bg-blue-100 disabled:opacity-60 whitespace-nowrap"
                      >
                        <Languages className="h-3.5 w-3.5" aria-hidden="true" />
                        {r.locale === 'en' ? '→ FR' : '→ EN'}
                      </button>
                      <button
                        type="button"
                        onClick={() => duplicateMutation.mutate(r.id)}
                        className="inline-flex items-center gap-1 rounded-md border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100"
                      >
                        <Copy className="h-3.5 w-3.5" aria-hidden="true" />
                        Dupliquer
                      </button>
                      <button
                        type="button"
                        onClick={() => setDeleteTarget({ id: r.id, title: r.title })}
                        className="inline-flex items-center gap-1 rounded-md border border-red-200 px-2.5 py-1 text-xs font-medium text-red-700 hover:bg-red-50"
                      >
                        <Trash2 className="h-3.5 w-3.5" aria-hidden="true" />
                        Supprimer
                      </button>
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      <ConfirmDialog
        open={deleteTarget !== null}
        title="Supprimer ce CV ?"
        description={`Le CV "${deleteTarget?.title ?? ''}" et toutes ses versions seront définitivement supprimés.`}
        confirmLabel="Supprimer définitivement"
        loading={deleteMutation.isPending}
        onCancel={() => setDeleteTarget(null)}
        onConfirm={() => {
          if (deleteTarget) {
            deleteMutation.mutate(deleteTarget.id);
          }
        }}
      />
    </div>
  );
}
