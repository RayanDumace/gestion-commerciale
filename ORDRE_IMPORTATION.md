# Guide d'importation des données - Ordre et dépendances

## 📋 Vue d'ensemble

Ce guide définit l'ordre d'importation correct pour **toutes les tables** de l'application afin d'éviter les violations de contraintes de clés étrangères lors de l'importation via l'utilitaire d'import.

**⚠️ IMPORTANT** : Respectez strictement cet ordre lors de l'importation des données. Certaines tables dépendent d'autres tables et doivent être importées dans un ordre spécifique.

---

## 🔢 Ordre d'importation complet (par niveaux)

### **Niveau 1 : Tables de base indépendantes**

Ces tables n'ont **aucune dépendance** vers d'autres tables métier et peuvent être importées en premier :

1. **`users`**
   - Table des utilisateurs
   - Aucune dépendance
   - ⚠️ **CRITIQUE** : Doit être importée AVANT toutes les tables qui référencent `users`

2. **`permissions`**
   - Table des permissions
   - Aucune dépendance
   - ⚠️ **CRITIQUE** : Doit être importée AVANT `role_permissions` et `user_permissions`

3. **`villes`**
   - Table des villes
   - Aucune dépendance
   - ⚠️ **IMPORTANT** : Doit être importée AVANT `agences` et `clients`

4. **`banques`**
   - Table des banques
   - Aucune dépendance

5. **`parametre_societes`**
   - Paramètres de la société
   - Aucune dépendance

6. **`mode_paiements`**
   - Modes de paiement
   - Aucune dépendance
   - ⚠️ **IMPORTANT** : Doit être importée AVANT les tables de facturation

7. **`taux_tvas`**
   - Taux de TVA
   - Aucune dépendance
   - ⚠️ **IMPORTANT** : Doit être importée AVANT `clients`

8. **`taux_precomptes`**
   - Taux de précompte
   - Aucune dépendance
   - ⚠️ **IMPORTANT** : Doit être importée AVANT `clients`

9. **`transporteurs`**
   - Transporteurs
   - Aucune dépendance
   - ⚠️ **IMPORTANT** : Doit être importée AVANT `livraisons`

10. **`fournisseurs`**
    - Fournisseurs
    - Aucune dépendance
    - ⚠️ **IMPORTANT** : Doit être importée AVANT `entrees_stock`

---

### **Niveau 2 : Tables avec auto-référence ou dépendances simples**

11. **`roles`**
    - Table des rôles
    - **Dépendance** : `parent_id` → `roles.id` (auto-référence)
    - ⚠️ **IMPORTANT** : 
      - Importer d'abord les rôles parents (ceux avec `parent_id = NULL`)
      - Puis importer les rôles enfants (ceux avec `parent_id` défini)
      - Ou importer tous les rôles en respectant l'ordre hiérarchique (du niveau 0 vers les niveaux supérieurs)

12. **`agences`**
    - Agences/Succursales
    - **Dépendances** :
      - `ville_id` → `villes.id` (nullable)
    - ⚠️ **IMPORTANT** : Doit être importée AVANT `vendeurs`, `caissiers`, `caisses`, `entrees_stock`, et toutes les tables de facturation

13. **`categorie_articles`**
    - Catégories d'articles
    - Aucune dépendance (ou auto-référence si `parent_id` existe)
    - ⚠️ **IMPORTANT** : Doit être importée AVANT `articles`

14. **`categories_mp`** (si applicable)
    - Catégories de matières premières
    - Aucune dépendance
    - ⚠️ **IMPORTANT** : Doit être importée AVANT `matieres_premieres`

---

### **Niveau 3 : Tables de liaison (many-to-many) - Utilisateurs et rôles**

15. **`role_permissions`**
    - Table de liaison entre rôles et permissions
    - **Dépendances** :
      - `role_id` → `roles.id` ✅ (nécessite `roles`)
      - `permission_id` → `permissions.id` ✅ (nécessite `permissions`)
    - ⚠️ **CRITIQUE** : Importer APRÈS `roles` et `permissions`

