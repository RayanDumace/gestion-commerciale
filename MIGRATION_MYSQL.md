# Guide de Migration vers MySQL

Ce guide vous accompagne dans la migration de votre application Laravel/Vue.js de SQLite vers MySQL, en préservant **toutes vos données** (utilisateurs, rôles, permissions, clients, articles, factures, stocks, etc.).

## 📋 Prérequis

- Application Laravel fonctionnelle avec SQLite
- Serveur MySQL installé (WAMP, XAMPP, ou hébergeur comme O2Switch)
- Accès à la ligne de commande (terminal)

## 🎯 Vue d'ensemble du processus

1. **Exportation** de toutes les données depuis SQLite
2. **Configuration** de MySQL (local ou hébergé)
3. **Création** de la base de données MySQL
4. **Migration** de la structure de la base de données
5. **Importation** de toutes les données dans MySQL
6. **Configuration** de l'application pour utiliser MySQL

---

## 📦 Étape 1 : Exporter toutes les données depuis SQLite

Avant de migrer, exportez toutes les données de votre base de données :

```bash
php artisan db:export-all-data
```

Cette commande va créer un fichier `storage/app/database_export.json` contenant :
- ✅ **Toutes les tables** de votre base de données SQLite
- ✅ Tous les utilisateurs, rôles et permissions
- ✅ Tous les clients, articles, factures, etc.
- ✅ Toutes les données transactionnelles

**Options disponibles :**
```bash
# Exporter vers un fichier personnalisé
php artisan db:export-all-data --output=chemin/vers/mon_export.json

# Exclure certaines tables (ex: tables temporaires)
php artisan db:export-all-data --exclude-tables=agences_temp,categorie_articles_temp
```

**Note :** Par défaut, les tables système (`migrations`, `cache`, `sessions`, `jobs`, etc.) sont automatiquement exclues de l'export.

---

## 🗄️ Étape 2 : Configuration MySQL

### Option A : Serveur Local (WAMP/XAMPP)

#### 2.1. Démarrer WAMP/XAMPP
- Assurez-vous que le service MySQL est démarré
- Ouvrez phpMyAdmin (généralement : `http://localhost/phpmyadmin`)

#### 2.2. Créer la base de données
1. Connectez-vous à phpMyAdmin
2. Cliquez sur "Nouvelle base de données"
3. Nommez-la (ex: `exsafe_360_manager`)
4. Choisissez l'interclassement : `utf8mb4_unicode_ci`
5. Cliquez sur "Créer"

#### 2.3. Créer un utilisateur MySQL (optionnel mais recommandé)
```sql
CREATE USER 'exsafe_user'@'localhost' IDENTIFIED BY 'votre_mot_de_passe_securise';
GRANT ALL PRIVILEGES ON exsafe_360_manager.* TO 'exsafe_user'@'localhost';
FLUSH PRIVILEGES;
```

### Option B : Hébergeur O2Switch

#### 2.1. Accéder à votre espace client O2Switch
- Connectez-vous à votre espace client O2Switch
- Accédez à la section "Bases de données"

#### 2.2. Créer la base de données
1. Cliquez sur "Créer une base de données"
2. Nommez-la (ex: `exsafe_360_manager`)
3. Notez les informations de connexion :
   - **Hôte** : généralement `localhost` ou une adresse fournie
   - **Nom de la base** : celui que vous avez créé
   - **Utilisateur** : fourni par O2Switch
   - **Mot de passe** : celui que vous avez défini

#### 2.3. Informations de connexion O2Switch
Les informations de connexion sont généralement au format :
```
Hôte : localhost (ou l'adresse fournie)
Port : 3306
Base de données : votre_nom_de_base
Utilisateur : votre_utilisateur_o2switch
Mot de passe : votre_mot_de_passe
```

---

## ⚙️ Étape 3 : Configuration de l'application

### 3.1. Modifier le fichier `.env`

Ouvrez le fichier `.env` à la racine de votre projet et modifiez les paramètres de base de données :

#### Pour WAMP (local) :
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=exsafe_360_manager
DB_USERNAME=root
DB_PASSWORD=
```

#### Pour O2Switch (hébergé) :
```env
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=votre_nom_de_base_o2switch
DB_USERNAME=votre_utilisateur_o2switch
DB_PASSWORD=votre_mot_de_passe_o2switch
```

**Note :** Si O2Switch vous fournit une adresse IP spécifique pour le serveur MySQL, utilisez-la dans `DB_HOST`.

### 3.2. Tester la connexion

Vérifiez que la connexion fonctionne :

```bash
php artisan db:show
```

Si vous voyez les informations de votre base MySQL, la connexion est réussie ! ✅

---

## 🏗️ Étape 4 : Créer la structure de la base de données

Une fois la connexion MySQL configurée, créez toutes les tables :

```bash
php artisan migrate
```

Cette commande va créer toutes les tables nécessaires dans MySQL en respectant l'ordre des migrations.

**Important :** Si vous avez des migrations qui ont déjà été exécutées dans SQLite, vous pouvez utiliser :

```bash
php artisan migrate:fresh
```

⚠️ **Attention :** `migrate:fresh` supprime toutes les tables existantes. Utilisez-le uniquement si vous êtes sûr de vouloir repartir de zéro.

---

## 📥 Étape 5 : Importer toutes les données

Une fois la structure créée, importez toutes les données exportées précédemment :

```bash
php artisan db:import-all-data
```

Cette commande va :
- ✅ Lire le fichier `storage/app/database_export.json`
- ✅ Importer **toutes les tables** dans le bon ordre (respect des dépendances)
- ✅ Préserver les données existantes (insertion uniquement)
- ✅ Afficher un rapport détaillé de l'importation

**Options disponibles :**
```bash
# Importer depuis un fichier personnalisé
php artisan db:import-all-data --file=chemin/vers/mon_export.json

