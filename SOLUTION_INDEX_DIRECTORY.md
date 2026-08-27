# 🔧 Solution : Apache affiche l'index du répertoire

## Problème

Quand vous accédez à `http://localhost/BOZA/`, Apache affiche la liste des fichiers au lieu de rediriger vers `public/`.

Cela signifie que le fichier `.htaccess` n'est **pas lu** par Apache.

## ✅ Solutions

### Solution 1 : Vérifier mod_rewrite (PRIORITAIRE)

1. **Cliquez sur l'icône WAMP**
2. **Apache** → **Modules Apache**
3. **Vérifiez** que `rewrite_module` est **coché**
4. Si ce n'est pas le cas, **cochez-le**
5. **Redémarrez Apache**

### Solution 2 : Vérifier AllowOverride dans httpd.conf

Le fichier `httpd.conf` devrait avoir :
```apache
<Directory "${INSTALL_DIR}/www/">
    AllowOverride all
    ...
</Directory>
```

Mais parfois, WAMP peut avoir une configuration spécifique pour les sous-dossiers.

**Vérifiez** dans `httpd.conf` s'il y a une section spécifique pour `/BOZA` ou si `AllowOverride` est bien sur `all` pour le dossier `www`.

### Solution 3 : Créer un fichier .htaccess plus simple

Essayez cette version simplifiée du `.htaccess` :

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ public/$1 [L]
```

### Solution 4 : Utiliser directement public/ (RECOMMANDÉ)

Si le `.htaccess` ne fonctionne toujours pas, utilisez directement le dossier `public/` :

1. **Accédez via** : `http://localhost/BOZA/public/`
2. **Mettez à jour** `vite.config.ts` :
   ```typescript
   base: '/BOZA/public/',
   ```
3. **Mettez à jour** `.env` :
   ```env
   APP_URL=http://localhost/BOZA/public
   ```
4. **Recompilez** les assets :
   ```bash
   npm run build
   ```
5. **Recréez** le cache :
   ```bash
   php artisan config:cache
   ```

## 🔍 Test de Diagnostic

### Test 1 : Vérifier mod_rewrite

Accédez à : `http://localhost/BOZA/test_htaccess.php`

Si vous voyez "mod_rewrite est activé" → mod_rewrite fonctionne
Si vous voyez "mod_rewrite n'est PAS activé" → Activez-le dans WAMP

### Test 2 : Vérifier que .htaccess est lu

Créez un fichier `.htaccess` de test avec juste :
```apache
# Test
```

Si Apache affiche toujours l'index, le `.htaccess` n'est pas lu du tout.

### Test 3 : Vérifier les logs Apache

1. **WAMP** → **Apache** → **Logs** → **Error Log**
2. Regardez s'il y a des erreurs liées à `.htaccess` ou `mod_rewrite`

## ⚠️ Note Importante

Sur Windows avec WAMP, parfois le `.htaccess` ne fonctionne pas même si tout est configuré correctement. Dans ce cas, **utilisez directement `http://localhost/BOZA/public/`** comme solution de contournement.

C'est une solution valide et fonctionnelle pour la production !