16. **`user_roles`**
    - Table de liaison entre utilisateurs et rôles
    - **Dépendances** :
      - `user_id` → `users.id` ✅ (nécessite `users`)
      - `role_id` → `roles.id` ✅ (nécessite `roles`)
      - `assigned_by` → `users.id` (nullable) ✅ (nécessite `users`)
    - ⚠️ **CRITIQUE** : Importer APRÈS `users` et `roles`

17. **`user_permissions`**
    - Table de liaison entre utilisateurs et permissions (permissions directes)
    - **Dépendances** :
      - `user_id` → `users.id` ✅ (nécessite `users`)
      - `permission_id` → `permissions.id` ✅ (nécessite `permissions`)
      - `assigned_by` → `users.id` (nullable) ✅ (nécessite `users`)
    - ⚠️ **CRITIQUE** : Importer APRÈS `users` et `permissions`

---

### **Niveau 4 : Tables de référence - Personnes et entités**

18. **`clients`**
    - Clients
    - **Dépendances** :
      - `ville_id` → `villes.id` (nullable)
      - `taux_tva_id` → `taux_tvas.id` (nullable)
      - `taux_precompte_id` → `taux_precomptes.id` (nullable)
    - ⚠️ **IMPORTANT** : Doit être importée AVANT toutes les tables de facturation, commandes et livraisons

19. **`commerciaux`**
    - Commerciaux
    - Aucune dépendance (ou `agence_id` si applicable)
    - ⚠️ **IMPORTANT** : Doit être importée AVANT les tables de facturation

20. **`vendeurs`**
    - Vendeurs
    - **Dépendances** :
      - `agence_id` → `agences.id` (nullable)
    - ⚠️ **IMPORTANT** : Doit être importée AVANT les tables de facturation

21. **`caissiers`**
    - Caissiers
    - **Dépendances** :
      - `agence_id` → `agences.id` (obligatoire)
    - ⚠️ **IMPORTANT** : Doit être importée AVANT `caisses` et `mouvements_caisse`

22. **`magasiniers`** (si applicable)
    - Magasiniers
    - Aucune dépendance (ou `agence_id` si applicable)

---

### **Niveau 5 : Tables de produits et articles**

23. **`articles`**
    - Articles/Produits
    - **Dépendances** :
      - `categorie_id` → `categorie_articles.id` (nullable)
    - ⚠️ **IMPORTANT** : Doit être importée AVANT toutes les tables de lignes (ligne_factures, ligne_proformas, etc.)

24. **`matieres_premieres`** (si applicable)
    - Matières premières
    - **Dépendances** :
      - `categorie_id` → `categories_mp.id` (nullable)
    - ⚠️ **IMPORTANT** : Doit être importée AVANT les tables de production

25. **`marchandises`** (si applicable)
    - Marchandises
    - **Dépendances** :
      - `categorie_id` → `categorie_marchandises.id` (nullable)
    - ⚠️ **IMPORTANT** : Doit être importée AVANT les ordres de production de marchandises

---

### **Niveau 6 : Tables de stock**

26. **`entrees_stock`**
    - Entrées en stock
    - **Dépendances** :
      - `agence_id` → `agences.id` (nullable)
      - `fournisseur_id` → `fournisseurs.id` (nullable)
      - `valide_par` → `users.id` (nullable)
      - `cree_par` → `users.id` (nullable)
      - `entrepot_source` → `agences.id` (nullable)
      - `agence_origine` → `agences.id` (nullable)
    - ⚠️ **IMPORTANT** : Doit être importée AVANT `lignes_entree_stock`

27. **`lignes_entree_stock`**
    - Lignes d'entrée en stock
    - **Dépendances** :
      - `entree_stock_id` → `entrees_stock.id`
      - `article_id` → `articles.id` (nullable)
      - `categorie_id` → `categorie_articles.id` (nullable)
      - `entrepot_id` → `agences.id` (nullable)

