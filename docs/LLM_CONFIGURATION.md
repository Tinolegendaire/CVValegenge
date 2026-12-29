# Configuration et gouvernance de l'Intelligence Artificielle (LLM)

## 1. Abstraction multi-fournisseurs

Le module `AiAssistant` repose sur l'interface `App\Modules\AiAssistant\Domain\Service\LlmProviderInterface` :
- `GeminiLlmAdapter` (`LLM_PROVIDER=gemini`)
- `OpenAiLlmAdapter` (`LLM_PROVIDER=openai`)

Configurez les variables dans `backend/.env.local` :
```dotenv
LLM_PROVIDER=gemini
GEMINI_API_KEY=votre_cle_serveur
GEMINI_MODEL=gemini-2.5-flash
```
Les appels s'effectuent **uniquement côté serveur** via Symfony HttpClient avec timeout strict. Aucune clé API n'est exposée au navigateur.

## 2. Garanties anti-hallucination et anti-injection

1. **Consentement RGPD explicite** : aucun texte de CV n'est envoyé au LLM si `user_profiles.consent_ai_at` est nul.
2. **Faits stricts** : le prompt système interdit l'invention de compétences, d'entreprises, de diplômes ou de statistiques absentes des faits saisis par le candidat.
3. **Validation humaine obligatoire** : toute génération produit une entité `AIProposal` au statut `PENDING`. Le CV n'est modifié que si l'utilisateur clique explicitement sur **Accepter** ou **Modifier** (`PATCH /api/v1/ai/proposals/{id}/resolve`).
4. **Isolation des offres d'emploi** : les annonces collées sont nettoyées par `PromptInjectionGuard` et encapsulées dans des balises `<untrusted_job_offer>...</untrusted_job_offer>` traitées comme données passives.
