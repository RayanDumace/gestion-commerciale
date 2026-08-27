# 🗑️ Guide de Vidage des Tables Transactionnelles

## 📋 Vue d'ensemble

Ce guide explique comment vider toutes les données transactionnelles (factures, bons, paiements, livraisons, etc.) de votre application tout en préservant la configuration et les données de référence.

## ⚠️ AVERTISSEMENTS IMPORTANTS

- ⚠️ **Cette opération est IRRÉVERSIBLE**
- ⚠️ **Créez TOUJOURS une sauvegarde avant d'exécuter**
- ⚠️ **Ne jamais exécuter en production sans test préalable**
- ⚠️ **Vérifiez que vous êtes sur la bonne base de données**

---

## 🎯 Ce qui sera supprimé

### ✅ Données supprimées (Transactionnelles)
- ✅ Toutes les factures et lignes de factures
- ✅ Tous les bons de commande et proformas
- ✅ Tous les bordereaux de livraison
- ✅ Tous les avoirs
- ✅ Tous les paiements et créances
- ✅ Tous les mouvements de stock (entrées/sorties)
- ✅ Tous les ordres de production
- ✅ Toutes les écritures comptables
- ✅ Tous les mouvements de caisse
- ✅ Toutes les opérations bancaires
- ✅ Tous les logs d'activité
- ✅ Toutes les statistiques

### 🔄 Données réinitialisées
- 🔄 Soldes clients → 0
- 🔄 Stocks articles → 0
- 🔄 Stocks par agence → 0
- 🔄 Chiffres d'affaires commerciaux → 0
- 🔄 Compteurs auto-increment → 1

### 🛡️ Données préservées (Configuration)
- ✅ Utilisateurs, rôles et permissions
- ✅ Clients et fournisseurs
- ✅ Articles et catégories
- ✅ Agences et entrepôts
- ✅ Vendeurs et commerciaux
- ✅ Modes de paiement
- ✅ Taux TVA et précomptes
- ✅ Transporteurs
- ✅ Banques et comptes bancaires
- ✅ Paramètres société
- ✅ Matières premières et marchandises

---

## 🚀 Méthodes d'exécution

### Méthode 1 : Via la commande Artisan (RECOMMANDÉE)

```bash
# Avec confirmation interactive
php artisan db:reset-transactions

# Avec création de sauvegarde automatique
php artisan db:reset-transactions --backup

# Sans confirmation (pour scripts automatisés)
php artisan db:reset-transactions --force

# Avec sauvegarde et sans confirmation
php artisan db:reset-transactions --backup --force
```