28. **`sorties_stock`** (si applicable)
    - Sorties de stock
    - **Dépendances** :
      - `agence_id` → `agences.id` (nullable)
      - `valide_par` → `users.id` (nullable)

29. **`mouvements_stock`** (si applicable)
    - Mouvements de stock
    - **Dépendances** :
      - `article_id` → `articles.id` (nullable)
      - `agence_id` → `agences.id` (nullable)

---

### **Niveau 7 : Tables de facturation et commandes**

30. **`proformas`**
    - Proformas
    - **Dépendances** :
      - `client_id` → `clients.id` (nullable)
      - `agence_id` → `agences.id` (nullable)
      - `commercial_id` → `commerciaux.id` (nullable)
      - `vendeur_id` → `vendeurs.id` (nullable)
      - `mode_paiement_id` → `mode_paiements.id` (nullable)
      - `facture_id` → `factures.id` (nullable, peut être créé après)
      - `bon_commande_id` → `bons_commande.id` (nullable, peut être créé après)
      - `confirme_par` → `users.id` (nullable)
      - `valide_par` → `users.id` (nullable)
      - `annule_par` → `users.id` (nullable)
    - ⚠️ **IMPORTANT** : Doit être importée AVANT `ligne_proformas`
    - ⚠️ **NOTE** : `facture_id` et `bon_commande_id` peuvent être mis à jour après l'import des factures/bons de commande

31. **`ligne_proformas`**
    - Lignes de proforma
    - **Dépendances** :
      - `proforma_id` → `proformas.id`
      - `article_id` → `articles.id` (nullable)

32. **`bons_commande`**
    - Bons de commande
    - **Dépendances** :
      - `client_id` → `clients.id` (nullable)
      - `agence_id` → `agences.id` (nullable)
      - `commercial_id` → `commerciaux.id` (nullable)
      - `vendeur_id` → `vendeurs.id` (nullable)
      - `mode_paiement_id` → `mode_paiements.id` (nullable)
      - `facture_id` → `factures.id` (nullable, peut être créé après)
      - `proforma_id` → `proformas.id` (nullable, peut être créé après)
    - ⚠️ **IMPORTANT** : Doit être importée AVANT `ligne_bons_commande`
    - ⚠️ **NOTE** : `facture_id` et `proforma_id` peuvent être mis à jour après l'import

33. **`ligne_bons_commande`**
    - Lignes de bon de commande
    - **Dépendances** :
      - `bon_commande_id` → `bons_commande.id`
      - `article_id` → `articles.id` (nullable)

34. **`factures`**
    - Factures normales
    - **Dépendances** :
      - `client_id` → `clients.id` (nullable)
      - `agence_id` → `agences.id` (nullable)
      - `commercial_id` → `commerciaux.id` (nullable)
      - `vendeur_id` → `vendeurs.id` (nullable)
      - `mode_paiement_id` → `mode_paiements.id` (nullable)
      - `source_proforma_id` → `proformas.id` (nullable, peut être créé avant)
      - `source_bon_commande_id` → `bons_commande.id` (nullable, peut être créé avant)
      - `source_bordereau_id` → `bordereaux_livraison.id` (nullable, peut être créé après)
    - ⚠️ **IMPORTANT** : Doit être importée AVANT `ligne_factures` et `paiements`
    - ⚠️ **NOTE** : `source_bordereau_id` peut être mis à jour après l'import des bordereaux

35. **`ligne_factures`**
    - Lignes de facture
    - **Dépendances** :
      - `facture_id` → `factures.id`
      - `article_id` → `articles.id` (nullable)

