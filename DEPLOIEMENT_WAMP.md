# Guide de Déploiement sur WAMP

## Prérequis

- WAMP installé et fonctionnel
- PHP 8.2+ (vérifié dans composer.json)
- MySQL/MariaDB activé dans WAMP
- Extension PHP `mod_rewrite` activée dans Apache

## Étapes de Déploiement

### 1. Vérifier le fichier .env

Assurez-vous d'avoir un fichier `.env` à la racine du projet avec les configurations suivantes :

```env
APP_NAME=BOZA
APP_ENV=production
APP_KEY=base64:VOTRE_CLE_GENEREE
APP_DEBUG=false
APP_URL=http://boza.local

# Configuration Base de Données MySQL
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nom_de_votre_base
DB_USERNAME=root
DB_PASSWORD=

# Autres configurations...
SESSION_DRIVER=file
QUEUE_CONNECTION=sync
```

**Important** : Si vous n'avez pas de fichier `.env`, copiez `.env.example` vers `.env` et générez la clé :
```bash
php artisan key:generate
```

### 2. Créer la Base de Données

1. Ouvrez phpMyAdmin (via WAMP : http://localhost/phpmyadmin)
2. Créez une nouvelle base de données (ex: `boza_db`)
3. Notez le nom dans votre fichier `.env` (DB_DATABASE)

### 3. Exécuter les Migrations

Ouvrez un terminal dans le dossier du projet et exécutez :

```bash
php artisan migrate --force
```

Si vous avez des seeders à exécuter :
```bash
php artisan db:seed --force
```

### 4. Optimiser l'Application pour la Production

Exécutez ces commandes pour optimiser Laravel :

```bash
# Cache de la configuration
php artisan config:cache

# Cache des routes
php artisan route:cache

# Cache des vues (si vous utilisez Blade)
php artisan view:cache

# Optimiser l'autoloader Composer
composer install --optimize-autoloader --no-dev
```

### 5. Configurer Apache dans WAMP (VirtualHost - RECOMMANDÉ)

**📋 Consultez le guide détaillé : `CONFIGURATION_VIRTUALHOST.md`**

#### Méthode Rapide (Script PowerShell)

1. Ouvrez PowerShell **en tant qu'Administrateur**
2. Naviguez vers le projet : `cd C:\wamp64\www\BOZA`
3. Exécutez : `.\configurer_vhost.ps1`
4. Redémarrez Apache dans WAMP
5. Accédez à : `http://boza.local`

#### Méthode Manuelle

1. Ouvrez `httpd-vhosts.conf` de WAMP (via WAMP → Apache → httpd-vhosts.conf)
2. Ajoutez la configuration du fichier `wamp_vhost.conf`
3. Modifiez `C:\Windows\System32\drivers\etc\hosts` et ajoutez : `127.0.0.1    boza.local`
4. Redémarrez Apache
5. Mettez à jour `APP_URL=http://boza.local` dans `.env`
6. Exécutez : `php artisan config:cache`

#### Option B : Utiliser le dossier racine du projet

Si vous préférez accéder via `http://localhost/BOZA`, vous devez modifier le fichier `.htaccess` à la racine du projet :

Créez un fichier `.htaccess` à la racine avec :

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteRule ^(.*)$ public/$1 [L]
</IfModule>
```

Puis modifiez `APP_URL` dans `.env` :
```env
APP_URL=http://localhost/BOZA
```

### 6. Vérifier les Permissions

Assurez-vous que les dossiers suivants sont accessibles en écriture :

- `storage/` (et tous ses sous-dossiers)
- `bootstrap/cache/`

Sur Windows, vérifiez que l'utilisateur IIS_IUSRS ou le service Apache a les permissions d'écriture.

### 7. Vérifier les Extensions PHP Requises

Dans WAMP, vérifiez que ces extensions PHP sont activées :

- `pdo_mysql`
- `mbstring`
- `openssl`
- `tokenizer`
- `xml`
- `ctype`
- `json`
- `fileinfo`
- `gd` (si vous utilisez des images)

Pour activer une extension dans WAMP :
1. Cliquez sur l'icône WAMP
2. PHP → Extensions PHP
3. Cochez les extensions nécessaires
4. Redémarrez Apache

### 8. Tester l'Application

1. Accédez à votre application via le navigateur
2. Vérifiez que les assets (CSS/JS) se chargent correctement
3. Testez les fonctionnalités principales

### 9. Commandes Utiles pour la Production

```bash
# Vider tous les caches si nécessaire
php artisan optimize:clear

# Recréer les caches
php artisan optimize

# Vérifier la configuration
php artisan config:show
```

## Dépannage

### Les assets ne se chargent pas

1. Vérifiez que `npm run build` a bien été exécuté
2. Vérifiez que le dossier `public/build` contient les fichiers
3. Vérifiez que `APP_URL` dans `.env` correspond à votre URL d'accès

### Erreur 500

1. Activez temporairement `APP_DEBUG=true` dans `.env` pour voir l'erreur
2. Vérifiez les logs dans `storage/logs/laravel.log`
3. Vérifiez les permissions des dossiers `storage/` et `bootstrap/cache/`

### Erreur de connexion à la base de données

1. Vérifiez que MySQL est démarré dans WAMP
2. Vérifiez les identifiants dans `.env`
3. Testez la connexion avec phpMyAdmin

### mod_rewrite ne fonctionne pas

1. Dans WAMP, vérifiez que `mod_rewrite` est activé dans Apache
2. Vérifiez que `AllowOverride All` est configuré dans votre VirtualHost

## Notes Importantes

- **Ne jamais** utiliser `composer run dev` en production - c'est uniquement pour le développement
- En production, utilisez directement Apache/PHP, pas `php artisan serve`
- Les assets sont déjà compilés avec `npm run build`, donc pas besoin de Vite en production
- Gardez `APP_DEBUG=false` en production pour la sécurité

