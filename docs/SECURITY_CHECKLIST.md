# Checklist de sécurité OWASP Top 10 / ASVS & Conformité RGPD

| Domaine | Mesure implémentée dans ProfilATS |
|---|---|
| **A01 Broken Access Control** | Voters Symfony (`ResumeVoter`, `ApplicationVoter`, `CoverLetterVoter`) vérifiant la propriété UUID sur chaque lecture/modification/suppression/export. RBAC granulaire pour `/api/v1/admin/*`. |
| **A02 Cryptographic Failures** | Mots de passe Argon2id, JWT RS256 15 min en mémoire React, Refresh Tokens SHA-256 en cookie `HttpOnly; Secure; SameSite=Strict`, TLS en production. |
| **A03 Injection & XSS** | Doctrine ORM requêtes paramétrées, validation stricte DTO/Zod, zéro `dangerouslySetInnerHTML`, CSP stricte (`default-src 'self'; frame-ancestors 'none'`). |
| **A04 Insecure Design** | Verrouillage pessimiste sur les quotas (`PESSIMISTIC_WRITE`), validation serveur des prix Stripe, propositions IA jamais auto-appliquées. |
| **A05 Security Misconfiguration** | En-têtes `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy`, `HSTS` en prod via `SecurityHeadersSubscriber`. |
| **A06 Vulnerable Components** | `composer audit` et `npm audit --audit-level=high` bloquants dans `.github/workflows/ci.yml`. |
| **A07 Identification & Auth** | Throttling login 4 tentatives / 15 min, anti-énumération, rotation + révocation de famille sur réutilisation de Refresh Token. |
| **A08 Data Integrity** | Vérification de signature Stripe, idempotence `stripe_events`, vérification post-export DOCX/PDF (`AtsPostExportVerifier`). |
| **A09 Logging & Monitoring** | Journaux techniques sans PII (`Monolog`), table `audit_logs` immuable pour les actions critiques. |
| **A10 SSRF & Uploads** | Validation MIME réelle (`finfo`), dimensions bornées, réencodage complet GD supprimant EXIF/payloads, stockage hors `public/`. |
| **RGPD** | Export JSON complet (`GET /api/v1/users/me/gdpr-export`), anonymisation & suppression immédiate (`DELETE /api/v1/users/me`), consentement IA révocable. |