36. **`facture_vente_directs`**
    - Factures de vente directe
    - **Dépendances** :
      - `client_id` → `clients.id` (nullable)
      - `agence_id` → `agences.id` (nullable)
      - `commercial_id` → `commerciaux.id` (nullable)
      - `vendeur_id` → `vendeurs.id` (nullable)
      - `mode_paiement_id` → `mode_paiements.id` (nullable)
      - `source_bordereau_id` → `bordereaux_livraison.id` (nullable, peut être créé après)
      - `confirme_par` → `users.id` (nullable)
      - `valide_par` → `users.id` (nullable)
      - `annule_par` → `users.id` (nullable)
    - ⚠️ **IMPORTANT** : Doit être importée AVANT `ligne_facture_vente_directs` et `paiements`

37. **`ligne_facture_vente_directs`**
    - Lignes de facture de vente directe
    - **Dépendances** :
      - `facture_vente_direct_id` → `facture_vente_directs.id`
      - `article_id` → `articles.id` (nullable)

---

### **Niveau 8 : Tables de livraison**

38. **`bordereaux_livraison`**
    - Bordereaux de livraison
    - **Dépendances** :
      - `facture_id` → `facture_vente_directs.id` (nullable, peut être créé avant)
      - `facture_normale_id` → `factures.id` (nullable, peut être créé avant)
      - `bon_commande_id` → `bons_commande.id` (nullable, peut être créé avant)
      - `agence_id` → `agences.id` (nullable)
    - ⚠️ **IMPORTANT** : Doit être importée AVANT `lignes_bordereau_livraison` et `livraisons`
    - ⚠️ **NOTE** : Les références aux factures peuvent être mises à jour après l'import

39. **`lignes_bordereau_livraison`**
    - Lignes de bordereau de livraison
    - **Dépendances** :
      - `bordereau_id` → `bordereaux_livraison.id`
      - `article_id` → `articles.id` (nullable)

40. **`livraisons`**
    - Livraisons
    - **Dépendances** :
      - `bordereau_id` → `bordereaux_livraison.id` (nullable)
      - `client_id` → `clients.id` (nullable)
      - `transporteur_id` → `transporteurs.id` (nullable)

41. **`lignes_livraison`** (si applicable)
    - Lignes de livraison
    - **Dépendances** :
      - `livraison_id` → `livraisons.id`
      - `article_id` → `articles.id` (nullable)

---

### **Niveau 9 : Tables de paiement et caisse**

42. **`paiements`**
    - Paiements
    - **Dépendances** :
      - `facture_id` → `factures.id` (nullable)
      - `facture_vente_direct_id` → `facture_vente_directs.id` (nullable)
      - `utilisateur_id` → `users.id` (nullable)

43. **`caisses`**
    - Caisses
    - **Dépendances** :
      - `agence_id` → `agences.id` (obligatoire)
      - `caissier_id` → `caissiers.id` (nullable)
    - ⚠️ **IMPORTANT** : Doit être importée AVANT `mouvements_caisse`

44. **`mouvements_caisse`**
    - Mouvements de caisse
    - **Dépendances** :
      - `caisse_id` → `caisses.id` (obligatoire)
      - `caissier_id` → `caissiers.id` (nullable)
      - `caisse_destination_id` → `caisses.id` (nullable)

---

### **Niveau 10 : Tables de production (si applicable)**

45. **`ordres_production`** (ou `ordre_production_m_p_s`)
    - Ordres de production de matières premières
    - **Dépendances** :
      - `matiere_premiere_id` → `matieres_premieres.id` (nullable)
      - `responsable_id` → `users.id` (nullable)
      - `created_by` → `users.id` (nullable)
      - `updated_by` → `users.id` (nullable)

46. **`ligne_ordre_production_m_p_s`**
    - Lignes d'ordre de production MP
    - **Dépendances** :
      - `ordre_production_id` → `ordres_production.id`
      - `article_id` → `articles.id` (nullable)

47. **`ordre_production_marchandises`**
    - Ordres de production de marchandises
    - **Dépendances** :
      - `marchandise_id` → `marchandises.id`
      - `responsable_id` → `users.id` (nullable)
      - `created_by` → `users.id` (nullable)
      - `updated_by` → `users.id` (nullable)

