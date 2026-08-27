# 🔧 Dépannage Erreur 404 sur http://localhost/BOZA/

## Problème

Erreur 404 même avec `http://localhost/BOZA/` (majuscules).

## ✅ Vérifications à Faire

### 1. Tester l'accès direct au dossier public

Essayez d'accéder directement à :
**http://localhost/BOZA/public/**

Si cela fonctionne, le problème vient du `.htaccess` à la racine qui ne redirige pas correctement.

### 2. Vérifier mod_rewrite

1. Cliquez sur l'icône WAMP
2. Apache → Modules Apache
3. **Vérifiez** que `rewrite_module` est **coché**
4. Si ce n'est pas le cas, **cochez-le**
5. **Redémarrez Apache**

### 3. Tester le fichier test_htaccess.php

1. Accédez à : **http://localhost/BOZA/test_htaccess.php**
2. Cela vous dira si mod_rewrite est activé

### 4. Vérifier les logs Apache

1. Cliquez sur l'icône WAMP
2. Apache → Logs → Error Log
3. Regardez les dernières lignes pour voir les erreurs

### 5. Vérifier que AllowOverride est activé

Dans votre `httpd.conf`, vous avez déjà :
```apache
<Directory "${INSTALL_DIR}/www/">
    AllowOverride all
    ...
</Directory>
```

C'est correct ! ✅

## 🔧 Solutions

### Solution 1 : Améliorer le .htaccess

Le fichier `.htaccess` actuel devrait fonctionner, mais essayons une version plus robuste :

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    
    # Ne pas rediriger si c'est déjà dans public
    RewriteCond %{REQUEST_URI} !^/BOZA/public/
    
    # Ne pas rediriger les fichiers existants
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    
    # Rediriger vers public
    RewriteRule ^(.*)$ public/$1 [L]
</IfModule>
```

### Solution 2 : Vérifier la syntaxe Apache

Dans PowerShell (en Administrateur) :

```powershell
cd C:\wamp64\bin\apache\apache2.x.x\bin
.\httpd.exe -t
```

Si vous voyez "Syntax OK", la configuration est correcte.

### Solution 3 : Utiliser directement public/

En attendant que le .htaccess fonctionne, vous pouvez :

1. Accéder directement via : **http://localhost/BOZA/public/**
2. Mettre à jour `APP_URL` dans `.env` :
   ```env
   APP_URL=http://localhost/BOZA/public
   ```
3. Mettre à jour `vite.config.ts` :
   ```typescript
   base: '/BOZA/public/',
   ```
4. Recompiler : `npm run build`
5. Recréer le cache : `php artisan config:cache`

## 📝 Test Rapide

1. **Test 1** : http://localhost/BOZA/test_htaccess.php
   - Si ça fonctionne → PHP fonctionne, problème avec .htaccess
   - Si erreur 404 → Problème plus profond

2. **Test 2** : http://localhost/BOZA/public/
   - Si ça fonctionne → Laravel fonctionne, problème avec .htaccess
   - Si erreur 404 → Problème avec Laravel ou permissions

3. **Test 3** : http://localhost/BOZA/public/index.php
   - Si ça fonctionne → Laravel fonctionne
   - Si erreur → Vérifier les logs Laravel

## ⚠️ Note Importante

Sur Windows avec WAMP, parfois le `.htaccess` ne fonctionne pas immédiatement même si tout est configuré correctement. Dans ce cas, utilisez directement `http://localhost/BOZA/public/` comme URL de base.

