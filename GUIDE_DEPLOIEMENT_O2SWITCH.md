# 🚀 Guide de Déploiement sur O2switch

## 📋 Prérequis

- Compte O2switch actif
- Accès FTP/SFTP ou SSH (si disponible)
- Accès à phpMyAdmin pour la base de données
- Version PHP 8.4.0 ou compatible (vérifier avec O2switch)

## 🔧 Étape 1 : Préparation de l'Application Locale

### 1.1 Vérifier les fichiers à exclure

Assurez-vous que `.gitignore` exclut bien :
- `.env`
- `node_modules/`
- `vendor/` (sera réinstallé sur le serveur)
- `storage/logs/*`
- `storage/framework/cache/*`
- `storage/framework/sessions/*`
- `storage/framework/views/*`

### 1.2 Optimiser pour la production

```bash
# Compiler les assets pour la production
npm run build

# Optimiser l'autoloader Composer
composer install --optimize-autoloader --no-dev

# Vider les caches
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear
```

### 1.3 Créer le fichier `.env` pour la production

Créez un fichier `.env.production` avec les valeurs adaptées :

```env
APP_NAME="ExcelTax Safe"
APP_ENV=production
APP_KEY=base64:VOTRE_CLE_GENEREE
APP_DEBUG=false
APP_URL=https://votre-domaine.com

LOG_CHANNEL=stack
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=nom_de_votre_base
DB_USERNAME=votre_utilisateur_db
DB_PASSWORD=votre_mot_de_passe_db

# Configuration O2switch
SESSION_DRIVER=file
QUEUE_CONNECTION=sync
CACHE_DRIVER=file

# Mail (si nécessaire)
MAIL_MAILER=smtp
MAIL_HOST=smtp.o2switch.net
MAIL_PORT=587
MAIL_USERNAME=votre_email@votre-domaine.com
MAIL_PASSWORD=votre_mot_de_passe_email
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@votre-domaine.com"
MAIL_FROM_NAME="${APP_NAME}"
```

## 📤 Étape 2 : Upload des Fichiers

### 2.1 Structure des fichiers sur O2switch

O2switch utilise généralement cette structure :
```
/home/votre-compte/
├── www/                    # Dossier web racine
│   ├── index.php          # Point d'entrée Laravel
│   ├── .htaccess          # Configuration Apache
│   ├── app/
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   ├── public/            # Dossier public (point d'entrée)
│   │   ├── index.php
│   │   ├── .htaccess
│   │   ├── build/         # Assets compilés
│   │   └── ...
│   ├── resources/
│   ├── routes/
│   ├── storage/
│   └── vendor/
```

### 2.2 Méthode 1 : Upload via FTP/SFTP

1. **Connectez-vous via FileZilla ou un client FTP**
2. **Upload tous les fichiers** sauf :
   - `node_modules/` (ne pas uploader)
   - `.env` (sera créé sur le serveur)
   - `storage/logs/*` (créer les dossiers vides)
   - `storage/framework/cache/*` (créer les dossiers vides)
   - `storage/framework/sessions/*` (créer les dossiers vides)
   - `storage/framework/views/*` (créer les dossiers vides)

3. **Structure recommandée** :
   - Si votre domaine pointe vers `/www/` : placer Laravel dans `/www/`
   - Si vous avez un sous-domaine : créer un dossier dédié

### 2.3 Méthode 2 : Via Git (si SSH disponible)

```bash
# Sur votre machine locale
git init
git add .
git commit -m "Version production"

# Sur le serveur O2switch (via SSH)
cd /home/votre-compte/www
git clone votre-repo-url .
composer install --optimize-autoloader --no-dev
npm install
npm run build
```

## 🗄️ Étape 3 : Configuration de la Base de Données

### 3.1 Créer la base de données

1. **Connectez-vous à phpMyAdmin** via le panneau O2switch
2. **Créez une nouvelle base de données** :
   - Nom : `votre_nom_db`
   - Collation : `utf8mb4_unicode_ci`

