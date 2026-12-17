import { useState } from 'react';
import { useMutation, useQuery } from '@tanstack/react-query';
import { Check } from 'lucide-react';
import { billingApi } from '@/api/endpoints';
import { ApiError } from '@/api/client';
import { useAuth } from '@/contexts/AuthContext';
import { useNotify } from '@/contexts/NotificationContext';
import { formatCurrencyCents, formatDateShort } from '@/utils/format';
import { Button } from '@/components/Button';
import { ConfirmDialog } from '@/components/ConfirmDialog';
import { ErrorBanner, SkeletonRows } from '@/components/StateViews';

export function BillingPage() {
  const { user, reloadUser } = useAuth();
  const { notify } = useNotify();
  const [interval, setInterval] = useState<'monthly' | 'yearly'>('monthly');
  const [cancelOpen, setCancelOpen] = useState(false);

  const plansQuery = useQuery({
    queryKey: ['plans'],
    queryFn: () => billingApi.listPlans(),
  });

  const subQuery = useQuery({
    queryKey: ['subscription-current'],
    queryFn: () => billingApi.currentSubscription(),
  });

  const historyQuery = useQuery({
    queryKey: ['payments-history'],
    queryFn: () => billingApi.paymentHistory(),
  });

  const checkoutMutation = useMutation({
    mutationFn: (planCode: 'PRO' | 'PREMIUM') => billingApi.createCheckout(planCode, interval),
    onSuccess: (res) => {
      window.location.assign(res.checkoutUrl);
    },
    onError: (err) => {
      notify(err instanceof ApiError ? err.message : 'Impossible d\'ouvrir Stripe Checkout.', 'error');
    },
  });

  const cancelMutation = useMutation({
    mutationFn: () => billingApi.cancelSubscription(),
    onSuccess: (res) => {
      setCancelOpen(false);
      void subQuery.refetch();
      void reloadUser();
      notify(res.message, 'success');
    },
    onError: (err) => {
      notify(err instanceof ApiError ? err.message : 'Résiliation impossible.', 'error');
    },
  });

  const currentPlanCode = subQuery.data?.planCode ?? user?.subscription.planCode ?? 'FREE';
  const isPaid = currentPlanCode !== 'FREE';

  return (
    <div className="space-y-8">
      <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 className="font-display text-2xl font-bold text-slate-900">Abonnement et facturation</h1>
          <p className="mt-1 text-sm text-slate-600">
            Paiements sécurisés via Stripe Checkout. Activation confirmée uniquement après validation serveur du webhook.
          </p>
        </div>

        <div className="inline-flex rounded-lg border border-slate-200 bg-white p-1">
          <button
            type="button"
            onClick={() => setInterval('monthly')}
            className={`rounded-md px-3 py-1.5 text-xs font-medium ${
              interval === 'monthly' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:text-slate-900'
            }`}
          >
            Mensuel
          </button>
          <button
            type="button"
            onClick={() => setInterval('yearly')}
            className={`rounded-md px-3 py-1.5 text-xs font-medium ${
              interval === 'yearly' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:text-slate-900'
            }`}
          >
            Annuel
          </button>
        </div>
      </div>

      {/* Current subscription card */}
      <section className="rounded-xl border border-slate-200 bg-white p-6">
        <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <p className="text-xs font-medium text-slate-500">Forfait actif</p>
            <h2 className="mt-1 font-display text-xl font-bold text-slate-900">
              {subQuery.data?.planName ?? user?.subscription.planName} ({subQuery.data?.status ?? user?.subscription.status})
            </h2>
            {subQuery.data?.endsAt && (
              <p className="mt-1 text-xs text-slate-600">
                {subQuery.data.cancelAtPeriodEnd
                  ? `Résiliation programmée le ${formatDateShort(subQuery.data.endsAt)}`
                  : `Prochaine échéance le ${formatDateShort(subQuery.data.endsAt)}`}
              </p>
            )}
          </div>
          {isPaid && !subQuery.data?.cancelAtPeriodEnd && (
            <Button variant="secondary" onClick={() => setCancelOpen(true)}>
              Résilier à l'échéance
            </Button>
          )}
        </div>
      </section>

      {/* Plan selection */}
      {plansQuery.isLoading ? (
        <SkeletonRows rows={3} />
      ) : plansQuery.isError ? (
        <ErrorBanner message="Impossible de charger les forfaits." onRetry={() => void plansQuery.refetch()} />
      ) : (
        <div className="grid gap-6 lg:grid-cols-3">
          {plansQuery.data?.items.map((plan) => {
            const isCurrent = plan.code === currentPlanCode;
            const priceCents = interval === 'yearly' ? plan.priceYearlyCents : plan.priceMonthlyCents;

            return (
              <div
                key={plan.id}
                className={`flex flex-col justify-between rounded-xl border bg-white p-6 ${
                  plan.code === 'PRO' ? 'border-blue-800' : 'border-slate-200'
                }`}
              >
                <div>
                  <div className="flex items-center justify-between">
                    <h3 className="font-display text-lg font-bold text-slate-900">{plan.name}</h3>
                    {isCurrent && <span className="text-xs font-semibold text-blue-800">Actif</span>}
                  </div>
                  <p className="mt-3 font-mono text-3xl font-bold text-slate-900 tabular-nums">
                    {formatCurrencyCents(priceCents, plan.currency)}
                    <span className="text-xs font-normal text-slate-500">
                      /{interval === 'yearly' ? 'an' : 'mois'}
                    </span>
                  </p>

                  <ul className="mt-6 space-y-2.5 text-sm text-slate-700">
                    <li className="flex items-center gap-2">
                      <Check className="h-4 w-4 shrink-0 text-emerald-700" aria-hidden="true" />
                      <span>{plan.quotas.RESUMES ?? 0} CV actifs</span>
                    </li>
                    <li className="flex items-center gap-2">
                      <Check className="h-4 w-4 shrink-0 text-emerald-700" aria-hidden="true" />
                      <span>{plan.quotas.EXPORTS ?? 0} exports DOCX/PDF par mois</span>
                    </li>
                    <li className="flex items-center gap-2">
                      <Check className="h-4 w-4 shrink-0 text-emerald-700" aria-hidden="true" />
                      <span>{plan.quotas.ANALYSES ?? 0} analyses d'offres par mois</span>
                    </li>
                    <li className="flex items-center gap-2">
                      <Check className="h-4 w-4 shrink-0 text-emerald-700" aria-hidden="true" />
                      <span>{plan.quotas.AI_REQUESTS ?? 0} requêtes Assistant IA</span>
                    </li>
                    {plan.features.application_tracking && (
                      <li className="flex items-center gap-2">
                        <Check className="h-4 w-4 shrink-0 text-emerald-700" aria-hidden="true" />
                        <span>Suivi des candidatures et lettres IA</span>
                      </li>
                    )}
                  </ul>
                </div>

                <div className="mt-6 pt-4 border-t border-slate-100">
                  {plan.code === 'FREE' || isCurrent ? (
                    <Button variant="secondary" className="w-full" disabled>
                      {isCurrent ? 'Forfait actuel' : 'Inclus par défaut'}
                    </Button>
                  ) : (
                    <Button
                      className="w-full"
                      loading={checkoutMutation.isPending}
                      onClick={() => checkoutMutation.mutate(plan.code as 'PRO' | 'PREMIUM')}
                    >
                      Choisir {plan.name}
                    </Button>
                  )}
                </div>
              </div>
            );
          })}
        </div>
      )}

      {/* Payment history */}
      <section className="rounded-xl border border-slate-200 bg-white p-6">
        <h2 className="font-display text-base font-semibold text-slate-900">Historique des paiements</h2>
        <div className="mt-4">
          {historyQuery.isLoading ? (
            <SkeletonRows rows={3} />
          ) : (historyQuery.data?.items ?? []).length === 0 ? (
            <p className="text-sm text-slate-500">Aucun paiement enregistré.</p>
          ) : (
            <table className="w-full text-left text-sm">
              <thead className="border-b border-slate-200 text-xs font-semibold uppercase text-slate-500">
                <tr>
                  <th className="py-2.5">Date</th>
                  <th className="py-2.5">Montant</th>
                  <th className="py-2.5">Statut</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {historyQuery.data?.items.map((p) => (
                  <tr key={p.id}>
                    <td className="py-3 text-slate-700">{formatDateShort(p.paidAt)}</td>
                    <td className="py-3 font-mono tabular-nums text-slate-900">
                      {formatCurrencyCents(p.amountCents, p.currency)}
                    </td>
                    <td className="py-3 text-slate-700">{p.status}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          )}
        </div>
      </section>

      <ConfirmDialog
        open={cancelOpen}
        title="Résilier votre abonnement ?"
        description="Votre forfait restera actif jusqu'à la fin de la période déjà facturée, puis repassera automatiquement au forfait Gratuit sans perte de vos CV."
        confirmLabel="Confirmer la résiliation"
        loading={cancelMutation.isPending}
        onCancel={() => setCancelOpen(false)}
        onConfirm={() => cancelMutation.mutate()}
      />
    </div>
  );
}
