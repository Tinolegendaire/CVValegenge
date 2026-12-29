import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { aiApi } from '@/api/endpoints';
import { ApiError } from '@/api/client';
import { useNotify } from '@/contexts/NotificationContext';
import { Button } from '@/components/Button';
import { FormInput, FormTextarea } from '@/components/FormField';
import type { AIProposalItem } from '@/types/api';

export function AiAssistantPanel({ resumeId }: { resumeId: string }) {
  const queryClient = useQueryClient();
  const { notify } = useNotify();

  const [mode, setMode] = useState<'GUIDED_IMPROVEMENT' | 'TAILOR_TO_OFFER'>('GUIDED_IMPROVEMENT');
  const [recentAchievements, setRecentAchievements] = useState('');
  const [keyMetrics, setKeyMetrics] = useState('');
  const [jobOfferText, setJobOfferText] = useState('');
  const [editingId, setEditingId] = useState<string | null>(null);
  const [modifiedText, setModifiedText] = useState('');

  const proposalsQuery = useQuery({
    queryKey: ['ai-proposals', resumeId],
    queryFn: () => aiApi.listProposals(resumeId),
  });

  const generateMutation = useMutation({
    mutationFn: () =>
      aiApi.generateProposals({
        resumeId,
        mode,
        questionnaire: {
          verifiedAchievementsByUser: recentAchievements,
          verifiedMeasurableResultsByUser: keyMetrics,
        },
        jobOfferText: jobOfferText || undefined,
      }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: ['ai-proposals', resumeId] });
      notify('Propositions générées en attente de votre validation.', 'success');
    },
    onError: (err) => {
      notify(err instanceof ApiError ? err.message : 'Erreur Assistant IA.', 'error');
    },
  });

  const resolveMutation = useMutation({
    mutationFn: (payload: { id: string; action: 'ACCEPT' | 'MODIFY' | 'REJECT'; text?: string }) =>
      aiApi.resolveProposal(payload.id, payload.action, payload.text),
    onSuccess: async () => {
      setEditingId(null);
      await queryClient.invalidateQueries({ queryKey: ['ai-proposals', resumeId] });
      await queryClient.invalidateQueries({ queryKey: ['resume', resumeId] });
      notify('Décision enregistrée.', 'success');
    },
    onError: (err) => {
      notify(err instanceof ApiError ? err.message : 'Action impossible.', 'error');
    },
  });

  const startModify = (p: AIProposalItem) => {
    setEditingId(p.id);
    setModifiedText(p.proposedContent);
  };

  return (
    <div className="space-y-6">
      <div className="rounded-lg border border-slate-200 bg-slate-50 p-4 text-xs leading-relaxed text-slate-700">
        <strong>Règle de véracité stricte :</strong> l'assistant reformule uniquement les faits que vous avez saisis ou confirmés ci-dessous. Aucune compétence, entreprise ou donnée chiffrée n'est inventée. Chaque suggestion reste en attente jusqu'à votre validation.
      </div>

      <form
        onSubmit={(e) => {
          e.preventDefault();
          generateMutation.mutate();
        }}
        className="space-y-4"
      >
        <div className="space-y-1.5">
          <label htmlFor="ai-mode" className="block text-sm font-medium text-slate-800">
            Objectif d'accompagnement
          </label>
          <select
            id="ai-mode"
            value={mode}
            onChange={(e) => setMode(e.target.value as 'GUIDED_IMPROVEMENT' | 'TAILOR_TO_OFFER')}
            className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
          >
            <option value="GUIDED_IMPROVEMENT">Reformuler et structurer mon parcours réel</option>
            <option value="TAILOR_TO_OFFER">Adapter le vocabulaire à une offre d'emploi (sans invention)</option>
          </select>
        </div>

        <FormTextarea
          label="Vos responsabilités et réalisations réelles à mettre en valeur"
          htmlFor="ai-achievements"
          rows={3}
          placeholder="Ex. Migration d'une API vers Symfony 7, encadrement de 2 développeurs juniors..."
          value={recentAchievements}
          onChange={(e) => setRecentAchievements(e.target.value)}
        />

        <FormInput
          label="Résultats mesurables confirmés (facultatif)"
          htmlFor="ai-metrics"
          placeholder="Ex. Temps de chargement réduit de 35 %, 99.9 % de disponibilité"
          value={keyMetrics}
          onChange={(e) => setKeyMetrics(e.target.value)}
        />

        {mode === 'TAILOR_TO_OFFER' && (
          <FormTextarea
            label="Offre d'emploi cible"
            htmlFor="ai-offer"
            rows={4}
            placeholder="Collez l'annonce complète ici..."
            value={jobOfferText}
            onChange={(e) => setJobOfferText(e.target.value)}
          />
        )}

        <Button type="submit" loading={generateMutation.isPending}>
          Générer des propositions à valider
        </Button>
      </form>

      <div className="space-y-4 border-t border-slate-200 pt-5">
        <h4 className="font-display text-sm font-semibold text-slate-900">
          Propositions générées ({proposalsQuery.data?.items.length ?? 0})
        </h4>

        {(proposalsQuery.data?.items ?? []).map((p) => (
          <div key={p.id} className="rounded-lg border border-slate-200 bg-white p-4 space-y-3">
            <div className="flex items-center justify-between text-xs text-slate-500">
              <span>Section : {p.targetSection}</span>
              <span className="font-medium text-slate-800">
                {p.status === 'PENDING'
                  ? 'En attente de validation'
                  : p.status === 'ACCEPTED'
                  ? 'Acceptée'
                  : p.status === 'MODIFIED'
                  ? 'Modifiée et appliquée'
                  : 'Refusée'}
              </span>
            </div>

            {p.originalContent && (
              <div className="rounded bg-slate-50 p-2.5 text-xs text-slate-600">
                <span className="font-semibold">Texte actuel :</span> {p.originalContent}
              </div>
            )}

            {editingId === p.id ? (
              <div className="space-y-2">
                <textarea
                  rows={4}
                  value={modifiedText}
                  onChange={(e) => setModifiedText(e.target.value)}
                  className="w-full rounded-lg border border-slate-300 p-2.5 text-sm"
                />
                <div className="flex gap-2">
                  <Button
                    size="sm"
                    onClick={() => resolveMutation.mutate({ id: p.id, action: 'MODIFY', text: modifiedText })}
                    loading={resolveMutation.isPending}
                  >
                    Appliquer ma version
                  </Button>
                  <Button size="sm" variant="secondary" onClick={() => setEditingId(null)}>
                    Annuler
                  </Button>
                </div>
              </div>
            ) : (
              <p className="text-sm leading-relaxed text-slate-900">
                {p.userModifiedContent ?? p.proposedContent}
              </p>
            )}

            <p className="text-xs text-slate-500">{p.rationale}</p>

            {p.status === 'PENDING' && editingId !== p.id && (
              <div className="flex flex-wrap gap-2 pt-1">
                <Button
                  size="sm"
                  onClick={() => resolveMutation.mutate({ id: p.id, action: 'ACCEPT' })}
                  loading={resolveMutation.isPending}
                >
                  Accepter
                </Button>
                <Button size="sm" variant="secondary" onClick={() => startModify(p)}>
                  Modifier
                </Button>
                <Button
                  size="sm"
                  variant="ghost"
                  onClick={() => resolveMutation.mutate({ id: p.id, action: 'REJECT' })}
                  loading={resolveMutation.isPending}
                >
                  Refuser
                </Button>
              </div>
            )}
          </div>
        ))}
      </div>
    </div>
  );
}
