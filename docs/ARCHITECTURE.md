# Architecture technique de ProfilATS

## 1. Backend : Architecture modulaire (Clean Architecture / DDD pragmatique)

Le backend Symfony 7.4 sous `backend/src/Modules/` est découpé par domaines fonctionnels indépendants, chacun structuré en 4 couches strictes (`Domain`, `Application`, `Infrastructure`, `Presentation`) :

- **`Identity`** : utilisateurs (`User`, `UserProfile`), rôles/permissions RBAC (`Role`, `Permission`), gestion des tokens JWT RS256 (`JwtTokenManager`), rotation des Refresh Tokens (`RefreshTokenManager`), export et anonymisation RGPD (`AccountController`).
- **`Template`** : catalogue de modèles ATS (`ResumeTemplate`) avec paliers `FREE`, `PRO`, `PREMIUM` et mise en cache Redis.
- **`Resume`** : CV (`Resume`), versions immuables (`ResumeVersion`), sections ordonnées (`ResumeSection`), expériences, formations, compétences, certifications, langues, projets, upload photo sécurisé hors `public/` (`SecurePhotoUploadService`) et contrôle d'accès `ResumeVoter`.
- **`DocumentExport`** : modèle canonique ATS (`RenderableResume`), générateurs `PhpWordExporter` (DOCX) et `MpdfExporter` (PDF texte), vérificateur automatique post-export `AtsPostExportVerifier` + simulateur de lecture brute.
- **`JobAnalysis`** : taxonomie de mots-clés (`Keyword`), offres analysées (`JobOffer`), extracteur déterministe (`DeterministicOfferExtractor`), analyseur hybride (`JobAnalysisService`) avec score de couverture explicable.
- **`AiAssistant`** : abstraction LLM (`LlmProviderInterface`, `GeminiLlmAdapter`, `OpenAiLlmAdapter`), protection anti-injection `<untrusted_job_offer>` (`PromptInjectionGuard`), flux de propositions `AIProposal` imposant `ACCEPT` / `MODIFY` / `REJECT` par le candidat.
- **`CareerTracking`** : suivi des candidatures (`Company`, `Application`, `ApplicationVoter`) et génération de lettres de motivation factuelles (`CoverLetter`, `CoverLetterVoter`).
- **`Billing`** : plans (`Plan`), abonnements (`Subscription`), quotas atomiques avec verrouillage pessimiste (`SubscriptionQuotaService`), Stripe Checkout & webhooks idempotents (`StripeWebhookService`, `StripeEvent`).
- **`Admin`** : endpoints back-office protégés par permissions granulaires (`admin.users.read`, `admin.users.suspend`, `admin.plans.manage`, `admin.templates.manage`, `admin.keywords.manage`, `admin.audit.read`).
- **`Shared`** : `AuditLog`, exceptions métier, abonnés HTTP (`SecurityHeadersSubscriber`, `ApiExceptionSubscriber`) et `/api/v1/health`.

## 2. Frontend : React 19 & TypeScript strict

Le frontend sous `frontend/src/` sépare strictement la couche API, les schémas de validation, l'état global et les vues :
- `api/` : client `fetch` centralisé gérant l'injection du JWT depuis la mémoire React et le renouvellement silencieux sur `401`.
- `contexts/` : `AuthContext` (session en mémoire uniquement, zéro `localStorage` pour les jetons ou PII) et `NotificationContext`.
- `schemas/` : validation Zod côté client synchronisée avec les règles serveur.
- `features/` : composants métier denses (`AtsLivePreview`, `AiAssistantPanel`).
- `pages/` : vues publiques, espace candidat et back-office admin.
- `routes/` : `ProtectedRoute` et `AdminRoute`.