**Avantages :**
- ✅ Confirmation interactive
- ✅ Sauvegarde automatique optionnelle
- ✅ Barre de progression
- ✅ Vérification d'intégrité automatique
- ✅ Transaction sécurisée (rollback en cas d'erreur)
- ✅ Rapport détaillé

### Méthode 2 : Via SQL direct

```bash
# Pour SQLite
sqlite3 database/database.sqlite < scripts/vider_tables_transactionnelles.sql
.read scripts/vider_tables_transactionnelles.sql
```

**⚠️ Attention :** Cette méthode ne crée pas de sauvegarde automatique !

## 📝 Procédure recommandée

### 1️⃣ Préparation

```bash
# 1. Vérifier l'environnement
php artisan env

# 2. Créer une sauvegarde manuelle
php artisan backup:run --only-db

# OU copier directement la base de données
cp database/database.sqlite database/database.sqlite.backup-$(date +%Y%m%d-%H%M%S)
```

### 2️⃣ Exécution

```bash
# Option A : Avec sauvegarde automatique
php artisan db:reset-transactions --backup

# Option B : Sans sauvegarde (si déjà faite manuellement)
php artisan db:reset-transactions
```

### 3️⃣ Vérification

```bash
# Vérifier quelques tables
php artisan tinker

# Dans Tinker :
DB::table('facture_vente_directs')->count();  // Devrait retourner 0
DB::table('clients')->count();                 // Devrait retourner le nombre de clients
DB::table('articles')->count();                // Devrait retourner le nombre d'articles
```

---

## 🔍 Vérifications post-vidage

### Via Tinker

```php
php artisan tinker

// Vérifier que les tables transactionnelles sont vides
DB::table('facture_vente_directs')->count(); // 0
DB::table('bons_commande')->count();         // 0
DB::table('paiements')->count();             // 0

// Vérifier que les données de config sont présentes
DB::table('clients')->count();               // > 0
DB::table('articles')->count();              // > 0
DB::table('users')->count();                 // > 0

// Vérifier que les soldes sont à zéro
DB::table('clients')->sum('solde');          // 0
DB::table('articles')->sum('stock_actuel');  // 0
```

### Via l'application

1. Connectez-vous à l'application
2. Vérifiez qu'il n'y a plus de factures
3. Vérifiez que les clients existent toujours
4. Vérifiez que les articles existent toujours
5. Créez une nouvelle facture de test
6. Vérifiez que le numéro commence à 1

---

## 🔄 Restauration (en cas de problème)

### Si vous avez une sauvegarde

```bash
# Restaurer depuis une sauvegarde Laravel
php artisan backup:restore

# Ou restaurer manuellement (SQLite)
cp database/database.sqlite.backup-YYYYMMDD-HHMMSS database/database.sqlite

# Effacer le cache
php artisan cache:clear
php artisan config:clear
php artisan view:clear
```

---

## 📊 Scénarios d'usage

### Scénario 1 : Nettoyage de fin d'année
Vous souhaitez archiver l'année et repartir sur de nouvelles bases :

```bash
# 1. Exporter les données pour archive
php artisan backup:run

# 2. Vider les tables
php artisan db:reset-transactions --backup

# 3. Vérifier
# ...nouvelle année commence !
```

### Scénario 2 : Tests de développement
Vous avez créé beaucoup de données de test et voulez nettoyer :

```bash
# Simplement
php artisan db:reset-transactions --force
```

### Scénario 3 : Migration vers nouveau système
Vous migrez vers un nouveau système de numérotation :

```bash
# 1. Archiver
php artisan backup:run

# 2. Vider
php artisan db:reset-transactions --backup

# 3. Configurer la nouvelle numérotation
# 4. Commencer à saisir
```

---

## 🛠️ Personnalisation

Si vous souhaitez modifier le comportement, éditez le fichier :
```
app/Console/Commands/ResetTransactionalData.php
```

### Exclure certaines tables

Modifiez la propriété `$tablesToEmpty` pour retirer les tables à conserver :

```php
private $tablesToEmpty = [
    // Commentez les lignes que vous voulez garder
    // 'activity_logs',  // ← Cette table sera conservée
    'lignes_ecritures',
    // ...
];
```

### Conserver les soldes

Commentez les mises à jour dans la méthode `resetBalances()` :

```php
private function resetBalances()
{
    // Commentez pour garder les soldes clients
    // DB::table('clients')->update([
    //     'solde' => 0,
    //     'credit' => 0
    // ]);
}
```

---

## ❓ FAQ

### Q : Puis-je récupérer mes données après le vidage ?
**R :** Non, sauf si vous avez créé une sauvegarde avant. L'opération est irréversible.

### Q : Les numéros de factures recommencent-ils à 1 ?
**R :** Oui, les compteurs auto-increment sont réinitialisés.

### Q : Mes clients vont-ils disparaître ?
**R :** Non, les clients sont préservés, seules les transactions sont supprimées.

### Q : Le stock des articles est-il remis à zéro ?
**R :** Oui, tous les stocks sont réinitialisés à 0.

### Q : Combien de temps prend l'opération ?
**R :** Généralement moins de 30 secondes, selon la quantité de données.

### Q : Puis-je l'exécuter en production ?
**R :** Oui, mais TOUJOURS avec une sauvegarde et de préférence hors des heures d'utilisation.

### Q : Y a-t-il un risque pour ma base de données ?
**R :** Non si vous utilisez la commande Artisan qui inclut une transaction avec rollback automatique en cas d'erreur.

---

## 📞 Support

En cas de problème :

1. Vérifiez les logs : `storage/logs/laravel.log`
2. Vérifiez l'intégrité de la DB : `php artisan tinker` puis `DB::select('PRAGMA integrity_check')`
3. Restaurez la sauvegarde si nécessaire
4. Contactez le support technique

---

## 📝 Changelog

### Version 1.0.0 (2024)
- ✨ Création initiale du script
- ✨ Ajout de la commande Artisan
- ✨ Ajout des confirmations de sécurité
- ✨ Ajout de la sauvegarde automatique
- ✨ Ajout de la vérification d'intégrité

---

**Dernière mise à jour :** 2024
**Auteur :** Équipe de développement BOZA

