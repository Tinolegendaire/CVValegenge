import { useEffect, useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { billingApi } from '@/api/endpoints';
import { useAuth } from '@/contexts/AuthContext';
import { Button } from '@/components/Button';

export function BillingReturnPage() {
  const [params] = useSearchParams();
  const sessionId = params.get('session_id') ?? '';
  const cancelled = params.get('canceled') === '1' || params.get('cancelled') === 'true';
  const { reloadUser } = useAuth();

  const [state, setState] = useState<'polling' | 'confirmed' | 'pending' | 'cancelled'>(
    cancelled ? 'cancelled' : 'polling'
  );
  const [planName, setPlanName] = useState<string>('');

  useEffect(() => {
    if (cancelled || !sessionId) {
      if (!cancelled) {
        setState('pending');
      }
      return;
    }

    let active = true;
    let attempts = 0;

    const poll = async () => {
      try {
        const res = await billingApi.checkoutStatus(sessionId);
        if (!active) {
          return;
        }
        setPlanName(res.activePlanName);
        if (res.confirmed) {
          await reloadUser();
          setState('confirmed');
          return;
        }
      } catch {
        // Keep polling briefly while webhook is processed asynchronously
      }

      attempts += 1;
      if (attempts < 8 && active) {
        window.setTimeout(() => void poll(), 2000);
      } else if (active) {
        setState('pending');
      }
    };

    void poll();

    return () => {
      active = false;
    };
  }, [cancelled, sessionId, reloadUser]);

  return (
    <div className="mx-auto max-w-lg py-12">
      <div className="rounded-xl border border-slate-200 bg-white p-8 text-center space-y-4">
        {state === 'cancelled' && (
          <>
            <h1 className="font-display text-xl font-bold text-slate-900">Paiement annulé</h1>
            <p className="text-sm text-slate-600">
              Aucun débit n'a été effectué. Votre forfait actuel reste inchangé.
            </p>
          </>
        )}

        {state === 'polling' && (
          <>
            <h1 className="font-display text-xl font-bold text-slate-900">Confirmation du paiement en cours</h1>
            <p className="text-sm text-slate-600">
              Nous vérifions la réception du webhook Stripe côté serveur avant d'activer vos nouveaux quotas…
            </p>
          </>
        )}

        {state === 'confirmed' && (
          <>
            <h1 className="font-display text-xl font-bold text-emerald-900">Abonnement activé</h1>
            <p className="text-sm text-slate-700">
              Votre forfait <strong>{planName}</strong> est désormais actif et vos quotas ont été mis à jour.
            </p>
          </>
        )}

        {state === 'pending' && (
          <>
            <h1 className="font-display text-xl font-bold text-slate-900">Traitement Stripe en attente</h1>
            <p className="text-sm text-slate-600">
              Le paiement est en cours de confirmation par Stripe. Vos droits seront activés automatiquement dès réception du webhook signé.
            </p>
          </>
        )}

        <div className="pt-4 flex justify-center gap-3">
          <Link to="/app/billing">
            <Button variant="secondary">Retour à l'abonnement</Button>
          </Link>
          <Link to="/app/resumes">
            <Button>Accéder à mes CV</Button>
          </Link>
        </div>
      </div>
    </div>
  );
}
