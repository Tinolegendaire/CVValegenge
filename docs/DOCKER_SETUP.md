# Déploiement Docker & Docker Compose

L'infrastructure conteneurisée orchestre 5 services :
- `mysql` (MySQL 8.4 avec `docker/mysql/my.cnf`)
- `redis` (Redis 7.4 avec `docker/redis/redis.conf`)
- `backend` (PHP 8.3-FPM + Nginx via `docker/backend/Dockerfile`)
- `worker` (consommateur Symfony Messenger `async`)
- `frontend` (build statique Vite servi par Nginx sur le port `3000`)

## 1. Préparation des variables d'environnement et clés JWT

```bash
mkdir -p backend/config/jwt
openssl genpkey -algorithm RSA -out backend/config/jwt/private.pem -pkeyopt rsa_keygen_bits:2048
openssl rsa -pubout -in backend/config/jwt/private.pem -out backend/config/jwt/public.pem
chmod 600 backend/config/jwt/private.pem
```

Créez un fichier `.env` à la racine avec les variables requises (`APP_SECRET`, `MYSQL_PASSWORD`, `STRIPE_SECRET_KEY`, `STRIPE_WEBHOOK_SECRET`, `LLM_PROVIDER`, `GEMINI_API_KEY` ou `OPENAI_API_KEY`).

## 2. Démarrage de la stack

```bash
docker compose up -d --build
```

## 3. Initialisation de la base de données

```bash
docker compose exec backend php bin/console doctrine:migrations:migrate --no-interaction
docker compose exec backend php bin/console doctrine:fixtures:load --no-interaction --group=prod
```

Vérifiez l'état de santé :
```bash
curl -f http://localhost:8080/api/v1/health
```