48. **`ligne_ordre_production_marchandises`**
    - Lignes d'ordre de production marchandises
    - **Dépendances** :
      - `ordre_production_marchandise_id` → `ordre_production_marchandises.id`
      - `article_id` → `articles.id` (nullable)

49. **`productions`**
    - Productions
    - **Dépendances** :
      - `ordre_production_id` → `ordres_production.id` (nullable)
      - `article_id` → `articles.id`
      - `entrepot_id` → `agences.id` (nullable)
      - `responsable_id` → `users.id` (nullable)
      - `valide_par` → `users.id` (nullable)

---

### **Niveau 11 : Tables de logs et audit**

50. **`activity_logs`**
    - Logs d'activité
    - **Dépendances** :
      - `user_id` → `users.id` (nullable)
    - ⚠️ **IMPORTANT** : Peut être importée à tout moment après `users`

---

### **Niveau 12 : Tables de conversion et autres**

51. **`conversions_bordereau_factures`**
    - Conversions bordereau → facture
    - **Dépendances** :
      - `bordereau_id` → `bordereaux_livraison.id`
      - `facture_id` → `factures.id`

52. **`avoirs`** (si applicable)
    - Avoirs
    - **Dépendances** :
      - `client_id` → `clients.id` (nullable)
      - `facture_id` → `facture_vente_directs.id` (nullable)

53. **`lignes_avoirs`** (si applicable)
    - Lignes d'avoir
    - **Dépendances** :
      - `avoir_id` → `avoirs.id`
      - `article_id` → `articles.id` (nullable)

---

## ✅ Ordre d'importation final (liste simple)

```
1. users
2. permissions
3. villes
4. banques
5. parametre_societes
6. mode_paiements
7. taux_tvas
8. taux_precomptes
9. transporteurs
10. fournisseurs
11. roles (parents avant enfants)
12. agences
13. categorie_articles
14. categories_mp (si applicable)
15. role_permissions
16. user_roles
17. user_permissions
18. clients
19. commerciaux
20. vendeurs
21. caissiers
22. magasiniers (si applicable)
23. articles
24. matieres_premieres (si applicable)
25. marchandises (si applicable)
26. entrees_stock
27. lignes_entree_stock
28. sorties_stock (si applicable)
29. mouvements_stock (si applicable)
30. proformas
31. ligne_proformas
32. bons_commande
33. ligne_bons_commande
34. factures
35. ligne_factures
36. facture_vente_directs
37. ligne_facture_vente_directs
38. bordereaux_livraison
39. lignes_bordereau_livraison
40. livraisons
41. lignes_livraison (si applicable)
42. paiements
43. caisses
44. mouvements_caisse
45. ordres_production (si applicable)
46. ligne_ordre_production_m_p_s (si applicable)
47. ordre_production_marchandises (si applicable)
48. ligne_ordre_production_marchandises (si applicable)
49. productions (si applicable)
50. activity_logs
51. conversions_bordereau_factures
52. avoirs (si applicable)
53. lignes_avoirs (si applicable)
```

---

## 📊 Résumé visuel des dépendances principales

```
┌─────────────────────────────────────┐
│   Niveau 1 : Tables indépendantes   │
│  users, permissions, villes, etc.   │
└──────────────┬──────────────────────┘
               │
               ▼
┌─────────────────────────────────────┐
│   Niveau 2 : Auto-références        │
│  roles, agences, categorie_articles │
└──────────────┬──────────────────────┘
               │
               ▼
┌─────────────────────────────────────┐
│   Niveau 3 : Tables de liaison      │
│  role_permissions, user_roles, etc. │
└──────────────┬──────────────────────┘
               │
               ▼
┌─────────────────────────────────────┐
│   Niveau 4 : Références              │
│  clients, commerciaux, vendeurs     │
└──────────────┬──────────────────────┘
               │
               ▼
┌─────────────────────────────────────┐
│   Niveau 5 : Produits                │
│  articles, matieres_premieres       │
└──────────────┬──────────────────────┘
               │
               ▼
┌─────────────────────────────────────┐
│   Niveau 6 : Stock                   │
│  entrees_stock, sorties_stock       │
└──────────────┬──────────────────────┘
               │
               ▼
┌─────────────────────────────────────┐
│   Niveau 7 : Facturation              │
│  proformas, factures, bons_commande │
└──────────────┬──────────────────────┘
               │
               ▼
┌─────────────────────────────────────┐
│   Niveau 8 : Livraison               │
│  bordereaux_livraison, livraisons   │
└──────────────┬──────────────────────┘
               │
               ▼
┌─────────────────────────────────────┐
│   Niveau 9 : Paiement                │
│  paiements, caisses, mouvements     │
└─────────────────────────────────────┘
```

