# 🔧 Résolution : Erreur "Class 'PDO' not found" sur O2Switch

## ⚠️ Diagnostic

**Ce n'est PAS un problème de code Laravel** ✅  
**C'est un problème de configuration PHP sur le serveur O2Switch** ❌

L'extension PDO n'est pas chargée par PHP sur votre hébergement.

---

## ✅ Solution Immédiate (3 étapes)

### Étape 1 : Vérifier l'état actuel

1. **Accédez à** : `https://boza.em360.exceltax.org/test_pdo_o2switch.php`
2. **Notez ce que vous voyez** :
   - ✅ Si PDO est activé → Le problème vient d'ailleurs
   - ❌ Si PDO n'est pas activé → Continuez avec l'étape 2

### Étape 2 : Télécharger le fichier `.user.ini` sur le serveur

**Option A : Utiliser la syntaxe simple (RECOMMANDÉ en premier)**

1. **Connectez-vous en FTP/SFTP** sur O2Switch
2. **Naviguez vers la racine** (même niveau que `public/`, `app/`, etc.)
3. **Téléchargez le fichier `user.ini`** (sans point) depuis votre projet local
4. **Renommez-le en `.user.ini`** (avec le point au début) via FTP
5. **Vérifiez le contenu** doit être exactement :
   ```ini
   extension=pdo
   extension=pdo_mysql
   ```

**Option B : Si Option A ne fonctionne pas, utiliser les chemins complets**

1. **Téléchargez le fichier `.user.ini.final`** depuis votre projet local
2. **Renommez-le en `.user.ini`** sur le serveur
3. **Vérifiez le contenu** doit être :
   ```ini
   extension=/opt/alt/php84/usr/lib64/php/modules/pdo.so
   extension=/opt/alt/php84/usr/lib64/php/modules/pdo_mysql.so
   ```

### Étape 3 : Attendre et vérifier

1. **Attendez 5-10 minutes** pour que les changements soient appliqués
2. **Rechargez** : `https://boza.em360.exceltax.org/test_pdo_o2switch.php`
3. **Vous devriez voir** : ✅ PDO et PDO_MySQL sont activés !

---

## 🔄 Solutions Alternatives

### Solution Alternative 1 : Via le Panneau O2Switch

1. **Connectez-vous** à votre panneau client O2Switch
2. **Allez dans** "PHP" ou "Configuration PHP"
3. **Activez** :
   - ✅ `pdo`
   - ✅ `pdo_mysql`
4. **Sauvegardez** et attendez 5-10 minutes

### Solution Alternative 2 : Créer un fichier `php.ini`

Si `.user.ini` ne fonctionne pas :

1. **Créez un fichier `php.ini`** à la racine (même niveau que `public/`)
2. **Ajoutez** :
   ```ini
   extension=pdo
   extension=pdo_mysql
   ```
3. **Sauvegardez** et attendez 5-10 minutes

---

## 📋 Checklist de Vérification

- [ ] Le fichier s'appelle exactement `.user.ini` (avec le point au début)
- [ ] Le fichier est à la racine (même niveau que `public/`)
- [ ] Le contenu contient bien `extension=pdo` et `extension=pdo_mysql`
- [ ] J'ai attendu 5-10 minutes après la modification
- [ ] J'ai vérifié avec `test_pdo_o2switch.php`

---

## 🆘 Si rien ne fonctionne

1. **Contactez le support O2Switch** avec ce message :
   > Bonjour,
   > 
   > Mon application Laravel nécessite l'extension PDO pour fonctionner.
   > J'ai activé PDO dans le panneau mais PHP ne le charge pas.
   > 
   > Pouvez-vous vérifier que l'extension PDO est bien activée pour PHP 8.4.15 ?
   > 
   > URL du site : boza.em360.exceltax.org
   > 
   > Merci.

2. **En attendant**, vérifiez que le fichier `.user.ini` est bien présent sur le serveur

---

## ⚠️ Important

- Le fichier `.user.ini` doit être à la **racine du site**, pas dans `public/`
- Attendez toujours **5-10 minutes** après chaque modification
- Vérifiez toujours avec `test_pdo_o2switch.php` avant de tester l'application
