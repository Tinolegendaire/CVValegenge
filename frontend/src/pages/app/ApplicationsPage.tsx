import { useState } from 'react';
import { Link } from 'react-router-dom';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { careerApi, resumeApi } from '@/api/endpoints';
import { ApiError } from '@/api/client';
import { useAuth } from '@/contexts/AuthContext';
import { useNotify } from '@/contexts/NotificationContext';
import { applicationSchema, type ApplicationFormValues } from '@/schemas/forms';
import { formatDateShort } from '@/utils/format';
import { Button } from '@/components/Button';
import { ConfirmDialog } from '@/components/ConfirmDialog';
import { FormInput, FormTextarea } from '@/components/FormField';
import { EmptyState, ErrorBanner, SkeletonRows } from '@/components/StateViews';
import type { ApplicationItem, ApplicationStatus } from '@/types/api';

const STATUS_LABELS: Record<ApplicationStatus, string> = {
  DRAFT: 'Brouillon',
  APPLIED: 'Postulée',
  SCREENING: 'Pré-sélection',
  INTERVIEW: 'Entretien',
  OFFER: 'Offre reçue',
  REJECTED: 'Refusée',
  WITHDRAWN: 'Retirée',
};

export function ApplicationsPage() {
  const { user } = useAuth();
  const { notify } = useNotify();
  const queryClient = useQueryClient();
  const [statusFilter, setStatusFilter] = useState<string>('');
  const [editingItem, setEditingItem] = useState<ApplicationItem | null>(null);
  const [showForm, setShowForm] = useState(false);
  const [deleteTarget, setDeleteTarget] = useState<ApplicationItem | null>(null);

  const hasAccess = user?.subscription.features?.application_tracking ?? user?.subscription.planCode === 'PREMIUM';

  const resumesQuery = useQuery({
    queryKey: ['resumes'],
    queryFn: () => resumeApi.list(),
    enabled: hasAccess,
  });

  const appsQuery = useQuery({
    queryKey: ['applications', statusFilter],
    queryFn: () => careerApi.listApplications(statusFilter || undefined),
    enabled: hasAccess,
  });

  const {
    register,
    handleSubmit,
    reset,
    formState: { errors },
  } = useForm<ApplicationFormValues>({
    resolver: zodResolver(applicationSchema),
    defaultValues: {
      status: 'APPLIED',
    },
  });

  const saveMutation = useMutation({
    mutationFn: (values: ApplicationFormValues) => {
      if (editingItem) {
        return careerApi.updateApplication(editingItem.id, values);
      }
      return careerApi.createApplication(values);
    },
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['applications'] });
      setShowForm(false);
      setEditingItem(null);
      reset({ companyName: '', jobTitle: '', resumeId: '', status: 'APPLIED', appliedAt: '', interviewAt: '', notes: '' });
      notify('Candidature enregistrée.', 'success');
    },
    onError: (err) => {
      notify(err instanceof ApiError ? err.message : 'Erreur lors de l\'enregistrement.', 'error');
    },
  });

  const deleteMutation = useMutation({
    mutationFn: (id: string) => careerApi.deleteApplication(id),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['applications'] });
      setDeleteTarget(null);
      notify('Candidature supprimée.', 'success');
    },
    onError: (err) => {
      notify(err instanceof ApiError ? err.message : 'Suppression impossible.', 'error');
    },
  });

  if (!hasAccess) {
    return (
      <div className="rounded-xl border border-slate-200 bg-white p-8">
        <h1 className="font-display text-2xl font-bold text-slate-900">Suivi des candidatures</h1>
        <p className="mt-2 max-w-2xl text-sm text-slate-600">
          Le suivi complet des candidatures, entretiens et entreprises cibles est inclus dans le forfait Premium.
        </p>
        <Link
          to="/app/billing"
          className="mt-6 inline-flex items-center justify-center rounded-lg bg-blue-800 px-4 py-2 text-sm font-medium text-white hover:bg-blue-900"
        >
          Consulter le forfait Premium
        </Link>
      </div>
    );
  }

  const openCreate = () => {
    setEditingItem(null);
    reset({
      companyName: '',
      jobTitle: '',
      resumeId: '',
      status: 'APPLIED',
      appliedAt: new Date().toISOString().slice(0, 10),
      interviewAt: '',
      notes: '',
    });
    setShowForm(true);
  };

  const openEdit = (item: ApplicationItem) => {
    setEditingItem(item);
    reset({
      companyName: item.companyName,
      jobTitle: item.jobTitle,
      resumeId: item.resumeId ?? '',
      status: item.status,
      appliedAt: item.appliedAt ?? '',
      interviewAt: item.interviewAt ? item.interviewAt.slice(0, 16) : '',
      notes: item.notes,
    });
    setShowForm(true);
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 className="font-display text-2xl font-bold text-slate-900">Suivi des candidatures</h1>
          <p className="mt-1 text-sm text-slate-600">
            Centralisez vos envois, entretiens et retours recruteurs avec historique d'étapes.
          </p>
        </div>
        <div className="flex items-center gap-3">
          <select
            aria-label="Filtrer par statut"
            value={statusFilter}
            onChange={(e) => setStatusFilter(e.target.value)}
            className="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
          >
            <option value="">Tous les statuts</option>
            {(Object.keys(STATUS_LABELS) as ApplicationStatus[]).map((st) => (
              <option key={st} value={st}>
                {STATUS_LABELS[st]}
              </option>
            ))}
          </select>
          <Button onClick={openCreate}>Nouvelle candidature</Button>
        </div>
      </div>

      {showForm && (
        <section className="rounded-xl border border-slate-200 bg-white p-6">
          <h2 className="font-display text-base font-semibold text-slate-900">
            {editingItem ? 'Modifier la candidature' : 'Ajouter une candidature'}
          </h2>
          <form onSubmit={handleSubmit((v) => saveMutation.mutate(v))} className="mt-5 grid gap-4 sm:grid-cols-2" noValidate>
            <FormInput
              label="Entreprise"
              htmlFor="app-company"
              disabled={Boolean(editingItem)}
              error={errors.companyName?.message}
              {...register('companyName')}
            />
            <FormInput
              label="Intitulé du poste"
              htmlFor="app-title"
              error={errors.jobTitle?.message}
              {...register('jobTitle')}
            />

            <div className="space-y-1.5">
              <label htmlFor="app-status" className="block text-sm font-medium text-slate-800">
                Statut
              </label>
              <select
                id="app-status"
                className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                {...register('status')}
              >
                {(Object.keys(STATUS_LABELS) as ApplicationStatus[]).map((st) => (
                  <option key={st} value={st}>
                    {STATUS_LABELS[st]}
                  </option>
                ))}
              </select>
            </div>

            <div className="space-y-1.5">
              <label htmlFor="app-resume" className="block text-sm font-medium text-slate-800">
                CV utilisé (optionnel)
              </label>
              <select
                id="app-resume"
                disabled={Boolean(editingItem)}
                className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                {...register('resumeId')}
              >
                <option value="">Aucun CV associé</option>
                {(resumesQuery.data?.items ?? []).map((r) => (
                  <option key={r.id} value={r.id}>
                    {r.title}
                  </option>
                ))}
              </select>
            </div>

            <FormInput label="Date d'envoi" htmlFor="app-date" type="date" {...register('appliedAt')} />
            <FormInput label="Date d'entretien" htmlFor="app-interview" type="datetime-local" {...register('interviewAt')} />

            <div className="sm:col-span-2">
              <FormTextarea label="Notes & contacts" htmlFor="app-notes" rows={3} {...register('notes')} />
            </div>

            <div className="sm:col-span-2 flex justify-end gap-3">
              <Button variant="secondary" onClick={() => setShowForm(false)}>
                Annuler
              </Button>
              <Button type="submit" loading={saveMutation.isPending}>
                Enregistrer
              </Button>
            </div>
          </form>
        </section>
      )}

      {appsQuery.isLoading ? (
        <SkeletonRows rows={4} />
      ) : appsQuery.isError ? (
        <ErrorBanner message="Impossible de charger les candidatures." onRetry={() => void appsQuery.refetch()} />
      ) : (appsQuery.data?.items ?? []).length === 0 ? (
        <EmptyState
          title="Aucune candidature enregistrée"
          description="Ajoutez votre première candidature pour suivre vos échanges et relances."
          actionLabel="Nouvelle candidature"
          onAction={openCreate}
        />
      ) : (
        <div className="overflow-x-auto rounded-xl border border-slate-200 bg-white">
          <table className="w-full text-left text-sm">
            <thead className="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600">
              <tr>
                <th className="px-5 py-3.5">Entreprise & Poste</th>
                <th className="px-5 py-3.5">Statut</th>
                <th className="px-5 py-3.5">CV associé</th>
                <th className="px-5 py-3.5">Envoi / Entretien</th>
                <th className="px-5 py-3.5 text-right">Actions</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {appsQuery.data?.items.map((item) => (
                <tr key={item.id} className="align-top">
                  <td className="px-5 py-4">
                    <p className="font-semibold text-slate-900">{item.jobTitle}</p>
                    <p className="text-xs text-slate-600">{item.companyName}</p>
                    {item.notes && <p className="mt-1.5 text-xs text-slate-500 line-clamp-2">{item.notes}</p>}
                  </td>
                  <td className="px-5 py-4">
                    <span className="font-medium text-slate-800">{STATUS_LABELS[item.status]}</span>
                    <p className="mt-1 text-xs text-slate-500">{item.history.length} étape(s)</p>
                  </td>
                  <td className="px-5 py-4 text-xs text-slate-600">{item.resumeTitle ?? '—'}</td>
                  <td className="px-5 py-4 text-xs text-slate-600 tabular-nums">
                    <div>Envoi : {formatDateShort(item.appliedAt)}</div>
                    {item.interviewAt && <div>Entretien : {formatDateShort(item.interviewAt)}</div>}
                  </td>
                  <td className="px-5 py-4 text-right space-x-2 whitespace-nowrap">
                    <Button size="sm" variant="secondary" onClick={() => openEdit(item)}>
                      Modifier
                    </Button>
                    <Button size="sm" variant="ghost" onClick={() => setDeleteTarget(item)}>
                      Supprimer
                    </Button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      <ConfirmDialog
        open={deleteTarget !== null}
        title="Supprimer cette candidature ?"
        description={`La candidature pour ${deleteTarget?.jobTitle ?? ''} chez ${deleteTarget?.companyName ?? ''} sera définitivement supprimée.`}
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