---

## 🔍 Notes importantes

### Pour la table `roles` (auto-référence)

La table `roles` a une colonne `parent_id` qui référence `roles.id`. Pour éviter les erreurs :

**Option 1 : Import en deux passes**
- **Passe 1** : Importer tous les rôles avec `parent_id = NULL` (rôles racines)
- **Passe 2** : Importer tous les rôles avec `parent_id` défini (rôles enfants)

**Option 2 : Import par niveau**
- Importer les rôles par ordre de `level` (0, 1, 2, etc.)
- Les rôles de niveau 0 n'ont pas de parent
- Les rôles de niveau 1 dépendent de rôles de niveau 0
- Et ainsi de suite...

**Option 3 : Désactiver temporairement la contrainte**
- Désactiver la contrainte de clé étrangère `parent_id` avant l'import
- Importer tous les rôles
- Réactiver la contrainte

### Tables avec références circulaires ou optionnelles

Certaines tables ont des références qui peuvent être créées dans les deux sens :

- **`proformas` ↔ `factures`** : `proformas.facture_id` peut être NULL lors de l'import, puis mis à jour après
- **`proformas` ↔ `bons_commande`** : `proformas.bon_commande_id` peut être NULL lors de l'import
- **`factures` ↔ `bordereaux_livraison`** : Les références peuvent être mises à jour après l'import

**Solution** : Importer d'abord les tables sans remplir ces champs, puis faire une mise à jour en deuxième passe si nécessaire.

### Vérification avant import

Avant d'importer chaque table, vérifier que :
- ✅ Tous les `user_id` référencés existent dans `users`
- ✅ Tous les `role_id` référencés existent dans `roles`
- ✅ Tous les `permission_id` référencés existent dans `permissions`
- ✅ Tous les `client_id` référencés existent dans `clients`
- ✅ Tous les `agence_id` référencés existent dans `agences`
- ✅ Tous les `article_id` référencés existent dans `articles`
- ✅ Tous les `ville_id` référencés existent dans `villes`
- ✅ Pour `roles`, tous les `parent_id` référencés existent déjà dans `roles`

---

## 🚨 Erreurs courantes et solutions

### Erreur : `FOREIGN KEY constraint failed` sur une table de liaison

**Cause** : Tentative d'insérer une relation avec un ID qui n'existe pas dans la table référencée.

**Solution** : 
- Vérifier que toutes les tables référencées ont été importées AVANT
- Vérifier que tous les IDs dans votre fichier d'import existent dans les tables référencées
- Respecter l'ordre d'importation défini dans ce guide

### Erreur : `FOREIGN KEY constraint failed` sur `clients`

**Cause** : Tentative d'insérer un client avec un `ville_id`, `taux_tva_id` ou `taux_precompte_id` qui n'existe pas.

**Solution** :
- Vérifier que `villes`, `taux_tvas` et `taux_precomptes` ont été importées AVANT `clients`
- Vérifier que tous les IDs référencés existent dans ces tables

### Erreur : `FOREIGN KEY constraint failed` sur `factures` ou `proformas`

**Cause** : Tentative d'insérer une facture/proforma avec un `client_id`, `agence_id`, `commercial_id`, etc. qui n'existe pas.

