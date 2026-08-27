# Configuration VirtualHost pour BOZA sur WAMP

## Méthode Automatique (Recommandée)

### Étape 1 : Exécuter le script PowerShell

1. Ouvrez PowerShell **en tant qu'Administrateur** :
   - Clic droit sur PowerShell → "Exécuter en tant qu'administrateur"

2. Naviguez vers le dossier du projet :
   ```powershell
   cd C:\wamp64\www\BOZA
   ```

3. Exécutez le script :
   ```powershell
   .\configurer_vhost.ps1
   ```

Le script va automatiquement :
- Trouver le fichier `httpd-vhosts.conf` de WAMP
- Ajouter la configuration VirtualHost
- Modifier le fichier `hosts` Windows

### Étape 2 : Redémarrer Apache

1. Cliquez sur l'icône WAMP dans la barre des tâches
2. Cliquez sur "Redémarrer tous les services" ou "Redémarrer Apache"

### Étape 3 : Vérifier mod_rewrite

1. Cliquez sur l'icône WAMP
2. Apache → Modules Apache
3. Vérifiez que `rewrite_module` est coché
4. Si ce n'est pas le cas, cochez-le et redémarrez Apache

### Étape 4 : Tester l'application

Ouvrez votre navigateur et accédez à : **http://boza.local**

---

## Méthode Manuelle

Si vous préférez configurer manuellement :

### 1. Configurer le VirtualHost

1. Trouvez le fichier `httpd-vhosts.conf` :
   - Chemin généralement : `C:\wamp64\bin\apache\apache2.x.x\conf\extra\httpd-vhosts.conf`
   - Ou via WAMP : Cliquez sur l'icône WAMP → Apache → httpd-vhosts.conf

2. Ouvrez le fichier avec un éditeur de texte (Notepad++ recommandé)

3. Ajoutez cette configuration à la fin du fichier :

```apache
<VirtualHost *:80>
    ServerName boza.local
    DocumentRoot "C:/wamp64/www/BOZA/public"
    
    <Directory "C:/wamp64/www/BOZA/public">
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog "C:/wamp64/logs/boza_error.log"
    CustomLog "C:/wamp64/logs/boza_access.log" common
    
    DirectoryIndex index.php index.html
</VirtualHost>
```

**Important** : Utilisez des slashes `/` dans les chemins, pas des backslashes `\`

4. Sauvegardez le fichier

### 2. Modifier le fichier hosts Windows

1. Ouvrez le Bloc-notes **en tant qu'Administrateur** :
   - Clic droit sur Bloc-notes → "Exécuter en tant qu'administrateur"

2. Ouvrez le fichier : `C:\Windows\System32\drivers\etc\hosts`

3. Ajoutez cette ligne à la fin :
   ```
   127.0.0.1    boza.local
   ```

4. Sauvegardez le fichier

### 3. Vérifier que mod_rewrite est activé

1. Cliquez sur l'icône WAMP
2. Apache → Modules Apache
3. Vérifiez que `rewrite_module` est coché
4. Si ce n'est pas le cas, cochez-le

### 4. Redémarrer Apache

1. Cliquez sur l'icône WAMP
2. Cliquez sur "Redémarrer tous les services"

### 5. Mettre à jour APP_URL dans .env

Modifiez votre fichier `.env` pour utiliser le nouveau domaine :

```env
APP_URL=http://boza.local
```

Puis recréez le cache de configuration :

```bash
php artisan config:cache
```

---

## Vérification

### Test 1 : Vérifier que le VirtualHost fonctionne

Ouvrez votre navigateur et accédez à : **http://boza.local**

Si vous voyez votre application Laravel, c'est bon !

### Test 2 : Vérifier les logs

Si vous avez des problèmes, consultez les logs :
- Erreurs Apache : `C:\wamp64\logs\boza_error.log`
- Logs Laravel : `storage\logs\laravel.log`

### Test 3 : Vérifier la syntaxe Apache

Dans PowerShell (en tant qu'Administrateur) :

```powershell
cd C:\wamp64\bin\apache\apache2.x.x\bin
.\httpd.exe -t
```

Si vous voyez "Syntax OK", tout est bon !

---

## Dépannage

### Le site ne se charge pas

1. Vérifiez que Apache est démarré dans WAMP
2. Vérifiez que le fichier `hosts` a bien été modifié
3. Vérifiez les logs d'erreur Apache : `C:\wamp64\logs\boza_error.log`
4. Vérifiez que le chemin dans VirtualHost est correct (utilisez `/` pas `\`)

### Erreur "Forbidden" ou 403

1. Vérifiez que le chemin `C:/wamp64/www/BOZA/public` existe
2. Vérifiez les permissions du dossier
3. Vérifiez que `Require all granted` est présent dans la configuration

### Erreur 500

1. Activez temporairement `APP_DEBUG=true` dans `.env`
2. Consultez `storage\logs\laravel.log`
3. Vérifiez que les permissions sur `storage/` et `bootstrap/cache/` sont correctes

### mod_rewrite ne fonctionne pas

1. Vérifiez que `mod_rewrite` est activé dans WAMP
2. Vérifiez que `AllowOverride All` est présent dans votre VirtualHost
3. Redémarrez Apache après activation de mod_rewrite

---

## Avantages du VirtualHost

✅ URL propre : `http://boza.local` au lieu de `http://localhost/BOZA/public`  
✅ Sécurité : Le dossier racine du projet n'est pas accessible directement  
✅ Performance : Configuration optimisée pour Laravel  
✅ Logs séparés : Logs spécifiques pour votre application  
✅ Plusieurs projets : Facile de gérer plusieurs applications Laravel

