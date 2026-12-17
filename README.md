# ProfilATS — Plateforme SaaS de CV compatibles ATS

ProfilATS est une plateforme SaaS complète dédiée à la création, l'analyse et l'optimisation de CV compatibles avec les logiciels de recrutement (ATS), avec export DOCX/PDF texte vérifié, analyse hybride d'offres d'emploi, assistant IA factuel sans invention de parcours, suivi des candidatures, facturation Stripe et back-office d'administration RBAC.

---

## Stack technique

### Backend (`/backend`)
- **PHP 8.3+**, **Symfony 7.4 LTS**, **API Platform 4**, **Doctrine ORM 3**
- **MySQL 8.4** (`BINARY(16)` UUID v7, `utf8mb4_unicode_ci`) & **Redis 7** (sessions/rate limiting, cache applicatif, Messenger)
- **Exports ATS** : `phpoffice/phpword` (DOCX), `mpdf/mpdf` (PDF texte linéaire), `smalot/pdfparser` + `ZipArchive` XML (vérification post-export)
- **Sécurité** : `lcobucci/jwt` (RS256 15 min en mémoire uniquement), Refresh Tokens rotatifs SHA-256 en cookie `HttpOnly; Secure; SameSite=Strict`, Argon2id, Symfony Rate Limiter, Voters par ressource
- **Qualité** : PHPStan niveau 8, PHPUnit (Unit, Functional, Security), `composer audit`

### Frontend (`/frontend`)
- **React 19**, **TypeScript** (`strict: true`), **Vite 8**, **Tailwind CSS v4**
- **React Router v7**, **TanStack Query v5**, **React Hook Form + Zod**, **i18next** (FR / EN)
- **Tests** : Vitest + React Testing Library, Playwright E2E, ESLint, `npm audit`

---

## Démarrage rapide

Consultez les guides dédiés selon votre environnement :

- [Configuration locale Windows / WampServer](docs/WAMPSERVER_SETUP.md)
- [Déploiement Docker & Compose](docs/DOCKER_SETUP.md)
- [Architecture modulaire](docs/ARCHITECTURE.md)
- [Flux d'authentification et sécurité JWT](docs/AUTH_FLOWS.md)
- [Configuration Stripe & Webhooks](docs/STRIPE_SETUP.md)
- [Configuration des fournisseurs LLM](docs/LLM_CONFIGURATION.md)
- [Checklist de sécurité OWASP & RGPD](docs/SECURITY_CHECKLIST.md)
- [Exploitation, sauvegarde et guide d'administration](docs/DEPLOYMENT_AND_ADMIN.md)

### Comptes de démonstration (fixtures `dev` / `test`)
Après chargement de `php bin/console doctrine:fixtures:load` :
- **Candidat** : `candidat@profilats.local` / `ProfilAts!2026Demo`
- **Super Admin** : `admin@profilats.local` / `AdminProfilAts!2026`
