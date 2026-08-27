# 🚀 Étapes Rapides de Déploiement BOZA sur WAMP

## Checklist de Déploiement

### ✅ Étape 1 : Préparer l'environnement

- [ ] WAMP est installé et fonctionne
- [ ] MySQL est démarré dans WAMP
- [ ] Base de données créée dans phpMyAdmin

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

**Note :** Le fichier `.htaccess` a déjà été créé à la racine pour rediriger vers `public/`

### ✅ Étape 4 : Créer la base de données

1. Ouvrez phpMyAdmin (via WAMP : http://localhost/phpmyadmin)
2. Créez une nouvelle base de données (ex: `boza_db`)
3. Notez le nom dans votre fichier `.env` (DB_DATABASE)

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
composer install --optimize-autoloader --no-dev
```

### ✅ Étape 7 : Tester l'application

Ouvrez votre navigateur : **http://localhost/BOZA**

---

## 🎯 Commandes Essentielles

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

## 🔧 Dépannage Rapide

| Problème | Solution |
|----------|----------|
| Site ne charge pas | Vérifier Apache démarré, hosts modifié, VirtualHost configuré |
| Erreur 500 | Activer `APP_DEBUG=true`, consulter `storage/logs/laravel.log` |
| Assets ne se chargent pas | Vérifier `npm run build` exécuté, `APP_URL` correct |
| Erreur base de données | Vérifier MySQL démarré, identifiants dans `.env` |
| mod_rewrite ne fonctionne pas | Activer dans WAMP → Apache → Modules |

---

## 📚 Documentation Complète

- **Guide complet :** `DEPLOIEMENT_WAMP.md`
- **Configuration VirtualHost :** `CONFIGURATION_VIRTUALHOST.md`
- **Fichier VirtualHost :** `wamp_vhost.conf`
- **Script PowerShell :** `configurer_vhost.ps1`

---

## ⚠️ Important

- ❌ **Ne jamais** utiliser `composer run dev` en production
- ✅ Les assets sont déjà compilés avec `npm run build`
- ✅ Utilisez directement Apache, pas `php artisan serve`
- ✅ Gardez `APP_DEBUG=false` en production

