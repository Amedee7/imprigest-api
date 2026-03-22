# ImpriGest API — Guide d'installation

## Prérequis

- PHP >= 8.2
- Composer >= 2.x
- PostgreSQL >= 14
- Node.js >= 18 (pour Angular)

---

## 1. Créer le projet Laravel

```bash
composer create-project laravel/laravel imprigest-api
cd imprigest-api
```

## 2. Installer les dépendances

```bash
# Sanctum (authentification API par token)
composer require laravel/sanctum

# Publier la config Sanctum
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
```

## 3. Copier les fichiers du projet

Copier tous les fichiers fournis dans les dossiers correspondants :

```
app/Http/Controllers/Api/AuthController.php
app/Http/Controllers/Api/UserController.php
app/Http/Middleware/CheckRole.php
app/Http/Middleware/CheckAbility.php
app/Http/Requests/Auth/LoginRequest.php
app/Http/Requests/User/StoreUserRequest.php
app/Http/Requests/User/UpdateUserRequest.php
app/Http/Resources/UserResource.php
app/Models/User.php
app/Models/AuditLog.php
bootstrap/app.php
config/cors.php
config/sanctum.php
database/migrations/   (les 3 migrations)
database/seeders/
routes/api.php
```

## 4. Configurer l'environnement

```bash
cp .env.example .env
php artisan key:generate
```

Éditer `.env` avec vos valeurs PostgreSQL :

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=imprigest_db
DB_USERNAME=imprigest_user
DB_PASSWORD=imprigest_pass
```

## 5. Initialiser la base PostgreSQL

```bash
# En tant que superuser postgres
psql -U postgres -f database/init_db.sql
```

## 6. Lancer les migrations et seeders

```bash
php artisan migrate
php artisan db:seed
```

Comptes créés :

| Login       | Rôle           | Mot de passe  |
|-------------|----------------|---------------|
| admin       | administrateur | Admin@1234    |
| superviseur | superviseur    | Super@1234    |
| operateur   | operateur      | Oper@1234     |
| caissier    | caissier       | Caiss@1234    |
| consultant  | consultant     | Consult@1234  |

## 7. Démarrer le serveur

```bash
php artisan serve
# API disponible sur http://localhost:8000/api
```

---

## 8. Tester l'API (exemples curl)

### Login
```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"login":"admin","password":"Admin@1234"}'
```

### Récupérer son profil
```bash
curl http://localhost:8000/api/auth/me \
  -H "Authorization: Bearer {TOKEN}"
```

### Lister les utilisateurs (admin)
```bash
curl http://localhost:8000/api/users \
  -H "Authorization: Bearer {TOKEN}"
```

### Créer un utilisateur
```bash
curl -X POST http://localhost:8000/api/users \
  -H "Authorization: Bearer {TOKEN}" \
  -H "Content-Type: application/json" \
  -d '{
    "nom": "Diallo",
    "prenom": "Ibrahim",
    "login": "idiallo",
    "password": "Pass@1234",
    "password_confirmation": "Pass@1234",
    "role": "operateur"
  }'
```

### Changer son mot de passe
```bash
curl -X POST http://localhost:8000/api/auth/change-password \
  -H "Authorization: Bearer {TOKEN}" \
  -H "Content-Type: application/json" \
  -d '{
    "ancien_password": "Admin@1234",
    "nouveau_password": "NewPass@5678",
    "nouveau_password_confirmation": "NewPass@5678"
  }'
```

### Déconnexion
```bash
curl -X POST http://localhost:8000/api/auth/logout \
  -H "Authorization: Bearer {TOKEN}"
```

---

## Structure des routes Auth

| Méthode | Route                          | Auth | Rôle  | Description                    |
|---------|-------------------------------|------|-------|-------------------------------|
| POST    | /api/auth/login               | ✗    | -     | Connexion                     |
| GET     | /api/auth/me                  | ✓    | tous  | Profil connecté               |
| POST    | /api/auth/logout              | ✓    | tous  | Déconnexion                   |
| POST    | /api/auth/logout-all          | ✓    | tous  | Déconnexion toutes sessions   |
| POST    | /api/auth/refresh             | ✓    | tous  | Renouveler le token           |
| POST    | /api/auth/change-password     | ✓    | tous  | Changer son mot de passe      |
| GET     | /api/users                    | ✓    | admin | Lister les utilisateurs       |
| POST    | /api/users                    | ✓    | admin | Créer un utilisateur          |
| GET     | /api/users/{id}               | ✓    | admin | Détail utilisateur            |
| PUT     | /api/users/{id}               | ✓    | admin | Modifier un utilisateur       |
| DELETE  | /api/users/{id}               | ✓    | admin | Supprimer (soft delete)       |
| PATCH   | /api/users/{id}/toggle-actif  | ✓    | admin | Activer / désactiver          |
| POST    | /api/users/{id}/reset-password| ✓    | admin | Réinitialiser mot de passe    |
