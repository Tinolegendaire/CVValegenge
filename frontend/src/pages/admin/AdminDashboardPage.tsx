import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { adminApi, billingApi } from '@/api/endpoints';
import { ApiError } from '@/api/client';
import { useNotify } from '@/contexts/NotificationContext';
import { useDebouncedValue } from '@/hooks/useDebouncedValue';
import { formatCurrencyCents, formatDateShort } from '@/utils/format';
import { Button } from '@/components/Button';
import { ConfirmDialog } from '@/components/ConfirmDialog';
import { FormInput } from '@/components/FormField';
import { ErrorBanner, SkeletonRows } from '@/components/StateViews';
import type { PlanTier } from '@/types/api';

type AdminTab = 'stats' | 'users' | 'templates' | 'plans' | 'keywords' | 'audit';

export function AdminDashboardPage() {
  const { notify } = useNotify();
  const queryClient = useQueryClient();
  const [tab, setTab] = useState<AdminTab>('stats');
  const [userSearch, setUserSearch] = useState('');
  const debouncedSearch = useDebouncedValue(userSearch, 300);

  const [suspendTarget, setSuspendTarget] = useState<{ id: string; email: string } | null>(null);
  const [kwName, setKwName] = useState('');
  const [kwCategory, setKwCategory] = useState('HARD_SKILL');
  const [kwAliases, setKwAliases] = useState('');

  const statsQuery = useQuery({
    queryKey: ['admin-stats'],
    queryFn: () => adminApi.stats(),
    enabled: tab === 'stats',
  });

  const usersQuery = useQuery({
    queryKey: ['admin-users', debouncedSearch],
    queryFn: () => adminApi.listUsers(debouncedSearch || undefined),
    enabled: tab === 'users',
  });

  const templatesQuery = useQuery({
    queryKey: ['admin-templates'],
    queryFn: () => adminApi.listTemplates(),
    enabled: tab === 'templates',
  });

  const plansQuery = useQuery({
    queryKey: ['plans'],
    queryFn: () => billingApi.listPlans(),
    enabled: tab === 'plans',
  });

  const keywordsQuery = useQuery({
    queryKey: ['admin-keywords'],
    queryFn: () => adminApi.listKeywords(),
    enabled: tab === 'keywords',
  });

  const auditQuery = useQuery({
    queryKey: ['admin-audit-logs'],
    queryFn: () => adminApi.listAuditLogs(),
    enabled: tab === 'audit',
  });

  const suspendMutation = useMutation({
    mutationFn: (id: string) => adminApi.suspendUser(id, 'Décision administrative'),
    onSuccess: () => {
      setSuspendTarget(null);
      void queryClient.invalidateQueries({ queryKey: ['admin-users'] });
      notify('Compte suspendu et sessions révoquées.', 'success');
    },
    onError: (err) => notify(err instanceof ApiError ? err.message : 'Erreur.', 'error'),
  });

  const reactivateMutation = useMutation({
    mutationFn: (id: string) => adminApi.reactivateUser(id),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['admin-users'] });
      notify('Compte réactivé.', 'success');
    },
    onError: (err) => notify(err instanceof ApiError ? err.message : 'Erreur.', 'error'),
  });

  const updateTemplateMutation = useMutation({
    mutationFn: ({ id, payload }: { id: string; payload: Record<string, unknown> }) =>
      adminApi.updateTemplate(id, payload),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['admin-templates'] });
      notify('Modèle mis à jour.', 'success');
    },
    onError: (err) => notify(err instanceof ApiError ? err.message : 'Erreur.', 'error'),
  });

  const updatePlanMutation = useMutation({
    mutationFn: ({ code, payload }: { code: string; payload: Record<string, unknown> }) =>
      adminApi.updatePlan(code, payload),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['plans'] });
      notify('Quotas du plan enregistrés.', 'success');
    },
    onError: (err) => notify(err instanceof ApiError ? err.message : 'Erreur.', 'error'),
  });

  const createKeywordMutation = useMutation({
    mutationFn: () =>
      adminApi.createKeyword({
        canonicalName: kwName.trim(),
        category: kwCategory,
        aliases: kwAliases
          .split(',')
          .map((s) => s.trim())
          .filter(Boolean),
      }),
    onSuccess: () => {
      setKwName('');
      setKwAliases('');
      void queryClient.invalidateQueries({ queryKey: ['admin-keywords'] });
      notify('Mot-clé ajouté à la taxonomie.', 'success');
    },
    onError: (err) => notify(err instanceof ApiError ? err.message : 'Erreur.', 'error'),
  });

  const tabs: Array<{ id: AdminTab; label: string }> = [
    { id: 'stats', label: 'Statistiques' },
    { id: 'users', label: 'Utilisateurs' },
    { id: 'templates', label: 'Modèles ATS' },
    { id: 'plans', label: 'Forfaits & Quotas' },
    { id: 'keywords', label: 'Mots-clés ATS' },
    { id: 'audit', label: 'Journal d\'audit' },
  ];

  return (
    <div className="space-y-6">
      <div>
        <h1 className="font-display text-2xl font-bold text-slate-900">Administration Back-Office</h1>
        <p className="mt-1 text-sm text-slate-600">
          Gouvernance des comptes, modèles, quotas et traçabilité immuable des actions sensibles.
        </p>
      </div>

      <div className="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
        {tabs.map((t) => (
          <button
            key={t.id}
            type="button"
            onClick={() => setTab(t.id)}
            className={`rounded-lg px-3.5 py-2 text-xs font-medium ${
              tab === t.id ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50'
            }`}
          >
            {t.label}
          </button>
        ))}
      </div>

      {tab === 'stats' && (
        statsQuery.isLoading ? (
          <SkeletonRows rows={3} />
        ) : statsQuery.isError ? (
          <ErrorBanner message="Accès refusé ou erreur de chargement." onRetry={() => void statsQuery.refetch()} />
        ) : (
          <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            {[
              { label: 'Utilisateurs', value: statsQuery.data?.totalUsers ?? 0 },
              { label: 'Comptes actifs', value: statsQuery.data?.activeUsers ?? 0 },
              { label: 'CV créés', value: statsQuery.data?.totalResumes ?? 0 },
              { label: 'Analyses', value: statsQuery.data?.totalAnalyses ?? 0 },
              { label: 'Revenus encaissés', value: formatCurrencyCents(statsQuery.data?.totalRevenueCents ?? 0) },
            ].map((item) => (
              <div key={item.label} className="rounded-xl border border-slate-200 bg-white p-5">
                <p className="text-xs font-medium text-slate-500">{item.label}</p>
                <p className="mt-2 font-mono text-2xl font-bold text-slate-900 tabular-nums">{item.value}</p>
              </div>
            ))}
          </div>
        )
      )}

      {tab === 'users' && (
        <div className="space-y-4">
          <div className="max-w-sm">
            <FormInput
              label="Rechercher par e-mail"
              htmlFor="admin-user-search"
              placeholder="Filtrer les utilisateurs…"
              value={userSearch}
              onChange={(e) => setUserSearch(e.target.value)}
            />
          </div>

          {usersQuery.isLoading ? (
            <SkeletonRows rows={4} />
          ) : usersQuery.isError ? (
            <ErrorBanner message="Impossible de charger la liste des utilisateurs." />
          ) : (
            <div className="overflow-x-auto rounded-xl border border-slate-200 bg-white">
              <table className="w-full text-left text-sm">
                <thead className="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                  <tr>
                    <th className="px-4 py-3">E-mail / Nom</th>
                    <th className="px-4 py-3">Statut</th>
                    <th className="px-4 py-3">Forfait</th>
                    <th className="px-4 py-3">Inscrit le</th>
                    <th className="px-4 py-3 text-right">Actions</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {usersQuery.data?.items.map((u) => (
                    <tr key={u.id}>
                      <td className="px-4 py-3">
                        <p className="font-medium text-slate-900">{u.email}</p>
                        <p className="text-xs text-slate-500">{u.fullName || '—'}</p>
                      </td>
                      <td className="px-4 py-3 text-xs font-medium text-slate-700">{u.status}</td>
                      <td className="px-4 py-3 text-xs text-slate-700">{u.planCode}</td>
                      <td className="px-4 py-3 text-xs text-slate-500">{formatDateShort(u.createdAt)}</td>
                      <td className="px-4 py-3 text-right">
                        {u.status === 'ACTIVE' ? (
                          <Button
                            size="sm"
                            variant="danger"
                            onClick={() => setSuspendTarget({ id: u.id, email: u.email })}
                          >
                            Suspendre
                          </Button>
                        ) : u.status === 'SUSPENDED' ? (
                          <Button
                            size="sm"
                            variant="secondary"
                            loading={reactivateMutation.isPending}
                            onClick={() => reactivateMutation.mutate(u.id)}
                          >
                            Réactiver
                          </Button>
                        ) : (
                          <span className="text-xs text-slate-400">—</span>
                        )}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>
      )}

      {tab === 'templates' && (
        templatesQuery.isLoading ? (
          <SkeletonRows rows={4} />
        ) : (
          <div className="grid gap-4 md:grid-cols-2">
            {templatesQuery.data?.items.map((tpl) => (
              <div key={tpl.id} className="rounded-xl border border-slate-200 bg-white p-5 space-y-3">
                <div className="flex items-start justify-between gap-3">
                  <div>
                    <h3 className="font-display text-base font-semibold text-slate-900">{tpl.name}</h3>
                    <p className="text-xs text-slate-500">{tpl.code}</p>
                  </div>
                  <Button
                    size="sm"
                    variant={tpl.isActive ? 'secondary' : 'primary'}
                    onClick={() =>
                      updateTemplateMutation.mutate({
                        id: tpl.id,
                        payload: { isActive: !tpl.isActive },
                      })
                    }
                  >
                    {tpl.isActive ? 'Désactiver' : 'Activer'}
                  </Button>
                </div>
                <p className="text-xs text-slate-600">{tpl.description}</p>
                <div className="flex items-center gap-2 pt-2">
                  <label className="text-xs font-medium text-slate-700">Palier requis :</label>
                  <select
                    value={tpl.requiredTier}
                    onChange={(e) =>
                      updateTemplateMutation.mutate({
                        id: tpl.id,
                        payload: { requiredTier: e.target.value as PlanTier },
                      })
                    }
                    className="rounded border border-slate-300 bg-white px-2.5 py-1 text-xs"
                  >
                    <option value="FREE">FREE</option>
                    <option value="PRO">PRO</option>
                    <option value="PREMIUM">PREMIUM</option>
                  </select>
                </div>
              </div>
            ))}
          </div>
        )
      )}

      {tab === 'plans' && (
        plansQuery.isLoading ? (
          <SkeletonRows rows={3} />
        ) : (
          <div className="grid gap-4 lg:grid-cols-3">
            {plansQuery.data?.items.map((plan) => (
              <div key={plan.id} className="rounded-xl border border-slate-200 bg-white p-5 space-y-4">
                <div>
                  <h3 className="font-display text-base font-bold text-slate-900">
                    {plan.name} ({plan.code})
                  </h3>
                  <p className="text-xs text-slate-500">
                    {formatCurrencyCents(plan.priceMonthlyCents, plan.currency)}/mois · {formatCurrencyCents(plan.priceYearlyCents, plan.currency)}/an
                  </p>
                </div>
                <div className="space-y-2 text-xs">
                  {Object.entries(plan.quotas).map(([qKey, qVal]) => (
                    <div key={qKey} className="flex items-center justify-between gap-2">
                      <span className="font-mono text-slate-600">{qKey}</span>
                      <input
                        type="number"
                        defaultValue={qVal}
                        min={0}
                        onBlur={(e) => {
                          const nextVal = Number.parseInt(e.target.value, 10);
                          if (!Number.isNaN(nextVal) && nextVal !== qVal) {
                            updatePlanMutation.mutate({
                              code: plan.code,
                              payload: { quotas: { ...plan.quotas, [qKey]: nextVal } },
                            });
                          }
                        }}
                        className="w-24 rounded border border-slate-300 px-2 py-1 text-right font-mono tabular-nums"
                      />
                    </div>
                  ))}
                </div>
              </div>
            ))}
          </div>
        )
      )}

      {tab === 'keywords' && (
        <div className="grid gap-6 lg:grid-cols-[340px_1fr]">
          <form
            onSubmit={(e) => {
              e.preventDefault();
              createKeywordMutation.mutate();
            }}
            className="rounded-xl border border-slate-200 bg-white p-5 space-y-4 self-start"
          >
            <h2 className="font-display text-base font-semibold text-slate-900">Ajouter un mot-clé</h2>
            <FormInput
              label="Nom canonique"
              htmlFor="kw-name"
              required
              value={kwName}
              onChange={(e) => setKwName(e.target.value)}
            />
            <div className="space-y-1.5">
              <label htmlFor="kw-cat" className="block text-sm font-medium text-slate-800">
                Catégorie
              </label>
              <select
                id="kw-cat"
                value={kwCategory}
                onChange={(e) => setKwCategory(e.target.value)}
                className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
              >
                <option value="HARD_SKILL">HARD_SKILL</option>
                <option value="SOFT_SKILL">SOFT_SKILL</option>
                <option value="CERTIFICATION">CERTIFICATION</option>
              </select>
            </div>
            <FormInput
              label="Synonymes (séparés par virgule)"
              htmlFor="kw-aliases"
              placeholder="k8s, kube"
              value={kwAliases}
              onChange={(e) => setKwAliases(e.target.value)}
            />
            <Button type="submit" className="w-full" loading={createKeywordMutation.isPending}>
              Ajouter
            </Button>
          </form>

          <div className="rounded-xl border border-slate-200 bg-white p-5">
            {keywordsQuery.isLoading ? (
              <SkeletonRows rows={4} />
            ) : (
              <ul className="divide-y divide-slate-100 text-sm">
                {keywordsQuery.data?.items.map((k) => (
                  <li key={k.id} className="flex items-center justify-between py-2.5">
                    <div>
                      <span className="font-semibold text-slate-900">{k.canonicalName}</span>
                      <span className="ml-2 text-xs text-slate-500">{k.category}</span>
                    </div>
                    <span className="text-xs text-slate-500">{k.aliases.join(', ') || '—'}</span>
                  </li>
                ))}
              </ul>
            )}
          </div>
        </div>
      )}

      {tab === 'audit' && (
        auditQuery.isLoading ? (
          <SkeletonRows rows={5} />
        ) : (
          <div className="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table className="w-full text-left text-xs">
              <thead className="border-b border-slate-200 bg-slate-50 font-semibold uppercase text-slate-600">
                <tr>
                  <th className="px-4 py-3">Date</th>
                  <th className="px-4 py-3">Action</th>
                  <th className="px-4 py-3">Ressource</th>
                  <th className="px-4 py-3">Sévérité</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {auditQuery.data?.items.map((log) => (
                  <tr key={log.id}>
                    <td className="px-4 py-2.5 font-mono text-slate-600">{formatDateShort(log.createdAt)}</td>
                    <td className="px-4 py-2.5 font-mono font-medium text-slate-900">{log.action}</td>
                    <td className="px-4 py-2.5 text-slate-700">{log.resourceType}</td>
                    <td className="px-4 py-2.5 font-medium text-slate-700">{log.severity}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )
      )}

      <ConfirmDialog
        open={suspendTarget !== null}
        title="Suspendre ce compte utilisateur ?"
        description={`Le compte ${suspendTarget?.email ?? ''} sera immédiatement suspendu et toutes ses sessions actives seront révoquées.`}
        confirmLabel="Suspendre"
        loading={suspendMutation.isPending}
        onCancel={() => setSuspendTarget(null)}
        onConfirm={() => {
          if (suspendTarget) {
            suspendMutation.mutate(suspendTarget.id);
          }
        }}
      />
    </div>
  );
}