### 3.2 Importer les données

1. **Exportez votre base locale** :
   ```bash
   # Sur votre machine locale
   php artisan db:backup
   # ou via phpMyAdmin : Exporter > SQL
   ```

2. **Importez sur O2switch** :
   - Via phpMyAdmin : Importer > Choisir le fichier SQL
   - Ou via ligne de commande si SSH disponible

### 3.3 Créer un utilisateur pour la base

Dans phpMyAdmin, créez un utilisateur avec tous les privilèges sur votre base.

## ⚙️ Étape 4 : Configuration sur le Serveur

### 4.1 Créer le fichier `.env`

1. **Connectez-vous en FTP/SFTP**
2. **Créez `.env`** à la racine de votre application (même niveau que `artisan`)
3. **Copiez le contenu** de `.env.production` et adaptez :
   - `APP_KEY` : générez avec `php artisan key:generate`
   - `DB_*` : informations de votre base O2switch
   - `APP_URL` : votre URL complète (ex: `https://votre-domaine.com`)

### 4.2 Configurer les permissions

```bash
# Si SSH disponible
chmod -R 755 storage bootstrap/cache
chmod -R 755 public
chown -R www-data:www-data storage bootstrap/cache
```

**Via FTP** : Assurez-vous que les dossiers `storage/` et `bootstrap/cache/` sont en 755.

### 4.3 Créer les dossiers nécessaires

Assurez-vous que ces dossiers existent et sont accessibles en écriture :
```
storage/
├── app/
│   └── public/          # Pour les fichiers uploadés
├── framework/
│   ├── cache/
│   ├── sessions/
│   └── views/
└── logs/
```

## 🌐 Étape 5 : Configuration Apache (.htaccess)

### 5.1 Fichier `.htaccess` à la racine

Créez/modifiez `.htaccess` à la racine (même niveau que `artisan`) :

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteRule ^(.*)$ public/$1 [L]
</IfModule>
```

### 5.2 Fichier `.htaccess` dans `public/`

Vérifiez que `public/.htaccess` contient :

```apache
<IfModule mod_rewrite.c>
    <IfModule mod_negotiation.c>
        Options -MultiViews -Indexes
    </IfModule>

    RewriteEngine On

    # Handle Authorization Header
    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

    # Redirect Trailing Slashes If Not A Folder...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} (.+)/$
    RewriteRule ^ %1 [L,R=301]

    # Send Requests To Front Controller...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>
```

## 🔄 Étape 6 : Configuration pour O2switch

### 6.1 Adapter le baseURL pour la production

**Important** : Sur O2switch, votre application sera probablement à la racine, donc le `baseURL` dans `resources/js/lib/axios.js` devrait être vide ou détecter automatiquement.

✅ **La fonction `getBaseURL()` a été mise à jour** pour détecter automatiquement l'environnement :
- En développement WAMP avec `/public/` : détecte automatiquement
- En production à la racine : retourne `''` (vide)
- En production dans un sous-dossier : s'adapte automatiquement

**Aucune modification nécessaire** - la détection est automatique !

### 6.2 Vérifier vite.config.ts

**Important** : Assurez-vous que `vite.config.ts` n'a **PAS** de `base` défini pour la production :

```typescript
// ✅ CORRECT pour production
export default defineConfig({
    plugins: [...],
    resolve: {...},
    // PAS de base ici !
});
```

Le plugin Laravel Vite utilise automatiquement `APP_URL` depuis `.env`.

### 6.2 Mettre à jour APP_URL

Dans `.env` sur le serveur :
```env
APP_URL=https://votre-domaine.com
```

## 🚀 Étape 7 : Finalisation sur le Serveur

### 7.1 Commandes à exécuter (si SSH disponible)

```bash
cd /home/votre-compte/www

# Générer la clé d'application
php artisan key:generate

# Optimiser
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Créer le lien symbolique pour storage
php artisan storage:link

