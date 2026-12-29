import { useState } from 'react';
import { Link } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { billingApi, templateApi } from '@/api/endpoints';
import { formatCurrencyCents } from '@/utils/format';
import { Check, FileCheck2, FileText } from 'lucide-react';
import heroStudioImage from '@/assets/images/hero_career_studio_1797502165809.jpg';

export function HomePage() {
  const { t } = useTranslation();
  const [billingInterval, setBillingInterval] = useState<'monthly' | 'yearly'>('monthly');
  const [heroImageError, setHeroImageError] = useState(false);

  const templatesQuery = useQuery({
    queryKey: ['public-templates'],
    queryFn: () => templateApi.listPublic(),
  });

  const plansQuery = useQuery({
    queryKey: ['public-plans'],
    queryFn: () => billingApi.listPlans(),
  });

  const faqs = [
    {
      q: 'Pourquoi les exports ATS utilisent-ils une mise en page à une seule colonne ?',
      a: 'Les logiciels de suivi des candidatures (ATS) lisent le flux de texte séquentiellement. Une structure mono-colonne sans tableaux de mise en page ni zones de texte évite les inversions de paragraphes lors de l\'extraction automatique.',
    },
    {
      q: 'L\'assistant IA ajoute-t-il des compétences ou des expériences à mon insu ?',
      a: 'Non. L\'assistant travaille uniquement à partir des faits que vous avez saisis et confirmés. Chaque proposition est enregistrée en attente et nécessite votre validation, modification ou refus explicite.',
    },
    {
      q: 'Que devient ma photo lors de l\'export DOCX ou PDF ?',
      a: 'Si vous téléversez une photo, elle est réencodée côté serveur et visible uniquement dans l\'aperçu web. Elle est systématiquement exclue des exports DOCX et PDF ATS.',
    },
    {
      q: 'Puis-je exporter ou supprimer toutes mes données personnelles ?',
      a: 'Oui. Depuis votre espace Profil & RGPD, vous pouvez télécharger une archive JSON complète de vos données et supprimer définitivement votre compte.',
    },
  ];

  return (
    <div>
      {/* Hero Section */}
      <section className="border-b border-slate-200 bg-white">
        <div className="grid w-full items-center gap-6 px-4 py-5 sm:px-6 lg:grid-cols-12 lg:px-8 lg:py-6">
          <div className="flex flex-col justify-center lg:col-span-6">
            <p className="text-xs font-medium tracking-wide text-blue-800">
              Éditeur ATS · Exports DOCX & PDF vérifiés · Conformité RGPD
            </p>
            <h1 className="mt-2 font-display text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl lg:text-5xl text-balance">
              {t('hero.title')}
            </h1>
            <p className="mt-3 max-w-xl text-base leading-relaxed text-slate-600">
              {t('hero.subtitle')}
            </p>
            <div className="mt-5 flex flex-wrap items-center gap-3">
              <Link
                to="/register"
                className="inline-flex items-center justify-center rounded-lg bg-blue-800 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-900 whitespace-nowrap"
              >
                {t('hero.ctaPrimary')}
              </Link>
              <a
                href="#templates"
                className="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-800 hover:bg-slate-50 whitespace-nowrap"
              >
                {t('hero.ctaSecondary')}
              </a>
            </div>
          </div>

          <div className="lg:col-span-6">
            <div className="aspect-[16/9] w-full overflow-hidden rounded-xl border border-slate-200 bg-slate-100">
              {heroImageError ? (
                <div className="flex h-full w-full flex-col items-center justify-center gap-3 bg-gradient-to-br from-slate-100 via-white to-blue-50 p-6 text-center">
                  <div className="flex h-12 w-12 items-center justify-center rounded-xl border border-slate-200 bg-white text-blue-800">
                    <FileText className="h-6 w-6" aria-hidden="true" />
                  </div>
                  <p className="font-display text-sm font-semibold text-slate-900">
                    Poste de travail CV structuré ATS
                  </p>
                  <p className="max-w-xs text-xs text-slate-600">
                    Mise en page mono-colonne, analyse d'offres par mots-clés et export DOCX/PDF vérifié.
                  </p>
                </div>
              ) : (
                <img
                  src={heroStudioImage}
                  alt="Poste de travail avec CV structuré pour les systèmes de recrutement ATS"
                  referrerPolicy="no-referrer"
                  onError={() => setHeroImageError(true)}
                  className="h-full w-full object-cover"
                />
              )}
            </div>
          </div>
        </div>
      </section>

      {/* Capabilities */}
      <section id="features" className="w-full px-4 py-6 sm:px-6 lg:px-8">
        <div>
          <h2 className="font-display text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
            Conçu pour la lisibilité réelle des recruteurs et des parseurs
          </h2>
          <p className="mt-1 text-sm sm:text-base text-slate-600">
            Chaque composant du document suit des contrôles techniques reproductibles avant le téléchargement.
          </p>
        </div>

        <div className="mt-4 grid gap-4 md:grid-cols-12">
          <div className="rounded-xl border border-slate-200 bg-white p-5 md:col-span-7">
            <p className="text-xs font-medium text-slate-500">01. Éditeur & Contrôle post-export</p>
            <h3 className="mt-1 font-display text-lg font-semibold text-slate-900">
              Réextraction automatique du texte après génération
            </h3>
            <p className="mt-1.5 text-sm leading-relaxed text-slate-600">
              Après chaque génération DOCX (PHPWord) ou PDF (mPDF), le serveur réextrait le texte brut et vérifie la présence de vos coordonnées ainsi que l'ordre chronologique inverse de vos sections.
            </p>
          </div>

          <div className="rounded-xl border border-slate-200 bg-white p-5 md:col-span-5">
            <p className="text-xs font-medium text-slate-500">02. Analyse d'offres hybride</p>
            <h3 className="mt-1 font-display text-lg font-semibold text-slate-900">
              Couverture explicable des mots-clés
            </h3>
            <p className="mt-1.5 text-sm leading-relaxed text-slate-600">
              Distingue les compétences obligatoires des atouts souhaités et calcule un taux de couverture transparent, sans prétendre prédire une décision d'embauche.
            </p>
          </div>

          <div className="rounded-xl border border-slate-200 bg-white p-5 md:col-span-5">
            <p className="text-xs font-medium text-slate-500">03. Assistant IA factuel</p>
            <h3 className="mt-1 font-display text-lg font-semibold text-slate-900">
              Zéro invention de parcours
            </h3>
            <p className="mt-1.5 text-sm leading-relaxed text-slate-600">
              Transformez vos tâches en réalisations claires uniquement à partir de votre parcours réel. Chaque suggestion passe par votre validation explicite.
            </p>
          </div>

          <div className="rounded-xl border border-slate-200 bg-white p-5 md:col-span-7">
            <p className="text-xs font-medium text-slate-500">04. Espace Candidatures Premium</p>
            <h3 className="mt-1 font-display text-lg font-semibold text-slate-900">
              Suivi des candidatures, lettres et simulateur texte brut
            </h3>
            <p className="mt-1.5 text-sm leading-relaxed text-slate-600">
              Centralisez vos entreprises, dates d'entretien, lettres de motivation ciblées et inspectez le texte brut exactement tel qu'il est extrait du PDF.
            </p>
          </div>
        </div>
      </section>

      {/* Templates Catalog */}
      <section id="templates" className="border-y border-slate-200 bg-white py-6">
        <div className="w-full px-4 sm:px-6 lg:px-8">
          <div className="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
              <h2 className="font-display text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                Modèles optimisés pour la lecture ATS
              </h2>
              <p className="mt-1 text-sm text-slate-600">
                3 modèles gratuits accessibles immédiatement · Polices Arial et Calibri 10–12 pt · Une seule colonne.
              </p>
            </div>
            <Link to="/register" className="text-sm font-medium text-blue-800 hover:underline whitespace-nowrap">
              Tester un modèle
            </Link>
          </div>

          <div className="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {(templatesQuery.data?.items ?? [
              { code: 'ats-classic-serif', name: 'Classique Structuré', description: 'Mise en page sobre à une colonne.', requiredTier: 'FREE' },
              { code: 'ats-modern-clean', name: 'Moderne Épuré', description: 'Hiérarchie typographique nette.', requiredTier: 'FREE' },
              { code: 'ats-compact-pro', name: 'Compact Essentiel', description: 'Densité équilibrée pour profils confirmés.', requiredTier: 'FREE' },
            ]).map((tpl) => (
              <div key={tpl.code} className="flex flex-col justify-between rounded-xl border border-slate-200 bg-slate-50/50 p-4">
                <div>
                  <p className="text-xs font-medium text-slate-500">
                    Forfait {tpl.requiredTier === 'FREE' ? 'Gratuit' : tpl.requiredTier === 'PRO' ? 'Pro' : 'Premium'} · Mono-colonne
                  </p>
                  <h3 className="mt-1 font-display text-lg font-semibold text-slate-900">{tpl.name}</h3>
                  <p className="mt-1 text-sm text-slate-600 leading-relaxed">{tpl.description}</p>
                </div>
                <div className="mt-3 flex items-center gap-2 text-xs text-slate-600">
                  <FileCheck2 className="h-4 w-4 text-blue-800" aria-hidden="true" />
                  <span>Compatible DOCX & PDF texte</span>
                </div>
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* Pricing */}
      <section id="pricing" className="w-full px-4 py-6 sm:px-6 lg:px-8">
        <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
          <div>
            <h2 className="font-display text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
              Tarifs transparents et quotas clairs
            </h2>
            <p className="mt-1 text-sm text-slate-600">
              Paiements sécurisés via Stripe Checkout · Résiliation à tout moment.
            </p>
          </div>
          <div className="inline-flex rounded-lg border border-slate-200 bg-white p-1">
            <button
              type="button"
              onClick={() => setBillingInterval('monthly')}
              className={`rounded-md px-3 py-1.5 text-xs font-medium transition-colors ${
                billingInterval === 'monthly' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:text-slate-900'
              }`}
            >
              Mensuel
            </button>
            <button
              type="button"
              onClick={() => setBillingInterval('yearly')}
              className={`rounded-md px-3 py-1.5 text-xs font-medium transition-colors ${
                billingInterval === 'yearly' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:text-slate-900'
              }`}
            >
              Annuel (-17 %)
            </button>
          </div>
        </div>

        <div className="mt-4 grid gap-4 lg:grid-cols-3">
          {(plansQuery.data?.items ?? [
            {
              code: 'FREE',
              name: 'Gratuit',
              priceMonthlyCents: 0,
              priceYearlyCents: 0,
              currency: 'EUR',
              quotas: { RESUMES: 2, EXPORTS: 5, ANALYSES: 3, AI_REQUESTS: 3 },
              features: { all_templates: false, ai_assistant: false, application_tracking: false },
            },
            {
              code: 'PRO',
              name: 'Pro',
              priceMonthlyCents: 1490,
              priceYearlyCents: 14900,
              currency: 'EUR',
              quotas: { RESUMES: 15, EXPORTS: 50, ANALYSES: 30, AI_REQUESTS: 40 },
              features: { all_templates: true, ai_assistant: true, application_tracking: false },
            },
            {
              code: 'PREMIUM',
              name: 'Premium',
              priceMonthlyCents: 2990,
              priceYearlyCents: 29900,
              currency: 'EUR',
              quotas: { RESUMES: 100, EXPORTS: 300, ANALYSES: 200, AI_REQUESTS: 250 },
              features: { all_templates: true, ai_assistant: true, application_tracking: true },
            },
          ]).map((plan) => {
            const cents = billingInterval === 'yearly' ? plan.priceYearlyCents : plan.priceMonthlyCents;
            const isHighlighted = plan.code === 'PRO';
            return (
              <div
                key={plan.code}
                className={`flex flex-col justify-between rounded-xl border bg-white p-5 ${
                  isHighlighted ? 'border-blue-800' : 'border-slate-200'
                }`}
              >
                <div>
                  <p className="text-xs font-medium text-slate-500">
                    {plan.code === 'FREE' ? 'Pour démarrer' : plan.code === 'PRO' ? 'Pour candidatures actives' : 'Suivi complet'}
                  </p>
                  <h3 className="mt-1 font-display text-xl font-bold text-slate-900">{plan.name}</h3>
                  <div className="mt-2 flex items-baseline gap-1 font-mono tabular-nums">
                    <span className="text-3xl font-bold text-slate-900">
                      {formatCurrencyCents(cents, plan.currency)}
                    </span>
                    <span className="text-xs text-slate-500">
                      / {billingInterval === 'yearly' ? 'an' : 'mois'}
                    </span>
                  </div>

                  <ul className="mt-4 space-y-2 text-sm text-slate-700 border-t border-slate-100 pt-4">
                    <li className="flex items-center gap-2">
                      <Check className="h-4 w-4 text-blue-800 shrink-0" aria-hidden="true" />
                      <span className="tabular-nums">{plan.quotas.RESUMES ?? 0} CV actifs</span>
                    </li>
                    <li className="flex items-center gap-2">
                      <Check className="h-4 w-4 text-blue-800 shrink-0" aria-hidden="true" />
                      <span className="tabular-nums">{plan.quotas.EXPORTS ?? 0} exports DOCX/PDF par mois</span>
                    </li>
                    <li className="flex items-center gap-2">
                      <Check className="h-4 w-4 text-blue-800 shrink-0" aria-hidden="true" />
                      <span className="tabular-nums">{plan.quotas.ANALYSES ?? 0} analyses d'offres par mois</span>
                    </li>
                    <li className="flex items-center gap-2">
                      <Check className="h-4 w-4 text-blue-800 shrink-0" aria-hidden="true" />
                      <span>{plan.features.all_templates ? 'Tous les modèles ATS' : '3 modèles gratuits'}</span>
                    </li>
                    {plan.features.application_tracking && (
                      <li className="flex items-center gap-2">
                        <Check className="h-4 w-4 text-blue-800 shrink-0" aria-hidden="true" />
                        <span>Suivi candidatures, lettres & simulateur ATS</span>
                      </li>
                    )}
                  </ul>
                </div>

                <Link
                  to="/register"
                  className={`mt-5 inline-flex w-full items-center justify-center rounded-lg px-4 py-2 text-sm font-medium ${
                    isHighlighted
                      ? 'bg-blue-800 text-white hover:bg-blue-900'
                      : 'border border-slate-300 bg-white text-slate-900 hover:bg-slate-50'
                  }`}
                >
                  Choisir {plan.name}
                </Link>
              </div>
            );
          })}
        </div>
      </section>

      {/* FAQ */}
      <section id="faq" className="border-t border-slate-200 bg-white py-6">
        <div className="w-full px-4 sm:px-6 lg:px-8">
          <h2 className="font-display text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
            Questions fréquentes
          </h2>
          <dl className="mt-4 grid gap-4 md:grid-cols-2">
            {faqs.map((item) => (
              <div key={item.q} className="rounded-xl border border-slate-200 bg-slate-50/50 p-4">
                <dt className="font-display text-base font-semibold text-slate-900">{item.q}</dt>
                <dd className="mt-1.5 text-sm leading-relaxed text-slate-600">{item.a}</dd>
              </div>
            ))}
          </dl>
        </div>
      </section>
    </div>
  );
}
