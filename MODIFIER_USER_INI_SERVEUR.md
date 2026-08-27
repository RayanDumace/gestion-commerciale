# 🔧 Guide : Modifier .user.ini sur le Serveur O2Switch

## ✅ Diagnostic

Les fichiers `.so` existent bien :
- ✅ `pdo.so` : 147,256 bytes (présent et lisible)
- ✅ `pdo_mysql.so` : 45,840 bytes (présent et lisible)

**MAIS** le fichier `.user.ini` contient encore l'ancien contenu sans les chemins complets.

## 🎯 Solution : Modifier .user.ini avec les chemins complets

### Étape 1 : Se connecter en FTP

1. **Ouvrez FileZilla** (ou votre client FTP)
2. **Connectez-vous** à O2Switch avec vos identifiants

### Étape 2 : Trouver le fichier .user.ini

1. **Naviguez vers la racine** de votre site (même niveau que `public/`, `app/`, `artisan`)
2. **Activez l'affichage des fichiers cachés** :
   - Dans FileZilla : `Affichage` → `Afficher les fichiers cachés`
3. **Vous devriez voir** le fichier `.user.ini`

### Étape 3 : Modifier le fichier .user.ini

1. **Clic droit** sur `.user.ini` → **`Afficher/Modifier`** (ou `View/Edit`)
2. **Supprimez TOUT le contenu actuel**
3. **Remplacez par exactement ces 2 lignes** (sans commentaires, sans espaces supplémentaires) :

```ini
extension=/opt/alt/php84/usr/lib64/php/modules/pdo.so
extension=/opt/alt/php84/usr/lib64/php/modules/pdo_mysql.so
```

4. **Sauvegardez** le fichier
5. **Fermez** l'éditeur

### Étape 4 : Vérifier le contenu

1. **Clic droit** sur `.user.ini` → **`Afficher/Modifier`** à nouveau
2. **Vérifiez** que le contenu est exactement :

```
extension=/opt/alt/php84/usr/lib64/php/modules/pdo.so
extension=/opt/alt/php84/usr/lib64/php/modules/pdo_mysql.so
```

⚠️ **Important** :
- Pas de lignes vides au début ou à la fin
- Pas de commentaires (lignes commençant par `;`)
- Exactement ces 2 lignes, rien d'autre

### Étape 5 : Attendre et tester

1. **Attendez 5-10 minutes** (O2Switch met du temps à appliquer les changements)
2. **Testez** : `https://boza.em360.exceltax.org/test_pdo_o2switch.php`
3. **Vous devriez voir** :
   - ✅ PDO et PDO_MySQL sont activés !
   - Drivers PDO disponibles : mysql, sqlite

## 🔄 Si ça ne fonctionne toujours pas

### Alternative 1 : Modifier php.ini

1. **Ouvrez** le fichier `php.ini` à la racine
2. **Remplacez tout le contenu** par :

```ini
extension=/opt/alt/php84/usr/lib64/php/modules/pdo.so
extension=/opt/alt/php84/usr/lib64/php/modules/pdo_mysql.so
```

3. **Sauvegardez** et attendez 5-10 minutes

### Alternative 2 : Vérifier les permissions

1. **Clic droit** sur `.user.ini` → **Propriétés** (ou `File Attributes`)
2. **Vérifiez** que les permissions sont : `644` ou `644`
3. Si différent, modifiez les permissions

### Alternative 3 : Contacter le support O2Switch

Si après avoir modifié les deux fichiers (`.user.ini` et `php.ini`) avec les chemins complets, PDO n'est toujours pas chargé, contactez le support :

```
Bonjour,

J'ai activé PDO dans le panneau O2Switch, mais PHP ne charge pas les extensions.

Les fichiers .so existent bien :
- /opt/alt/php84/usr/lib64/php/modules/pdo.so (147,256 bytes)
- /opt/alt/php84/usr/lib64/php/modules/pdo_mysql.so (45,840 bytes)

J'ai créé un fichier .user.ini à la racine avec les chemins complets :
extension=/opt/alt/php84/usr/lib64/php/modules/pdo.so
extension=/opt/alt/php84/usr/lib64/php/modules/pdo_mysql.so

Mais les extensions ne sont toujours pas chargées.

Domaine : boza.em360.exceltax.org
PHP : 8.4.15
php.ini : /opt/alt/php84/etc/php.ini
Extension dir : /opt/alt/php84/usr/lib64/php/modules

Pouvez-vous vérifier pourquoi les extensions ne sont pas chargées malgré la configuration ?

Merci
```

## 📋 Checklist

- [ ] Connecté en FTP sur O2Switch
- [ ] Fichier `.user.ini` trouvé à la racine
- [ ] Ancien contenu supprimé
- [ ] Nouveau contenu avec chemins complets ajouté
- [ ] Contenu vérifié (exactement 2 lignes, pas de commentaires)
- [ ] Fichier sauvegardé
- [ ] Attendu 5-10 minutes
- [ ] Testé avec `test_pdo_o2switch.php`
- [ ] Si échec : Essayé `php.ini` avec chemins complets
- [ ] Si échec : Contacté le support O2Switch

---

**Bon courage ! 🚀**
