# 📞 Message pour le Support O2Switch

## Message à envoyer

```
Bonjour,

J'ai un problème avec le chargement des extensions PDO sur mon hébergement O2Switch.

SITUATION :
- Domaine : boza.em360.exceltax.org
- Version PHP : 8.4.15
- php.ini utilisé : /opt/alt/php84/etc/php.ini
- Extension directory : /opt/alt/php84/usr/lib64/php/modules

PROBLÈME :
Les extensions PDO et PDO_MySQL ne sont pas chargées par PHP, même si :
1. Elles sont activées dans le panneau O2Switch
2. Les fichiers .so existent et sont lisibles :
   - /opt/alt/php84/usr/lib64/php/modules/pdo.so (147,256 bytes)
   - /opt/alt/php84/usr/lib64/php/modules/pdo_mysql.so (45,840 bytes)
3. J'ai créé un fichier .user.ini à la racine avec :
   extension=/opt/alt/php84/usr/lib64/php/modules/pdo.so
   extension=/opt/alt/php84/usr/lib64/php/modules/pdo_mysql.so
4. J'ai aussi créé un fichier php.ini à la racine avec le même contenu

RÉSULTAT :
- extension_loaded('pdo') retourne false
- extension_loaded('pdo_mysql') retourne false
- class_exists('PDO') retourne false
- Erreur Laravel : "Class 'PDO' not found"

QUESTION :
Pouvez-vous vérifier pourquoi les extensions ne sont pas chargées malgré :
- L'activation dans le panneau
- La présence des fichiers .so
- La configuration dans .user.ini et php.ini

Y a-t-il une configuration spécifique nécessaire pour PHP 8.4 avec PHP-FPM sur O2Switch ?

Merci pour votre aide.
```

## Informations supplémentaires à fournir si demandées

- **Identifiant client** : [votre identifiant]
- **Test effectué** : https://boza.em360.exceltax.org/test_extensions_simple.php
- **Fichiers de configuration créés** :
  - `.user.ini` à la racine du site
  - `php.ini` à la racine du site
- **Contenu des fichiers** :
  ```
  extension=/opt/alt/php84/usr/lib64/php/modules/pdo.so
  extension=/opt/alt/php84/usr/lib64/php/modules/pdo_mysql.so
  ```

## Où envoyer le message

1. Connectez-vous à votre panneau O2Switch : https://www.o2switch.fr/clientarea.php
2. Allez dans **Support** → **Ouvrir un ticket**
3. Sélectionnez **Support technique**
4. Copiez-collez le message ci-dessus
5. Joignez une capture d'écran de la page de test si possible

---

**Bon courage ! 🚀**
