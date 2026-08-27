# 🔧 Test et Dépannage du .htaccess

## ✅ Vérifications Effectuées

D'après votre fichier `httpd.conf`, tout est correctement configuré :

- ✅ `AllowOverride all` est activé pour le dossier `www`
- ✅ `mod_rewrite` est chargé (`LoadModule rewrite_module`)
- ✅ Le fichier `.htaccess` existe à la racine

## 🔄 Actions à Faire Maintenant

### 1. Redémarrer Apache

**IMPORTANT** : Après toute modification de `.htaccess` ou de `httpd.conf`, vous devez redémarrer Apache :

1. Cliquez sur l'icône WAMP
2. Cliquez sur "Redémarrer tous les services" ou "Redémarrer Apache"

### 2. Vider le Cache du Navigateur

- Appuyez sur `Ctrl + Shift + Delete`
- Cochez "Images et fichiers en cache"
- Cliquez sur "Effacer les données"

### 3. Tester l'Application

Ouvrez votre navigateur et allez sur : **http://localhost/BOZA**

## 🔍 Si ça ne fonctionne toujours pas

### Vérifier les Logs Apache

1. Cliquez sur l'icône WAMP
2. Apache → Logs → Error Log
3. Regardez les dernières lignes pour voir les erreurs

### Vérifier les Logs Laravel

Consultez : `storage/logs/laravel.log`

### Test Direct

Essayez d'accéder directement au dossier public :
**http://localhost/BOZA/public**

Si cela fonctionne, le problème vient du `.htaccess`. Si cela ne fonctionne pas non plus, le problème vient de Laravel lui-même.

### Vérifier que mod_rewrite est bien activé

Dans PowerShell :
```powershell
php -r "echo apache_get_modules();" | Select-String "rewrite"
```

Ou vérifiez dans WAMP :
- WAMP → Apache → Modules Apache
- Vérifiez que `rewrite_module` est coché

## 📝 Contenu du .htaccess

Le fichier `.htaccess` à la racine doit contenir :

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    
    # Rediriger toutes les requêtes vers le dossier public
    RewriteCond %{REQUEST_URI} !^/public/
    RewriteRule ^(.*)$ public/$1 [L]
</IfModule>
```

## ⚠️ Note Importante

Le fichier `.htaccess` à la racine redirige vers `public/`, et le fichier `public/.htaccess` gère ensuite le routage Laravel. Les deux fichiers sont nécessaires !

