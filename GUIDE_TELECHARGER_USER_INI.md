# 📤 Guide : Télécharger .user.ini sur O2Switch

## 🎯 Objectif
Télécharger le fichier `.user.ini` sur votre serveur O2Switch pour activer PDO.

## 📋 Étape par Étape

### Étape 1 : Préparer les fichiers

Vous avez **4 fichiers** disponibles (dans l'ordre de priorité) :

1. **`user.ini`** ⭐⭐⭐ (LE PLUS SIMPLE - sans point, facile à télécharger)
2. **`.user.ini.simple`** ⭐⭐ (version simplifiée avec point)
3. **`.user.ini`** ⭐ (version avec commentaires)
4. **`php.ini`** (alternative si .user.ini ne fonctionne pas)

**💡 RECOMMANDATION** : Commencez par `user.ini` (sans point), c'est le plus simple !

### Étape 2 : Se connecter en FTP

1. **Ouvrez FileZilla** (ou votre client FTP)
2. **Connectez-vous à O2Switch** :
   - **Hôte** : `ftp.votre-domaine.com` ou l'adresse FTP fournie par O2Switch
   - **Utilisateur** : Votre identifiant FTP (dans le panneau O2Switch)
   - **Mot de passe** : Votre mot de passe FTP
   - **Port** : 21 (ou 22 pour SFTP)

### Étape 3 : Naviguer vers la racine du site

1. **Dans FileZilla**, naviguez vers la racine de votre site
2. **La racine contient** :
   - ✅ Le dossier `public/`
   - ✅ Le dossier `app/`
   - ✅ Le dossier `config/`
   - ✅ Le fichier `artisan`
   - ✅ Le fichier `composer.json`

3. **Vous êtes au bon endroit si** vous voyez ces dossiers/fichiers

### Étape 4 : Télécharger le fichier

**⭐ MÉTHODE LA PLUS SIMPLE (RECOMMANDÉE) :**

1. **Téléchargez** le fichier `user.ini` (sans point) sur le serveur
   - Glissez-déposez depuis votre ordinateur vers la racine du serveur
2. **Sur le serveur**, renommez-le en `.user.ini` :
   - Clic droit sur `user.ini` → `Renommer`
   - Tapez : `.user.ini` (avec le point au début)
   - ⚠️ **Important** : Le nom final doit être exactement `.user.ini` (point + user + point + ini)

**Alternative : Si vous préférez utiliser un fichier avec point dès le départ**

1. **Dans FileZilla**, allez dans `Affichage` → `Afficher les fichiers cachés`
2. **Téléchargez** le fichier `.user.ini.simple` ou `.user.ini` depuis votre ordinateur
3. **Si vous téléchargez `.user.ini.simple`**, renommez-le en `.user.ini` sur le serveur

### Étape 5 : Vérifier le contenu

1. **Sur le serveur**, ouvrez le fichier `.user.ini` (clic droit → `Afficher/Modifier`)
2. **Le contenu doit être exactement** :
   ```
   extension=pdo
   extension=pdo_mysql
   ```
3. **Sauvegardez** si vous avez modifié

### Étape 6 : Attendre et tester

1. **Attendez 5-10 minutes** (O2Switch met du temps à appliquer les changements)
2. **Testez** : `https://boza.em360.exceltax.org/test_pdo_o2switch.php`
3. **Vous devriez voir** :
   - ✅ `.user.ini : ✅ Trouvé`
   - ✅ `PDO et PDO_MySQL sont activés !`

### Étape 7 : Si ça ne fonctionne pas

**Essayez `php.ini` :**

1. **Téléchargez** le fichier `php.ini` à la racine
2. **Pas besoin de renommer** (il s'appelle déjà `php.ini`)
3. **Attendez 5-10 minutes**
4. **Testez** à nouveau

## 🔍 Vérification dans FileZilla

Après téléchargement, vous devriez voir dans la racine :

```
📁 app/
📁 config/
📁 public/
📁 ...
📄 .user.ini          ← Ce fichier doit être là
📄 artisan
📄 composer.json
```

## ⚠️ Problèmes courants

### Problème 1 : "Je ne vois pas le fichier .user.ini"
- **Solution** : Activez l'affichage des fichiers cachés dans FileZilla
- `Affichage` → `Afficher les fichiers cachés`

### Problème 2 : "Je ne peux pas créer un fichier commençant par un point"
- **Solution** : Téléchargez d'abord `user.ini` (sans point), puis renommez-le en `.user.ini`

### Problème 3 : "Le fichier est là mais PDO n'est toujours pas activé"
- **Vérifiez** le contenu du fichier (doit contenir exactement 2 lignes)
- **Attendez** encore 5-10 minutes
- **Essayez** le fichier `php.ini` à la place

### Problème 4 : "Je ne sais pas où est la racine"
- **La racine** est le dossier qui contient `public/`, `app/`, `artisan`
- **Ce n'est PAS** le dossier `public/` lui-même
- **Si vous êtes dans `public/`**, remontez d'un niveau

## 📞 Support

Si rien ne fonctionne après avoir essayé les deux fichiers (`.user.ini` et `php.ini`), contactez le support O2Switch avec ces informations :

```
Bonjour,

J'ai activé PDO dans le panneau, mais PHP ne le charge pas.
J'ai créé un fichier .user.ini à la racine avec :
extension=pdo
extension=pdo_mysql

Mais les extensions ne sont toujours pas chargées.

Domaine : boza.em360.exceltax.org
PHP : 8.4.15
Extension dir : /opt/alt/php84/usr/lib64/php/modules

Pouvez-vous vérifier la configuration ?

Merci
```

---

**Bon courage ! 🚀**
