# Installation locale sous Windows 10/11 avec WampServer

Ce guide décrit l'installation complète et vérifiée de **ProfilATS** sur un poste Windows 10/11 équipé de **WampServer**.

## 1. Prérequis

- **WampServer 3.3+** avec **PHP 8.3** (ou **8.4**) et **MySQL 8.x**
- **Composer 2.x**
- **Node.js 22 LTS** et **npm 10+**
- **Redis n'est plus obligatoire en local (`dev`)** : le cache Symfony bascule automatiquement sur `cache.adapter.filesystem` (`backend/config/packages/cache.yaml`) et Messenger utilise `sync://` dans `.env.example`. (`predis/predis` est inclus pour une utilisation optionnelle de Redis sous Windows ou en production.)

### Extensions PHP requises dans WampServer (`php.ini`)
Vérifiez que les extensions suivantes sont activées dans le menu WampServer -> PHP -> Extensions PHP :
- `pdo_mysql`
- `gd` (obligatoire pour le réencodage sécurisé des photos)
- `mbstring`
- `intl`
- `zip` (obligatoire pour la génération et la vérification DOCX)
- `xml` / `dom`
- `openssl`

## 2. Base de données MySQL 8

Dans phpMyAdmin ou dans la console MySQL :

```sql
CREATE DATABASE IF NOT EXISTS profilats CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

*(Par défaut sous WampServer, l'utilisateur `root` n'a pas de mot de passe. Pour la production ou un poste partagé, créez un utilisateur dédié avec un mot de passe fort.)*

## 3. Installation et démarrage du Backend Symfony

```powershell
cd backend
copy .env.example .env.local
composer install
php bin\generate-jwt-keys.php
```

Vérifiez dans `backend/.env.local` :
- Que `DATABASE_URL` pointe bien vers MySQL (`mysql://root:@127.0.0.1:3306/profilats?serverVersion=8.0.36&charset=utf8mb4`).
- **Important** : ne laissez pas de deuxième ligne `DATABASE_URL="postgresql://..."` en fin de `.env` (parfois ajoutée par Symfony Flex).
- *(Optionnel — Traduction IA complète FR ↔ EN des CV)* : renseignez `LLM_PROVIDER="gemini"` et votre clé `LLM_API_KEY`. Sans clé API, la conversion directe en anglais reste disponible en mode structuré (traduction automatique des rubriques, niveaux, langues, catégories et intitulés courants sans inventer de faits).

Exécutez les migrations et les données de démonstration :

```powershell
php bin\console doctrine:migrations:migrate --no-interaction
php bin\console doctrine:fixtures:load --no-interaction
php bin\console cache:clear
```

Démarrez le serveur API local (sans point final après `public`) :

```powershell
php -S 127.0.0.1:8000 -t public
```

Vérifiez que l'API répond : `http://127.0.0.1:8000/api/v1/health` doit retourner `"status": "ok"`.

*(Optionnel : vous pouvez aussi configurer un VirtualHost Apache WampServer à partir de `docker/wampserver/httpd-vhosts-profilats.conf`.)*

## 4. Installation et démarrage du Frontend React / Vite

Dans un second terminal PowerShell :

```powershell
cd frontend
copy .env.example .env.local
npm install
npm run dev
```

Ouvrez `http://localhost:3000`. Le proxy Vite transmet automatiquement `/api/v1/*` vers `http://127.0.0.1:8000`.

## 5. Comptes de démonstration (fixtures)

| Rôle | E-mail | Mot de passe |
| --- | --- | --- |
| Candidat (Premium) | `candidat@profilats.local` | `DemoPass!2026#Secure` |
| Super Admin | `admin@profilats.local` | `AdminPass!2026#Secure` |

## 6. Conversion directe d'un CV en anglais (FR ↔ EN)

1. Ouvrez **Mes CV** (`/app/resumes`) et cliquez sur **→ EN** (ou **→ FR**), ou ouvrez un CV dans l'éditeur et cliquez sur **Convertir en anglais**.
2. Une **nouvelle copie traduite** est créée (votre CV original reste intact).
3. Avec une clé `LLM_API_KEY` configurée et le consentement IA actif dans **Profil & RGPD**, les résumés et descriptions d'expériences sont également traduits intégralement sans ajout ni invention de faits.
