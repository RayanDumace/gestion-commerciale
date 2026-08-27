# 🚀 Déploiement Simple BOZA sur WAMP

## Configuration Simple : Accès via localhost/BOZA

### ✅ Étape 1 : Vérifier le fichier .htaccess

Le fichier `.htaccess` a été créé à la racine du projet. Il redirige automatiquement vers le dossier `public/`.

### ✅ Étape 2 : Configurer le fichier .env

Modifiez votre fichier `.env` :

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=http://localhost/BOZA

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=votre_base_de_donnees
DB_USERNAME=root
DB_PASSWORD=
```

### ✅ Étape 3 : Vérifier mod_rewrite

1. Cliquez sur l'icône WAMP
2. Apache → Modules Apache
3. Vérifiez que `rewrite_module` est **coché**
4. Si ce n'est pas le cas, cochez-le et redémarrez Apache

### ✅ Étape 4 : Créer la base de données

1. Ouvrez phpMyAdmin : http://localhost/phpmyadmin
2. Créez une nouvelle base de données (ex: `boza_db`)
3. Notez le nom dans votre `.env` (DB_DATABASE)

### ✅ Étape 5 : Exécuter les migrations

```bash
php artisan migrate --force
```

Si vous avez des seeders :
```bash
php artisan db:seed --force
```

### ✅ Étape 6 : Optimiser l'application

Exécutez le script de déploiement :
```bash
deploy_wamp.bat
```

Ou manuellement :
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### ✅ Étape 7 : Accéder à l'application

Ouvrez votre navigateur et allez sur : **http://localhost/BOZA**

---

## 🔧 Vérifications Rapides

### Vérifier que mod_rewrite fonctionne

Si vous voyez une erreur 500 ou une page blanche :
1. Vérifiez que `mod_rewrite` est activé dans WAMP
2. Vérifiez les logs : `storage/logs/laravel.log`
3. Activez temporairement `APP_DEBUG=true` dans `.env` pour voir l'erreur

### Vérifier les permissions

Assurez-vous que ces dossiers sont accessibles en écriture :
- `storage/` (et tous ses sous-dossiers)
- `bootstrap/cache/`

### Vérifier la base de données

Si erreur de connexion :
1. Vérifiez que MySQL est démarré dans WAMP
2. Vérifiez les identifiants dans `.env`
3. Testez la connexion avec phpMyAdmin

---

## 📝 Commandes Utiles

```bash
# Optimiser pour la production
deploy_wamp.bat

# Vider les caches (si problème)
php artisan optimize:clear

# Recréer les caches
php artisan optimize

# Vérifier la configuration
php artisan config:show
```

---

## ⚠️ Important

- ❌ **Ne jamais** utiliser `composer run dev` en production
- ✅ Les assets sont déjà compilés avec `npm run build`
- ✅ Utilisez directement Apache, pas `php artisan serve`
- ✅ Gardez `APP_DEBUG=false` en production

