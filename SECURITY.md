# Politique de sécurité — Kelasi School

## Versions supportées

| Version | Support sécurité |
|---------|-----------------|
| `main` / dernière release | ✅ Supportée |
| Versions antérieures | ❌ Non supportées |

---

## Signaler une vulnérabilité

**Ne pas ouvrir d'issue publique pour un problème de sécurité.**

Pour signaler une vulnérabilité :

1. Envoyer un e-mail à **security@kelasi.school** avec :
   - Description détaillée de la vulnérabilité
   - Étapes pour reproduire
   - Impact potentiel estimé
   - Votre nom/pseudo (pour attribution si souhaité)

2. Vous recevrez un accusé de réception sous **48 heures ouvrées**
3. Une correction sera publiée sous **14 jours** pour les vulnérabilités critiques

---

## Mesures de sécurité en place

### Authentification & Autorisation
- Sessions sécurisées (driver `database`, régénération après login)
- RBAC via Spatie Laravel-Permission (8 rôles, 79 permissions)
- Policies Laravel pour chaque action sensible
- Cloisonnement strict des portails (Scope Services)

### Protection des données
- Mots de passe hashés avec **bcrypt** (12 rounds minimum)
- Variables sensibles dans `.env` — jamais commitées
- CSRF protection active sur tous les formulaires (Inertia.js)
- Validation stricte côté serveur sur toutes les entrées utilisateur

### Portails — Isolation
- Un élève ne peut voir **que ses propres données**
- Un parent ne peut voir que ses enfants avec `peut_consulter = true`
- Un enseignant ne peut accéder qu'aux classes avec affectation active
- Toute violation retourne `403 Forbidden` (pas de fuite d'information)

### Base de données
- Requêtes via Eloquent ORM — protection native contre l'injection SQL
- Pas de requêtes brutes avec des données utilisateur non échappées

---

## Bonnes pratiques recommandées en production

```dotenv
APP_DEBUG=false
APP_ENV=production
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=strict
```

- Activer HTTPS (TLS 1.2+)
- Configurer un pare-feu applicatif (WAF)
- Sauvegardes automatiques chiffrées de la base de données
- Rotation régulière de `APP_KEY` si compromis
- Monitoring des logs d'audit (`audit_logs` en base)
