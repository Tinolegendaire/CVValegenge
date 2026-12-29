import { useParams } from 'react-router-dom';

export function LegalPage() {
  const { doc } = useParams<{ doc: string }>();
  const isPrivacy = doc === 'privacy';

  return (
    <div className="mx-auto max-w-4xl px-6 py-10">
      <article className="rounded-xl border border-slate-200 bg-white p-8 space-y-5">
        <h1 className="font-display text-2xl font-bold text-slate-900">
          {isPrivacy ? 'Politique de confidentialité et RGPD' : 'Conditions générales d\'utilisation'}
        </h1>
        {isPrivacy ? (
          <div className="space-y-4 text-sm leading-relaxed text-slate-700">
            <p>
              ProfilATS collecte uniquement les données strictement nécessaires à la création, l'analyse et l'export de vos CV et candidatures.
            </p>
            <h2 className="font-display text-base font-semibold text-slate-900">Durées de conservation</h2>
            <p>
              Vos CV, analyses et candidatures sont conservés tant que votre compte est actif. Lors d'une suppression de compte depuis l'espace Profil & RGPD, vos données personnelles sont anonymisées et vos jetons de session révoqués immédiatement. Les pièces comptables de facturation sont conservées de manière anonymisée conformément aux obligations légales.
            </p>
            <h2 className="font-display text-base font-semibold text-slate-900">Traitement par l'assistant IA</h2>
            <p>
              Aucun contenu de CV n'est transmis au fournisseur LLM sans votre consentement explicite activable ou révocable à tout moment dans votre profil. Aucune donnée personnelle n'est stockée dans les journaux techniques applicatifs ni dans le stockage local du navigateur.
            </p>
          </div>
        ) : (
          <div className="space-y-4 text-sm leading-relaxed text-slate-700">
            <p>
              L'utilisation de ProfilATS est soumise au respect des présentes conditions. Les scores de couverture de mots-clés et le simulateur de lecture ATS sont des outils d'aide technique et ne constituent ni une garantie de compatibilité universelle avec tous les logiciels de recrutement, ni une promesse d'embauche.
            </p>
            <p>
              Les abonnements Pro et Premium sont facturés de manière récurrente via Stripe Checkout et peuvent être résiliés à tout moment avant la fin de la période en cours.
            </p>
          </div>
        )}
      </article>
    </div>
  );
}
