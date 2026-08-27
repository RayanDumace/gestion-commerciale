# Migration vers SQLite pour NativePHP

## Problème résolu

Lors de la migration vers SQLite pour NativePHP, la base de données était vide car aucun utilisateur admin n'était créé par défaut. Ce problème est maintenant résolu.

## Solution implémentée

### 1. Seeder UserSeeder

Un nouveau seeder `UserSeeder` a été créé pour initialiser un utilisateur administrateur par défaut avec :
- **Email** : `admin@example.com`
- **Mot de passe** : `admin123`
- **Rôle** : `super_admin` (accès total à l'application)

### 2. DatabaseSeeder mis à jour

Le `DatabaseSeeder` a été mis à jour pour inclure tous les seeders essentiels dans le bon ordre :

1. **UserSeeder** - Crée l'utilisateur admin
2. **ParametreSocieteSeeder** - Paramètres de la société
3. **ModePaiementSeeder** - Modes de paiement par défaut
4. **TauxTvaSeeder** - Taux de TVA
5. **CompteComptableTresorerieSeeder** - Comptes comptables
6. **TypeElementCompteSeeder** - Types d'éléments comptables
7. **ParametreComptableGesComSeeder** - Paramètres comptables
8. **CategorieSeeder** - Catégories d'articles
9. **ArticleSeeder** - Articles de base

## Utilisation

### Option 1 : Script PowerShell (Recommandé)

Exécutez le script de migration :

```powershell
.\migrate-to-sqlite.ps1
```

Ce script :
- Configure SQLite dans le fichier `.env`
- Crée le fichier `database.sqlite` s'il n'existe pas
- Exécute toutes les migrations
- Initialise toutes les données essentielles

### Option 2 : Commandes manuelles

1. **Configurer SQLite dans `.env`** :
```env
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```

2. **Créer le fichier SQLite** (s'il n'existe pas) :
```powershell
New-Item -Path "database/database.sqlite" -ItemType File -Force
```

3. **Exécuter les migrations** :
```bash
php artisan migrate:fresh
```

4. **Initialiser les données** :
```bash
php artisan db:seed
```

## Connexion après migration

Une fois la migration terminée, vous pouvez vous connecter avec :

- **Email** : `admin@example.com`
- **Mot de passe** : `admin123`

⚠️ **IMPORTANT** : Changez le mot de passe après la première connexion !

## Alternatives à SQLite pour NativePHP

Vous avez raison de penser que SQLite est la meilleure option pour NativePHP, mais voici les alternatives possibles :

1. **SQLite** ✅ (Recommandé)
   - Pas de serveur requis
   - Fichier unique, facile à déplacer
   - Parfait pour les applications desktop

2. **MySQL/MariaDB embarqué**
   - Possible mais complexe
   - Nécessite d'embarquer un serveur MySQL
   - Plus lourd et plus complexe à distribuer

3. **PostgreSQL embarqué**
   - Même problème que MySQL
   - Encore plus complexe

**Conclusion** : SQLite est effectivement la meilleure option pour NativePHP car :
- Pas de serveur à démarrer
- Fichier unique facile à gérer
- Performances excellentes pour une application desktop
- Support natif par Laravel

## Vérification

Pour vérifier que tout fonctionne :

```bash
php artisan tinker
```

Puis dans tinker :
```php
User::where('email', 'admin@example.com')->first();
Role::where('name', 'super_admin')->first();
```

## Notes importantes

- Les migrations créent automatiquement les rôles et permissions via la migration `2025_01_01_000006_seed_roles_and_permissions.php`
- L'utilisateur admin est créé avec le rôle `super_admin` qui a accès à toutes les permissions
- Tous les seeders utilisent `updateOrCreate` pour éviter les doublons lors de ré-exécutions