**Solution** :
- Vérifier que `clients`, `agences`, `commerciaux`, `vendeurs`, `mode_paiements` ont été importées AVANT
- Vérifier que tous les IDs référencés existent dans ces tables

### Erreur : `FOREIGN KEY constraint failed` sur `ligne_factures` ou `ligne_proformas`

**Cause** : Tentative d'insérer une ligne avec un `facture_id`/`proforma_id` ou `article_id` qui n'existe pas.

**Solution** :
- Vérifier que `factures`/`proformas` et `articles` ont été importées AVANT les lignes
- Vérifier que tous les IDs référencés existent dans ces tables

---

## 📝 Exemple d'utilisation dans l'utilitaire d'import

Lors de l'importation via l'interface web :

1. **Connectez-vous** à l'application
2. **Allez dans** "Utilitaire" → "Import"
3. **Sélectionnez** le type de table à importer (dans l'ordre défini ci-dessus)
4. **Uploadez** votre fichier (CSV, Excel, etc.)
5. **Configurez** le mapping des colonnes
6. **Choisissez** le mode : "Ajouter" ou "Remplacer"
7. **Validez** l'import

**⚠️ IMPORTANT** : Importez les tables dans l'ordre défini dans ce guide. Si vous importez une table qui dépend d'une autre table non encore importée, l'import échouera avec une erreur de clé étrangère.

---

## 🔄 Ordre de suppression (pour référence)

Si vous devez supprimer les données, faites-le dans l'ordre **inverse** :

```
1. lignes_avoirs (si applicable)
2. avoirs (si applicable)
3. conversions_bordereau_factures
4. activity_logs
5. productions (si applicable)
6. ligne_ordre_production_marchandises (si applicable)
7. ordre_production_marchandises (si applicable)
8. ligne_ordre_production_m_p_s (si applicable)
9. ordres_production (si applicable)
10. mouvements_caisse
11. caisses
12. paiements
13. lignes_livraison (si applicable)
14. livraisons
15. lignes_bordereau_livraison
16. bordereaux_livraison
17. ligne_facture_vente_directs
18. facture_vente_directs
19. ligne_factures
20. factures
21. ligne_bons_commande
22. bons_commande
23. ligne_proformas
24. proformas
25. mouvements_stock (si applicable)
26. sorties_stock (si applicable)
27. lignes_entree_stock
28. entrees_stock
29. marchandises (si applicable)
30. matieres_premieres (si applicable)
31. articles
32. magasiniers (si applicable)
33. caissiers
34. vendeurs
35. commerciaux
36. clients
37. user_permissions
38. user_roles
39. role_permissions
40. categories_mp (si applicable)
41. categorie_articles
42. agences
43. roles (enfants avant parents, ou désactiver contrainte)
44. fournisseurs
45. transporteurs
46. taux_precomptes
47. taux_tvas
48. mode_paiements
49. parametre_societes
50. banques
51. villes
52. permissions
53. users
```

---

## 📌 Conseils pratiques

1. **Testez d'abord sur un environnement de développement** avant d'importer en production
2. **Faites une sauvegarde** de votre base de données avant tout import massif
3. **Importez par petits lots** si vous avez beaucoup de données (évite les timeouts)
4. **Vérifiez les logs** après chaque import pour détecter les erreurs
5. **Utilisez le mode "Ajouter"** pour les premières importations, puis "Remplacer" si nécessaire
6. **Vérifiez l'intégrité** des données après l'import (comptez les enregistrements, vérifiez les relations)

---

## 🔗 Ressources supplémentaires

- Documentation de l'utilitaire d'import dans l'application
- Logs d'import : `storage/logs/laravel.log`
- Commandes artisan disponibles :
  - `php artisan db:export-all-data` : Exporter toutes les données
  - `php artisan db:import-all-data` : Importer toutes les données depuis un JSON

---

**Dernière mise à jour** : 2025-01-XX
