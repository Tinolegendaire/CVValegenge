# Déploiement en production, sauvegarde et guide d'administration

## 1. Déploiement & Migrations

1. Exécutez la CI complète (`composer audit`, `npm audit`, PHPStan, PHPUnit, Vitest, Playwright).
2. Appliquez les migrations avant le basculement du trafic :
   ```bash
   php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
   php bin/console cache:clear --env=prod
   ```
3. Démarrez/redémarrez les workers Messenger (`messenger:consume async --time-limit=3600`) sous Supervisor ou Docker restart policy.
4. Surveillez la sonde de santé `GET /api/v1/health` (vérifie la connectivité MySQL et Redis).

## 2. Sauvegarde, restauration et rollback

### Sauvegarde MySQL quotidienne
```bash
mysqldump --single-transaction --routines --triggers -u root -p profilats | gzip > backup_profilats_$(date +%F).sql.gz
```

### Restauration
```bash
gunzip < backup_profilats_YYYY-MM-DD.sql.gz | mysql -u root -p profilats
```

### Rollback applicatif
En cas d'incident post-déploiement, restaurez l'image Docker précédente et exécutez si nécessaire :
```bash
php bin/console doctrine:migrations:migrate prev --no-interaction
```

## 3. Guide Back-Office Administrateur

L'accès à `/app/admin` requiert `ROLE_ADMIN` ou `ROLE_SUPER_ADMIN`.
- **Utilisateurs** : recherche par e-mail (action journalisée), suspension immédiate avec révocation des sessions, réactivation.
- **Modèles ATS** : activation/désactivation et affectation au palier (`FREE`, `PRO`, `PREMIUM`) avec invalidation automatique du cache Redis.
- **Forfaits & Quotas** : ajustement des plafonds mensuels (`RESUMES`, `EXPORTS`, `ANALYSES`, `AI_REQUESTS`, `COVER_LETTERS`).
- **Taxonomie de mots-clés** : ajout de compétences canoniques et d'alias pour l'extracteur déterministe.
- **Journal d'audit** : consultation des événements de sécurité et actions administratives.
