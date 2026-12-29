import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { accountApi } from '@/api/endpoints';
import { ApiError } from '@/api/client';
import { useAuth } from '@/contexts/AuthContext';
import { useNotify } from '@/contexts/NotificationContext';
import {
  changePasswordSchema,
  profileSchema,
  type ChangePasswordFormValues,
  type ProfileFormValues,
} from '@/schemas/forms';
import { triggerBlobDownload } from '@/services/download';
import { formatDateShort } from '@/utils/format';
import { Button } from '@/components/Button';
import { ConfirmDialog } from '@/components/ConfirmDialog';
import { FormInput } from '@/components/FormField';
import { ErrorBanner, SkeletonRows } from '@/components/StateViews';

export function ProfilePage() {
  const { user, reloadUser, logout } = useAuth();
  const { notify } = useNotify();
  const { i18n } = useTranslation();
  const navigate = useNavigate();
  const [deleteOpen, setDeleteOpen] = useState(false);

  const {
    register,
    handleSubmit,
    formState: { errors },
  } = useForm<ProfileFormValues>({
    resolver: zodResolver(profileSchema),
    values: {
      firstName: user?.profile.firstName ?? '',
      lastName: user?.profile.lastName ?? '',
      locale: user?.profile.locale ?? 'fr',
      defaultTargetRole: user?.profile.defaultTargetRole ?? '',
      aiConsent: user?.profile.aiConsent ?? false,
    },
  });

  const updateMutation = useMutation({
    mutationFn: (values: ProfileFormValues) => accountApi.updateProfile(values),
    onSuccess: async (updated) => {
      await reloadUser();
      void i18n.changeLanguage(updated.locale);
      window.localStorage.setItem('profilats_locale', updated.locale);
      notify('Profil et préférences enregistrés.', 'success');
    },
    onError: (err) => {
      notify(err instanceof ApiError ? err.message : 'Erreur lors de la mise à jour.', 'error');
    },
  });

  const exportGdprMutation = useMutation({
    mutationFn: () => accountApi.exportGdpr(),
    onSuccess: ({ blob, filename }) => {
      triggerBlobDownload(blob, filename || 'profilats-gdpr-export.json');
      notify('Export RGPD téléchargé.', 'success');
    },
    onError: () => {
      notify('Impossible de générer l\'export RGPD.', 'error');
    },
  });

  const deleteAccountMutation = useMutation({
    mutationFn: () => accountApi.deleteAccount(),
    onSuccess: async () => {
      setDeleteOpen(false);
      await logout();
      notify('Compte supprimé et données anonymisées.', 'info');
      navigate('/');
    },
    onError: (err) => {
      notify(err instanceof ApiError ? err.message : 'Suppression impossible.', 'error');
    },
  });

  return (
    <div className="space-y-8 max-w-3xl">
      <div>
        <h1 className="font-display text-2xl font-bold text-slate-900">Profil et droits RGPD</h1>
        <p className="mt-1 text-sm text-slate-600">
          Gérez vos informations personnelles, votre consentement IA et la portabilité de vos données.
        </p>
      </div>

      <section className="rounded-xl border border-slate-200 bg-white p-6">
        <h2 className="font-display text-base font-semibold text-slate-900">Informations du compte</h2>
        <form onSubmit={handleSubmit((v) => updateMutation.mutate(v))} className="mt-5 space-y-4" noValidate>
          <div className="grid gap-4 sm:grid-cols-2">
            <FormInput label="Prénom" htmlFor="prof-first" error={errors.firstName?.message} {...register('firstName')} />
            <FormInput label="Nom" htmlFor="prof-last" error={errors.lastName?.message} {...register('lastName')} />
          </div>

          <div className="grid gap-4 sm:grid-cols-2">
            <FormInput
              label="Poste cible par défaut"
              htmlFor="prof-role"
              error={errors.defaultTargetRole?.message}
              {...register('defaultTargetRole')}
            />
            <div className="space-y-1.5">
              <label htmlFor="prof-locale" className="block text-sm font-medium text-slate-800">
                Langue de l'interface
              </label>
              <select
                id="prof-locale"
                className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                {...register('locale')}
              >
                <option value="fr">Français</option>
                <option value="en">English</option>
              </select>
            </div>
          </div>

          <label className="flex items-start gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700">
            <input type="checkbox" className="mt-1 rounded border-slate-300" {...register('aiConsent')} />
            <span>
              <strong className="block text-slate-900">Consentement au traitement IA (RGPD)</strong>
              J'autorise l'envoi ponctuel et chiffré des textes de mes CV vers le fournisseur LLM configuré uniquement lorsque je déclenche l'assistant IA ou la génération de lettre.
            </span>
          </label>

          <Button type="submit" loading={updateMutation.isPending}>
            Enregistrer les préférences
          </Button>
        </form>
      </section>

      <section className="rounded-xl border border-slate-200 bg-white p-6 space-y-4">
        <h2 className="font-display text-base font-semibold text-slate-900">Portabilité et suppression (RGPD)</h2>
        <p className="text-sm text-slate-600">
          Téléchargez l'ensemble de vos données structurées au format JSON ou procédez à la suppression définitive de votre compte.
        </p>
        <div className="flex flex-wrap gap-3">
          <Button variant="secondary" onClick={() => exportGdprMutation.mutate()} loading={exportGdprMutation.isPending}>
            Exporter mes données (JSON)
          </Button>
          <Button variant="danger" onClick={() => setDeleteOpen(true)}>
            Supprimer mon compte
          </Button>
        </div>
      </section>

      <ConfirmDialog
        open={deleteOpen}
        title="Supprimer définitivement votre compte ?"
        description="Toutes vos données personnelles, CV et sessions actives seront anonymisés ou révoqués immédiatement. Cette action est irréversible."
        confirmLabel="Supprimer définitivement"
        loading={deleteAccountMutation.isPending}
        onCancel={() => setDeleteOpen(false)}
        onConfirm={() => deleteAccountMutation.mutate()}
      />
    </div>
  );
}

