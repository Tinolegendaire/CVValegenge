# Flux d'authentification et sécurité des sessions

## 1. Architecture des jetons

- **Access Token (JWT RS256)** : durée de vie maximale de **15 minutes** (`900 s`), signé asymétriquement par la clé privée du serveur (`backend/config/jwt/private.pem`) via `lcobucci/jwt`.
- **Stockage côté client** : conservé **exclusivement en mémoire JavaScript** (`AuthContext` React). Aucun jeton ni aucune donnée personnelle (PII) n'est stocké dans `localStorage` ou `sessionStorage`.
- **Refresh Token** : jeton aléatoire de 256 bits dont seul le condensat **SHA-256** est stocké en base (`refresh_tokens`). Transmis uniquement dans un cookie `profilats_refresh` configuré avec :
  - `HttpOnly`
  - `Secure` (en production)
  - `SameSite=Strict`
  - `Path=/api/v1/auth`

## 2. Rotation et détection de réutilisation (Reuse Detection)

1. À chaque appel à `POST /api/v1/auth/refresh` (avec en-tête `X-Requested-With: XMLHttpRequest`), le jeton courant est marqué utilisé et un nouveau jeton appartenant au même `family_id` est émis.
2. Si un jeton déjà utilisé est rejoué, `RefreshTokenManager` révoque **toute la famille de jetons** immédiatement, journalise un événement critique `REFRESH_TOKEN_REUSE_DETECTED` dans `audit_logs` et renvoie `401 Unauthorized`.

## 3. Protection anti-force brute et anti-énumération

- `POST /api/v1/auth/login` applique deux limiteurs Symfony Rate Limiter combinés (`4 tentatives / 15 minutes` par IP + par empreinte d'adresse e-mail).
- Les routes d'inscription, de mot de passe oublié et d'échec de connexion retournent des réponses génériques ne permettant jamais de confirmer l'existence d'un compte.
- Le hachage des mots de passe utilise **Argon2id** (`auto`).
- Le changement de mot de passe, la suspension administrative ou la suppression de compte révoquent immédiatement toutes les sessions actives de l'utilisateur.
