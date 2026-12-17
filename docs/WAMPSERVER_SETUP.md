# Installation locale sous Windows 10/11 avec WampServer

Ce guide décrit l'installation complète de ProfilATS sur un poste Windows 10/11 équipé de **WampServer**.

## 1. Prérequis

- **WampServer 3.3+** avec **PHP 8.3** (ou 8.4) et **MySQL 8.x**
- **Composer 2.x**
- **Node.js 22 LTS** et **npm 10+**
- **Redis** : via Docker Desktop (`docker run -d --name profilats-redis -p 6379:6379 redis:7.4-alpine`), WSL2 Ubuntu, ou Memurai pour Windows.
- **OpenSSL** (fourni avec Git for Windows ou WampServer Apache).

### Extensions PHP requises dans WampServer (`php.ini`)
Vérifiez que les extensions suivantes sont activées dans le menu WampServer -> PHP -> Extensions PHP :
- `pdo_mysql`
- `gd` (obligatoire pour le réencodage sécurisé des photos)
- `mbstring`
- `intl`
- `zip` (obligatoire pour la génération et la vérification DOCX)
- `xml` / `dom`
- `openssl`
- `redis` (ou utilisez `predis` si vous préférez sans extension C, bien que `ext-redis` soit recommandé).

## 2. Base de données MySQL 8

Dans phpMyAdmin ou en ligne de commande MySQL :

```sql
CREATE DATABASE profilats CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'profilats_dev'@'127.0.0.1' IDENTIFIED BY 'DevSecretChangeMe!';
GRANT ALL PRIVILEGES ON profilats.* TO 'profilats_dev'@'127.0.0.1';
FLUSH PRIVILEGES;
```

## 3. Configuration du Backend Symfony

```powershell
cd backend
copy .env.example .env.local
composer install
```

### Génération des clés JWT RS256
```powershell
mkdir config\jwt
openssl genpkey -algorithm RSA -out config\jwt\private.pem -pkeyopt rsa_keygen_bits:2048
openssl rsa -pubout -in config\jwt\private.pem -out config\jwt\public.pem
```

Renseignez `backend/.env.local` :
```dotenv
APP_ENV=dev
APP_SECRET=remplacer_par_chaine_aleatoire_64_caracteres
DATABASE_URL="mysql://profilats_dev:DevSecretChangeMe!@127.0.0.1:3306/profilats?serverVersion=8.0.36&charset=utf8mb4"
REDIS_URL="redis://127.0.0.1:6379"
FRONTEND_URL="http://localhost:3000"
CORS_ALLOW_ORIGIN="^https?://(localhost|127\.0\.0\.1):3000$"
```

Exécutez les migrations et les fixtures initiales :
```powershell
php bin\console doctrine:migrations:migrate --no-interaction
php bin\console doctrine:fixtures:load --no-interaction
```

### Configuration VirtualHost Apache (WampServer)
Copiez le modèle `docker/wampserver/httpd-vhosts-profilats.conf` dans votre fichier `httpd-vhosts.conf` de WampServer en adaptant le chemin vers `backend/public`, puis redémarrez les services Apache de WampServer.
L'API sera accessible sur `http://profilats-api.local/api/v1/health` (ou via `symfony server:start --port=8000` si vous préférez).

### Worker Symfony Messenger (e-mails & tâches asynchrones)
Dans un terminal PowerShell dédié :
```powershell
cd backend
php bin\console messenger:consume async -vv
```

## 4. Configuration du Frontend React / Vite

```powershell
cd frontend
copy .env.example .env.local
npm install
npm run dev
```

Ouvrez `http://localhost:3000`. Le proxy Vite transmet automatiquement `/api/v1/*` vers votre backend local.