export function SecuritySettingsPage() {
  const { logout } = useAuth();
  const { notify } = useNotify();
  const navigate = useNavigate();
  const queryClient = useQueryClient();
  const [revokeSessionId, setRevokeSessionId] = useState<string | null>(null);

  const sessionsQuery = useQuery({
    queryKey: ['user-sessions'],
    queryFn: () => accountApi.listSessions(),
  });

  const {
    register,
    handleSubmit,
    reset,
    formState: { errors },
  } = useForm<ChangePasswordFormValues>({
    resolver: zodResolver(changePasswordSchema),
  });

  const passwordMutation = useMutation({
    mutationFn: (v: ChangePasswordFormValues) => accountApi.changePassword(v.currentPassword, v.newPassword),
    onSuccess: async (res) => {
      reset();
      notify(res.message, 'success');
      await logout();
      navigate('/login');
    },
    onError: (err) => {
      notify(err instanceof ApiError ? err.message : 'Erreur lors du changement de mot de passe.', 'error');
    },
  });

  const revokeMutation = useMutation({
    mutationFn: (id: string) => accountApi.revokeSession(id),
    onSuccess: () => {
      setRevokeSessionId(null);
      void queryClient.invalidateQueries({ queryKey: ['user-sessions'] });
      notify('Session révoquée.', 'success');
    },
    onError: (err) => {
      notify(err instanceof ApiError ? err.message : 'Révocation impossible.', 'error');
    },
  });

  return (
    <div className="space-y-8 max-w-3xl">
      <div>
        <h1 className="font-display text-2xl font-bold text-slate-900">Sécurité et sessions</h1>
        <p className="mt-1 text-sm text-slate-600">
          Renouvelez votre mot de passe ou révoquez vos appareils connectés.
        </p>
      </div>

      <section className="rounded-xl border border-slate-200 bg-white p-6">
        <h2 className="font-display text-base font-semibold text-slate-900">Modifier le mot de passe</h2>
        <form onSubmit={handleSubmit((v) => passwordMutation.mutate(v))} className="mt-5 space-y-4 max-w-md" noValidate>
          <FormInput
            label="Mot de passe actuel"
            htmlFor="sec-curr-pass"
            type="password"
            error={errors.currentPassword?.message}
            {...register('currentPassword')}
          />
          <FormInput
            label="Nouveau mot de passe"
            htmlFor="sec-new-pass"
            type="password"
            hint="12 caractères minimum avec majuscule, minuscule, chiffre et caractère spécial."
            error={errors.newPassword?.message}
            {...register('newPassword')}
          />
          <Button type="submit" loading={passwordMutation.isPending}>
            Mettre à jour et déconnecter les appareils
          </Button>
        </form>
      </section>

      <section className="rounded-xl border border-slate-200 bg-white p-6 space-y-4">
        <h2 className="font-display text-base font-semibold text-slate-900">Appareils et sessions actives</h2>
        {sessionsQuery.isLoading ? (
          <SkeletonRows rows={3} />
        ) : sessionsQuery.isError ? (
          <ErrorBanner message="Impossible de charger les sessions." onRetry={() => void sessionsQuery.refetch()} />
        ) : (sessionsQuery.data?.items ?? []).length === 0 ? (
          <p className="text-sm text-slate-500">Aucune session active répertoriée.</p>
        ) : (
          <ul className="divide-y divide-slate-100">
            {sessionsQuery.data?.items.map((session) => (
              <li key={session.id} className="flex items-center justify-between gap-4 py-3">
                <div>
                  <p className="text-sm font-medium text-slate-900">{session.deviceLabel}</p>
                  <p className="text-xs text-slate-500">
                    Créée le {formatDateShort(session.createdAt)} · Expire le {formatDateShort(session.expiresAt)}
                  </p>
                </div>
                <Button size="sm" variant="secondary" onClick={() => setRevokeSessionId(session.id)}>
                  Révoquer
                </Button>
              </li>
            ))}
          </ul>
        )}
      </section>

      <ConfirmDialog
        open={revokeSessionId !== null}
        title="Révoquer cette session ?"
        description="L'appareil utilisant cette session sera déconnecté lors du prochain rafraîchissement."
        confirmLabel="Révoquer"
        loading={revokeMutation.isPending}
        onCancel={() => setRevokeSessionId(null)}
        onConfirm={() => {
          if (revokeSessionId) {
            revokeMutation.mutate(revokeSessionId);
          }
        }}
      />
    </div>
  );
}
