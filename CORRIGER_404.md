# 🔧 Corriger l'erreur 404 sur localhost/BOZA

## Problème

L'erreur 404 signifie que le fichier `.htaccess` à la racine n'est pas lu par Apache. Cela arrive généralement parce que `AllowOverride` n'est pas activé pour le dossier `www` dans WAMP.

## ✅ Solution : Activer AllowOverride dans WAMP

### Méthode 1 : Via le menu WAMP (Recommandé)

1. **Cliquez sur l'icône WAMP** dans la barre des tâches
2. **Apache** → **httpd.conf**
3. **Cherchez** (Ctrl+F) : `AllowOverride`
4. **Trouvez** la section qui concerne le dossier `www` :

```apache
<Directory "c:/wamp64/www/">
    Options +Indexes +FollowSymLinks +MultiViews
    AllowOverride None
    Require all granted
</Directory>
```

5. **Remplacez** `AllowOverride None` par `AllowOverride All` :

```apache
<Directory "c:/wamp64/www/">
    Options +Indexes +FollowSymLinks +MultiViews
    AllowOverride All
    Require all granted
</Directory>
```

6. **Sauvegardez** le fichier
7. **Redémarrez Apache** dans WAMP

### Méthode 2 : Vérifier mod_rewrite

1. **Cliquez sur l'icône WAMP**
2. **Apache** → **Modules Apache**
3. **Vérifiez** que `rewrite_module` est **coché**
4. Si ce n'est pas le cas, **cochez-le** et **redémarrez Apache**

## 🔍 Vérifications

### Vérifier que le .htaccess existe

Le fichier `.htaccess` doit exister à la racine : `C:\wamp64\www\BOZA\.htaccess`

### Vérifier le contenu du .htaccess

Le fichier doit contenir :
```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteRule ^(.*)$ public/$1 [L]
</IfModule>
```

### Tester après correction

1. **Redémarrez Apache** dans WAMP
2. **Videz le cache du navigateur** (Ctrl + Shift + Delete)
3. **Essayez** : http://localhost/BOZA

## ⚠️ Si ça ne fonctionne toujours pas

### Option Alternative : Accéder directement au dossier public

En attendant que le .htaccess fonctionne, vous pouvez accéder directement à :
**http://localhost/BOZA/public**

Mais il faudra mettre à jour `APP_URL` dans `.env` :
```env
APP_URL=http://localhost/BOZA/public
```

Puis recréer le cache :
```bash
php artisan config:cache
```

## 📝 Note importante

Le fichier `httpd.conf` de WAMP se trouve généralement dans :
`C:\wamp64\bin\apache\apache2.x.x\conf\httpd.conf`

Mais il est plus facile de l'ouvrir via le menu WAMP.