# Vérifier les permissions
chmod -R 755 storage bootstrap/cache
```

### 7.2 Si SSH non disponible

Vous devrez :
1. **Générer `APP_KEY` localement** et l'ajouter dans `.env`
2. **Vérifier manuellement** que les dossiers `storage/` sont accessibles
3. **Tester l'application** via le navigateur

## ✅ Étape 8 : Vérifications Post-Déploiement

### 8.1 Tests à effectuer

1. **Accéder à l'URL** : `https://votre-domaine.com`
2. **Vérifier les logs** : `storage/logs/laravel.log`
3. **Tester la connexion** : Se connecter avec un compte
4. **Tester les API** : Vérifier que les appels API fonctionnent
5. **Tester les téléchargements** : Vérifier les exports PDF/CSV
6. **Vérifier les assets** : CSS et JS doivent se charger correctement

### 8.2 Problèmes courants

**Erreur 500** :
- Vérifier les permissions `storage/` et `bootstrap/cache/`
- Vérifier les logs dans `storage/logs/laravel.log`
- Vérifier que `APP_KEY` est défini dans `.env`

**Assets non chargés** :
- Vérifier que `npm run build` a été exécuté
- Vérifier que `public/build/` contient les fichiers
- Vérifier les permissions de `public/build/`

**Erreurs de base de données** :
- Vérifier les credentials dans `.env`
- Vérifier que la base existe et est accessible
- Vérifier les privilèges de l'utilisateur DB

**Erreurs 404 sur les routes** :
- Vérifier que `public/.htaccess` est correct
- Vérifier que `mod_rewrite` est activé sur O2switch
- Vérifier la configuration Apache

**Erreur "Class 'PDO' not found"** :
- ⚠️ **PROBLÈME COURANT sur O2Switch** - Voir la section dédiée ci-dessous

## 📝 Checklist de Déploiement

- [ ] Assets compilés (`npm run build`)
- [ ] Composer installé sans dev (`composer install --no-dev`)
- [ ] Fichiers uploadés sur le serveur
- [ ] Base de données créée et importée
- [ ] Fichier `.env` créé avec les bonnes valeurs
- [ ] `APP_KEY` généré
- [ ] Permissions `storage/` et `bootstrap/cache/` configurées
- [ ] `.htaccess` configuré correctement
- [ ] `APP_URL` mis à jour dans `.env`
- [ ] Caches optimisés (`config:cache`, `route:cache`, `view:cache`)
- [ ] Application testée et fonctionnelle

## 🔒 Sécurité Post-Déploiement

1. **Vérifier que `.env` n'est pas accessible** publiquement
2. **Désactiver `APP_DEBUG=false`** en production
3. **Vérifier les permissions** des fichiers sensibles
4. **Configurer HTTPS** (O2switch le fait généralement automatiquement)
5. **Mettre à jour régulièrement** les dépendances

## 🔧 Dépannage : Erreur "Class 'PDO' not found" sur O2Switch

### Problème

L'erreur `Class "PDO" not found` signifie que l'extension PDO n'est pas activée dans le PHP utilisé par votre hébergement O2Switch.

### Solutions (essayez dans cet ordre)

#### Solution 1 : Via le Panneau O2Switch (RECOMMANDÉ)

1. **Connectez-vous à votre panneau client O2Switch**
2. **Allez dans la section "PHP" ou "Configuration PHP"**
3. **Activez les extensions suivantes** :
   - ✅ `pdo`
   - ✅ `pdo_mysql`
4. **Sauvegardez** et attendez quelques minutes que les changements soient appliqués

#### Solution 2 : Créer un fichier `.user.ini` (si Solution 1 ne fonctionne pas)

1. **Connectez-vous en FTP/SFTP** sur votre serveur O2Switch
2. **Créez un fichier `.user.ini`** à la racine de votre site (même niveau que `public/`)
3. **Ajoutez ces lignes** dans `.user.ini` :

```ini
extension=pdo
extension=pdo_mysql
```

4. **Sauvegardez** et attendez quelques minutes
5. **Redémarrez PHP** si possible via le panneau O2Switch