# Importer sans confirmation
php artisan db:import-all-data --force

# Importer uniquement certaines tables
php artisan db:import-all-data --only-tables=users,roles,permissions,clients,articles
```

**Note :** La commande respecte automatiquement l'ordre des dépendances (par exemple, les rôles avant les utilisateurs, les clients avant les factures, etc.).

**Important :** Si vous voyez "0 enregistrements importés", cela signifie que toutes les données existent déjà dans MySQL. Pour réimporter complètement :

```bash
# Option 1 : Vider toutes les tables et réimporter (ATTENTION : supprime toutes les données)
php artisan migrate:fresh
php artisan db:import-all-data

# Option 2 : Forcer l'importation même si les données existent (peut créer des doublons)
php artisan db:import-all-data --skip-existing=false
```

---

## ✅ Étape 6 : Vérification

### 6.1. Vérifier les données importées

Connectez-vous à votre application et vérifiez que :
- ✅ Vous pouvez vous connecter avec vos identifiants existants
- ✅ Les rôles et permissions sont correctement assignés
- ✅ Toutes vos données sont présentes (clients, articles, factures, etc.)
- ✅ Les fonctionnalités fonctionnent normalement

### 6.2. Vérifier la base de données

Vous pouvez également vérifier directement dans MySQL :

```bash
php artisan tinker
```

Puis dans tinker :
```php
// Vérifier les tables principales
DB::table('users')->count();
DB::table('clients')->count();
DB::table('articles')->count();
DB::table('facture_vente_directs')->count();

// Vérifier les rôles et permissions
DB::table('roles')->count();
DB::table('permissions')->count();
DB::table('user_roles')->count();
DB::table('role_permissions')->count();
```

---

## 🔧 Dépannage

### Problème : Erreur de connexion MySQL

**Solution :**
1. Vérifiez que MySQL est démarré (WAMP/XAMPP)
2. Vérifiez les identifiants dans `.env`
3. Vérifiez que la base de données existe
4. Testez la connexion avec `php artisan db:show`

### Problème : Erreur "Table already exists"

**Solution :**
Si certaines tables existent déjà, vous pouvez :
- Utiliser `php artisan migrate:fresh` pour tout recréer (⚠️ supprime les données)
- Ou supprimer manuellement les tables en conflit

### Problème : Données non importées

**Solution :**
1. Vérifiez que le fichier JSON existe : `storage/app/access_data_export.json`
2. Vérifiez les logs : `storage/logs/laravel.log`
3. Réessayez l'import avec `--force`

### Problème : Caractères spéciaux mal encodés

**Solution :**
Assurez-vous que votre base MySQL utilise l'encodage `utf8mb4_unicode_ci` :
```sql
ALTER DATABASE votre_base CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

---

## 📝 Notes importantes

1. **Sauvegarde** : Toujours faire une sauvegarde de votre base SQLite avant la migration
2. **Test** : Testez d'abord sur un environnement de développement
3. **Données complètes** : Toutes les données sont migrées automatiquement (utilisateurs, clients, articles, factures, stocks, etc.)
4. **Performance** : MySQL est généralement plus performant que SQLite pour les applications en production
5. **Taille du fichier** : Le fichier JSON d'export peut être volumineux si vous avez beaucoup de données. Assurez-vous d'avoir suffisamment d'espace disque.

---

## 🚀 Après la migration

Une fois la migration terminée :

1. ✅ Votre application fonctionne maintenant avec MySQL
2. ✅ Tous les utilisateurs peuvent se connecter normalement
3. ✅ Les rôles et permissions sont préservés
4. ✅ Vous pouvez continuer à utiliser l'application normalement

**N'oubliez pas de :**
- Mettre à jour votre fichier `.env` en production
- Configurer les sauvegardes automatiques de MySQL
- Optimiser les performances MySQL si nécessaire

---

## 📞 Support

Si vous rencontrez des problèmes lors de la migration :
1. Vérifiez les logs : `storage/logs/laravel.log`
2. Consultez la documentation Laravel sur les migrations
3. Vérifiez la documentation de votre hébergeur (O2Switch, etc.)

---

**Bon courage pour votre migration ! 🎉**

