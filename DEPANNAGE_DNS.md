# 🔧 Dépannage : Erreur DNS_PROBE_FINISHED_NXDOMAIN

Cette erreur signifie que Windows ne peut pas résoudre le domaine `boza.local`. Voici comment la corriger :

## ✅ Solution Rapide

### Méthode 1 : Script Batch (Recommandé)

1. **Clic droit** sur le fichier `ajouter_hosts.bat`
2. Sélectionnez **"Exécuter en tant qu'administrateur"**
3. Suivez les instructions à l'écran

### Méthode 2 : Modification Manuelle du fichier hosts

1. **Ouvrez le Bloc-notes en tant qu'Administrateur** :
   - Appuyez sur `Windows + S`
   - Tapez "Bloc-notes"
   - **Clic droit** → "Exécuter en tant qu'administrateur"

2. **Ouvrez le fichier hosts** :
   - Fichier → Ouvrir
   - Naviguez vers : `C:\Windows\System32\drivers\etc\`
   - Changez le filtre de "Documents texte (*.txt)" à **"Tous les fichiers (*.*)"**
   - Sélectionnez le fichier `hosts` (sans extension)
   - Ouvrez

3. **Ajoutez cette ligne à la fin du fichier** :
   ```
   127.0.0.1    boza.local
   ```

4. **Sauvegardez** le fichier (Ctrl + S)

5. **Videz le cache DNS** :
   - Ouvrez PowerShell ou CMD en tant qu'Administrateur
   - Exécutez : `ipconfig /flushdns`

## 🔍 Vérifications

### Vérifier que l'entrée a été ajoutée

Dans PowerShell (normal, pas besoin d'admin pour lire) :
```powershell
Get-Content C:\Windows\System32\drivers\etc\hosts | Select-String "boza"
```

Vous devriez voir : `127.0.0.1    boza.local`

### Vérifier la résolution DNS

Dans PowerShell :
```powershell
ping boza.local
```

Vous devriez voir : `Réponse de 127.0.0.1`

### Vérifier le VirtualHost Apache

1. Ouvrez `httpd-vhosts.conf` via WAMP :
   - Clic sur l'icône WAMP → Apache → httpd-vhosts.conf

2. Vérifiez que cette configuration existe :
   ```apache
   <VirtualHost *:80>
       ServerName boza.local
       DocumentRoot "C:/wamp64/www/BOZA/public"
       ...
   </VirtualHost>
   ```

3. Si elle n'existe pas, copiez le contenu de `wamp_vhost.conf` dans ce fichier

### Vérifier que mod_rewrite est activé

1. Clic sur l'icône WAMP
2. Apache → Modules Apache
3. Vérifiez que `rewrite_module` est **coché**
4. Si ce n'est pas le cas, cochez-le et redémarrez Apache

## 🔄 Après avoir corrigé le fichier hosts

1. **Redémarrez Apache** dans WAMP
2. **Videz le cache du navigateur** (Ctrl + Shift + Delete)
3. **Essayez à nouveau** : http://boza.local

## ⚠️ Problèmes Courants

### Le fichier hosts ne se sauvegarde pas

- Assurez-vous d'avoir ouvert le Bloc-notes **en tant qu'Administrateur**
- Vérifiez que le fichier n'est pas en lecture seule (clic droit → Propriétés)

### Le cache DNS ne se vide pas

- Exécutez `ipconfig /flushdns` dans PowerShell **en tant qu'Administrateur**
- Redémarrez votre navigateur complètement

### Apache ne répond toujours pas

1. Vérifiez que Apache est démarré dans WAMP (icône verte)
2. Vérifiez les logs d'erreur : `C:\wamp64\logs\boza_error.log`
3. Vérifiez la syntaxe Apache :
   ```powershell
   cd C:\wamp64\bin\apache\apache2.x.x\bin
   .\httpd.exe -t
   ```

## 📝 Format du fichier hosts

Le fichier `hosts` doit ressembler à ceci :

```
# Copyright (c) 1993-2009 Microsoft Corp.
#
# This is a sample HOSTS file used by Microsoft TCP/IP for Windows.
#
# ...
127.0.0.1       localhost
::1             localhost

127.0.0.1    boza.local
```

**Important** :
- Utilisez des **espaces** ou des **tabs** entre l'IP et le domaine
- Pas de ligne vide avant l'entrée (sauf si c'est la première ligne)
- Pas de `#` devant l'entrée (sauf si vous voulez la commenter)

## 🆘 Si rien ne fonctionne

Essayez d'accéder directement via l'IP :
- http://127.0.0.1/BOZA/public

Si cela fonctionne, le problème vient uniquement de la configuration DNS/hosts.