#### Solution 3 : Créer un fichier `php.ini` local (si Solutions 1 et 2 ne fonctionnent pas)

1. **Connectez-vous en FTP/SFTP**
2. **Créez un fichier `php.ini`** à la racine de votre site
3. **Ajoutez ces lignes** :

```ini
extension=pdo
extension=pdo_mysql
```

4. **Sauvegardez** et attendez quelques minutes

#### Solution 4 : Modifier le `.htaccess` (méthode alternative)

Ajoutez ces lignes **au début** de votre fichier `.htaccess` à la racine (même niveau que `public/`) :

```apache
# Activer PDO
<IfModule mod_php.c>
    php_value extension pdo
    php_value extension pdo_mysql
</IfModule>
```

**Note** : Cette méthode ne fonctionne que si `mod_php` est activé sur O2Switch (peut ne pas fonctionner avec PHP-FPM).

#### Solution 5 : Contacter le Support O2Switch

Si aucune des solutions ci-dessus ne fonctionne :

1. **Contactez le support O2Switch** via votre panneau client
2. **Demandez explicitement** :
   - "Pouvez-vous activer les extensions PHP `pdo` et `pdo_mysql` pour mon compte ?"
   - "J'ai besoin de PDO pour Laravel 12"
3. **Fournissez votre nom de domaine** et votre identifiant client

### Vérification

Après avoir appliqué une solution, vérifiez que PDO est activé :

1. **Créez un fichier `public/test_pdo.php`** sur votre serveur :

```php
<?php
if (extension_loaded('pdo') && extension_loaded('pdo_mysql')) {
    echo "✅ PDO et PDO_MySQL sont activés";
    if (class_exists('PDO')) {
        $drivers = PDO::getAvailableDrivers();
        echo "<br>Drivers disponibles : " . implode(', ', $drivers);
    }
} else {
    echo "❌ PDO ou PDO_MySQL ne sont pas activés";
    echo "<br>PDO : " . (extension_loaded('pdo') ? 'Oui' : 'Non');
    echo "<br>PDO_MySQL : " . (extension_loaded('pdo_mysql') ? 'Oui' : 'Non');
}
?>
```

2. **Accédez à** : `https://votre-domaine.com/test_pdo.php`
3. **Vous devriez voir** : "✅ PDO et PDO_MySQL sont activés"
4. **⚠️ SUPPRIMEZ** `public/test_pdo.php` après vérification (sécurité)

### Vider le cache Laravel

Après avoir activé PDO, videz le cache Laravel :

```bash
# Si SSH disponible
php artisan config:clear
php artisan cache:clear
php artisan optimize:clear
```

Ou via FTP, supprimez manuellement :
- `bootstrap/cache/config.php`
- `storage/framework/cache/*` (contenu du dossier, pas le dossier lui-même)

### Notes importantes

- ⏱️ **Les changements peuvent prendre 5-10 minutes** pour être appliqués sur O2Switch
- 🔄 **Redémarrez PHP** si possible via le panneau après modification
- 📝 **Vérifiez toujours** avec `test_pdo.php` avant de supprimer le fichier
- 🔒 **Supprimez** `test_pdo.php` après vérification pour des raisons de sécurité

## 📞 Support O2switch

Si vous rencontrez des problèmes spécifiques à O2switch :
- **Documentation** : https://www.o2switch.fr/support/
- **Support** : Via le panneau client O2switch
- **Vérifier PHP version** : Doit être >= 8.1 pour Laravel 12
- **Pour PDO** : Contactez le support si les solutions ci-dessus ne fonctionnent pas

## 🎯 Notes Importantes

1. **O2switch utilise généralement PHP 8.1+** - Vérifiez la compatibilité
2. **Les chemins peuvent différer** - Adaptez `getBaseURL()` si nécessaire
3. **Les assets doivent être compilés** avant l'upload
4. **La base de données doit être créée** avant la première connexion
5. **Les permissions sont cruciales** - Vérifiez-les régulièrement

---

**Bon déploiement ! 🚀**

