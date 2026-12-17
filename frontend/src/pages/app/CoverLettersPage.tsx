import { useState } from 'react';
import { Link } from 'react-router-dom';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { careerApi, resumeApi } from '@/api/endpoints';
import { ApiError } from '@/api/client';
import { useAuth } from '@/contexts/AuthContext';
import { useNotify } from '@/contexts/NotificationContext';
import { formatDateShort } from '@/utils/format';
import { Button } from '@/components/Button';
import { ConfirmDialog } from '@/components/ConfirmDialog';
import { FormInput, FormTextarea } from '@/components/FormField';
import { EmptyState, ErrorBanner, SkeletonRows } from '@/components/StateViews';
import type { CoverLetterItem } from '@/types/api';

export function CoverLettersPage() {
  const { user, reloadUser } = useAuth();
  const { notify } = useNotify();
  const queryClient = useQueryClient();

  const [resumeId, setResumeId] = useState('');
  const [companyName, setCompanyName] = useState('');
  const [jobTitle, setJobTitle] = useState('');
  const [tone, setTone] = useState<'FORMAL' | 'DIRECT' | 'EXECUTIVE'>('FORMAL');
  const [jobOfferText, setJobOfferText] = useState('');

  const [selected, setSelected] = useState<CoverLetterItem | null>(null);
  const [editTitle, setEditTitle] = useState('');
  const [editContent, setEditContent] = useState('');
  const [editTone, setEditTone] = useState('FORMAL');
  const [deleteTarget, setDeleteTarget] = useState<CoverLetterItem | null>(null);

  const hasAccess = user?.subscription.features?.cover_letters ?? user?.subscription.planCode === 'PREMIUM';
  const hasAiConsent = user?.profile.aiConsent ?? false;

  const resumesQuery = useQuery({
    queryKey: ['resumes'],
    queryFn: () => resumeApi.list(),
    enabled: hasAccess,
  });

  const lettersQuery = useQuery({
    queryKey: ['cover-letters'],
    queryFn: () => careerApi.listCoverLetters(),
    enabled: hasAccess,
  });

  const selectLetter = (letter: CoverLetterItem) => {
    setSelected(letter);
    setEditTitle(letter.title);
    setEditContent(letter.content);
    setEditTone(letter.tone);
  };

  const generateMutation = useMutation({
    mutationFn: () =>
      careerApi.generateCoverLetter({
        resumeId,
        companyName,
        jobTitle,
        tone,
        jobOfferText,
      }),
    onSuccess: (created) => {
      void queryClient.invalidateQueries({ queryKey: ['cover-letters'] });
      void reloadUser();
      selectLetter(created);
      notify('Lettre de motivation générée à partir de votre parcours réel.', 'success');
    },
    onError: (err) => {
      notify(err instanceof ApiError ? err.message : 'Erreur de génération.', 'error');
    },
  });

  const updateMutation = useMutation({
    mutationFn: () => {
      if (!selected) {
        throw new Error('Aucune lettre sélectionnée');
      }
      return careerApi.updateCoverLetter(selected.id, {
        title: editTitle,
        content: editContent,
        tone: editTone,
      });
    },
    onSuccess: (updated) => {
      void queryClient.invalidateQueries({ queryKey: ['cover-letters'] });
      setSelected(updated);
      notify('Lettre mise à jour.', 'success');
    },
    onError: (err) => {
      notify(err instanceof ApiError ? err.message : 'Erreur lors de la sauvegarde.', 'error');
    },
  });

  const deleteMutation = useMutation({
    mutationFn: (id: string) => careerApi.deleteCoverLetter(id),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['cover-letters'] });
      if (selected?.id === deleteTarget?.id) {
        setSelected(null);
      }
      setDeleteTarget(null);
      notify('Lettre supprimée.', 'success');
    },
    onError: (err) => {
      notify(err instanceof ApiError ? err.message : 'Suppression impossible.', 'error');
    },
  });

  if (!hasAccess) {
    return (
      <div className="rounded-xl border border-slate-200 bg-white p-8">
        <h1 className="font-display text-2xl font-bold text-slate-900">Lettres de motivation</h1>
        <p className="mt-2 max-w-2xl text-sm text-slate-600">
          La génération de lettres de motivation personnalisées et ancrées sur vos réalisations réelles est réservée au forfait Premium.
        </p>
        <Link
          to="/app/billing"
          className="mt-6 inline-flex items-center justify-center rounded-lg bg-blue-800 px-4 py-2 text-sm font-medium text-white hover:bg-blue-900"
        >
          Passer au forfait Premium
        </Link>
      </div>
    );
  }

  const handleCopy = async () => {
    if (!editContent) {
      return;
    }
    await navigator.clipboard.writeText(editContent);
    notify('Texte copié dans le presse-papiers.', 'info');
  };

  return (
    <div className="space-y-8">
      <div>
        <h1 className="font-display text-2xl font-bold text-slate-900">Lettres de motivation</h1>
        <p className="mt-1 text-sm text-slate-600">
          Rédaction factuelle alignée sur l'offre d'emploi sans invention de compétences ou de chiffres.
        </p>
      </div>

      {!hasAiConsent && (
        <div role="status" className="flex flex-col gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 sm:flex-row sm:items-center sm:justify-between">
          <p className="text-sm text-amber-900">
            Activez votre consentement IA dans Profil & RGPD pour autoriser la génération de nouvelles lettres.
          </p>
          <Link
            to="/app/profile"
            className="rounded-lg border border-amber-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-amber-900 whitespace-nowrap"
          >
            Configurer le consentement
          </Link>
        </div>
      )}

      <div className="grid gap-8 lg:grid-cols-[380px_1fr]">
        <section className="space-y-6">
          <form
            onSubmit={(e) => {
              e.preventDefault();
              generateMutation.mutate();
            }}
            className="rounded-xl border border-slate-200 bg-white p-6 space-y-4"
          >
            <h2 className="font-display text-base font-semibold text-slate-900">Générer une lettre</h2>

            <div className="space-y-1.5">
              <label htmlFor="cl-resume" className="block text-sm font-medium text-slate-800">
                CV source
              </label>
              <select
                id="cl-resume"
                required
                value={resumeId}
                onChange={(e) => setResumeId(e.target.value)}
                className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
              >
                <option value="">Choisir un CV</option>
                {(resumesQuery.data?.items ?? []).map((r) => (
                  <option key={r.id} value={r.id}>
                    {r.title}
                  </option>
                ))}
              </select>
            </div>

            <FormInput
              label="Entreprise cible"
              htmlFor="cl-company"
              required
              value={companyName}
              onChange={(e) => setCompanyName(e.target.value)}
            />
            <FormInput
              label="Intitulé du poste"
              htmlFor="cl-job"
              required
              value={jobTitle}
              onChange={(e) => setJobTitle(e.target.value)}
            />

            <div className="space-y-1.5">
              <label htmlFor="cl-tone" className="block text-sm font-medium text-slate-800">
                Registre rédactionnel
              </label>
              <select
                id="cl-tone"
                value={tone}
                onChange={(e) => setTone(e.target.value as 'FORMAL' | 'DIRECT' | 'EXECUTIVE')}
                className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
              >
                <option value="FORMAL">Professionnel structuré</option>
                <option value="DIRECT">Direct & concis</option>
                <option value="EXECUTIVE">Direction / Management</option>
              </select>
            </div>

            <FormTextarea
              label="Offre d'emploi (optionnel mais recommandé)"
              htmlFor="cl-offer"
              rows={5}
              value={jobOfferText}
              onChange={(e) => setJobOfferText(e.target.value)}
            />

            <Button type="submit" className="w-full" disabled={!hasAiConsent || !resumeId} loading={generateMutation.isPending}>
              Générer la lettre
            </Button>
          </form>

          <div className="rounded-xl border border-slate-200 bg-white p-5">
            <h2 className="font-display text-sm font-semibold text-slate-900">Mes lettres sauvegardées</h2>
            <div className="mt-3">
              {lettersQuery.isLoading ? (
                <SkeletonRows rows={3} />
              ) : lettersQuery.isError ? (
                <ErrorBanner message="Impossible de charger vos lettres." onRetry={() => void lettersQuery.refetch()} />
              ) : (lettersQuery.data?.items ?? []).length === 0 ? (
                <p className="py-4 text-xs text-slate-500">Aucune lettre générée.</p>
              ) : (
                <ul className="divide-y divide-slate-100">
                  {lettersQuery.data?.items.map((l) => (
                    <li key={l.id} className="flex items-center justify-between gap-2 py-2.5">
                      <button
                        type="button"
                        onClick={() => selectLetter(l)}
                        className="min-w-0 flex-1 text-left hover:text-blue-800"
                      >
                        <p className="truncate text-sm font-medium text-slate-900">{l.title}</p>
                        <p className="text-xs text-slate-500">{l.tone} · {formatDateShort(l.updatedAt)}</p>
                      </button>
                      <Button size="sm" variant="ghost" onClick={() => setDeleteTarget(l)}>
                        Supprimer
                      </Button>
                    </li>
                  ))}
                </ul>
              )}
            </div>
          </div>
        </section>

        <section className="rounded-xl border border-slate-200 bg-white p-6">
          {!selected ? (
            <EmptyState
              title="Sélectionnez ou générez une lettre"
              description="Vous pourrez relire, ajuster et copier votre lettre de motivation ici avant l'envoi."
            />
          ) : (
            <div className="space-y-4">
              <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <h2 className="font-display text-lg font-semibold text-slate-900">Édition de la lettre</h2>
                <div className="flex items-center gap-2">
                  <Button size="sm" variant="secondary" onClick={handleCopy}>
                    Copier le texte
                  </Button>
                  <Button size="sm" onClick={() => updateMutation.mutate()} loading={updateMutation.isPending}>
                    Enregistrer
                  </Button>
                </div>
              </div>

              <FormInput
                label="Titre"
                htmlFor="cl-edit-title"
                value={editTitle}
                onChange={(e) => setEditTitle(e.target.value)}
              />

              <FormTextarea
                label="Contenu de la lettre"
                htmlFor="cl-edit-content"
                rows={16}
                value={editContent}
                onChange={(e) => setEditContent(e.target.value)}
              />
            </div>
          )}
        </section>
      </div>

      <ConfirmDialog
        open={deleteTarget !== null}
        title="Supprimer cette lettre ?"
        description={`"${deleteTarget?.title ?? ''}" sera définitivement supprimée.`}
        confirmLabel="Supprimer"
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
