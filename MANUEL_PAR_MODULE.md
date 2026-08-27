# Guide par module — ExSafe Manager 360

> **Comment lire ce guide**  
> - **Où** = chemin exact dans le menu latéral gauche (après connexion)  
> - **Comment** = étapes à suivre dans la fenêtre qui s’ouvre  
> - **Avant** = ce qui doit déjà exister dans le système  

**Navigation générale** : se connecter → page **Accueil** → cliquer sur un module dans la barre latérale → déplier les sous-menus → cliquer sur l’action → une **fenêtre flottante** s’ouvre.

---

## 1. Paramétrage

Configuration initiale de l’entreprise, des utilisateurs, des droits et des règles commerciales/stock. **À faire en premier** avant les ventes et la caisse.

| Action | Où (menu) | Avant | Comment |
| --- | --- | --- | --- |
| **Paramétrer la société** (logo, RCCM, adresse…) | Paramétrage → **Paramètre société** | Rien | Remplir les onglets Identité / Légal / Contact → **Enregistrer** |
| **Créer une ville** | Paramétrage → **Villes** | Rien | **+ Nouvelle ville** → nom, région → **Enregistrer** |
| **Créer une agence / succursale** | Paramétrage → **Agence** | Villes (recommandé) | **+ Nouvelle agence** → nom, type, ville, contacts, banque → **Enregistrer** |
| **Paramétrer le réseau** (multi-postes) | Paramétrage → **Paramètre réseau** | Rien | Configurer URL serveur, synchronisation → **Enregistrer** |
| **Créer un super-utilisateur (ROOT)** | Paramétrage → Paramètres utilisateurs → **Paramètre ROOT** | Rôles (recommandé) | **+ Nouvel utilisateur** → e-mail, mot de passe, rôles → **Enregistrer** |
| **Créer d’autres utilisateurs** | Paramétrage → Paramètres utilisateurs → **Autres utilisateurs** | Rôles | Même procédure que ROOT |
| **Gérer les accès** (rôles, permissions, agences) | Paramétrage → Paramètres utilisateurs → **Gestion des accès** | Utilisateurs, rôles | Sélectionner l’utilisateur → onglets Rôles / Permissions / Agences → **Enregistrer** |
| **Créer / modifier les rôles** | Paramétrage → Paramètres utilisateurs → **Gestion des rôles et permissions** | Rien | **+ Nouveau rôle** → nom, parent (si enfant), cocher les permissions → **Enregistrer** |
| **Créer un commercial** | Paramétrage → Paramètres utilisateurs → **Commerciaux** | Rien | **+ Nouveau** → identité, commission, objectif → **Enregistrer** |
| **Créer un vendeur** | Paramétrage → Paramètres utilisateurs → **Vendeur** | Agence | **+ Nouveau** → identité, agence, zone, commissions → **Enregistrer** |
| **Créer un caissier** | Paramétrage → Paramètres utilisateurs → **Gestion caissiers** | Agence | **+ Nouveau** → identité, agence → **Enregistrer** |
| **Créer un magasinier** | Paramétrage → Paramètres utilisateurs → **Magasiniers** | Rien | **+ Nouveau** → identité, agence → **Enregistrer** |
| **Personnaliser l’interface** | Paramétrage → Configuration système → **Personnaliser interface** | Rien | Choisir thème, couleurs, options d’affichage → **Enregistrer** |
| **Exporter vers la compta (pont)** | Paramétrage → Configuration système → **Pont comptable** | Écritures générées | Choisir période et format → **Générer** → télécharger le fichier |
| **Annuler un pont comptable** | Paramétrage → Configuration système → **Annuler pont** | Pont déjà généré | Sélectionner le pont → **Annuler** |
| **Mapper les champs d’import** | Paramétrage → Configuration système → **Mapping champs** | Rien | Associer colonnes fichier ↔ champs base → **Enregistrer** |
| **Créer un taux de TVA** | Paramétrage → Configurations commerciales → **Taux TVA** | Rien | **+ Nouveau** → libellé, taux %, compte comptable → activer → **Enregistrer** |
| **Créer un taux de remise** | Paramétrage → Configurations commerciales → **Taux remise** | Rien | **+ Nouveau** → libellé, taux %, type → **Enregistrer** |
| **Créer un mode de règlement** | Paramétrage → Configurations commerciales → **Types règlement** | Rien | **+ Nouveau** → Espèces, Chèque, Virement… → **Enregistrer** |
| **Créer un type d’avoir** | Paramétrage → Configurations commerciales → **Type avoir** | Rien | **+ Nouveau** → libellé, validation requise → **Enregistrer** |
| **Créer un taux de précompte** | Paramétrage → Configurations commerciales → **Taux precompte** | Rien | **+ Nouveau** → libellé, taux %, catégorie → **Enregistrer** |
| **Créer un conditionnement** | Paramétrage → Configurations de stocks → **Conditionnement** | Rien | **+ Nouveau** → libellé, unité, facteur → **Enregistrer** |

**Ordre conseillé dans ce module** : Société → Villes → Agences → Rôles → Utilisateurs → Accès → Commerciaux / Vendeurs / Caissiers → Taux TVA, précompte, remise → Modes de règlement → Types d’avoir → Conditionnements.

---

## 2. Gestion de Stock

Gestion des articles, des mouvements (entrées/sorties), des inventaires et des niveaux de stock par entrepôt.

| Action | Où (menu) | Avant | Comment |
| --- | --- | --- | --- |
| **Créer une famille d’articles** | Gestion de Stock → Articles → Créer → **Créer Familles articles** | Rien (plan comptable si compte lié) | **+ Nouvelle famille** → libellé, famille parente, TVA, compte → **Enregistrer** |
| **Modifier une famille** | Gestion de Stock → Articles → Action → **Action Familles articles** | Famille existante | Cliquer sur la ligne → modifier → **Enregistrer** |
| **Consulter les familles** | Gestion de Stock → Articles → Afficher → **Afficher Familles articles** | — | Liste en lecture seule, filtres, export |
| **Créer un article** | Gestion de Stock → Articles → Créer → **Créer Articles** | Famille d’articles | **+ Nouvel article** → désignation, famille, prix HT/TTC, stock initial, seuil → **Enregistrer** |
| **Modifier un article** | Gestion de Stock → Articles → Action → **Action Articles** | Article existant | Ouvrir l’article → modifier → **Enregistrer** |
| **Consulter les articles** | Gestion de Stock → Articles → Afficher → **Afficher Articles** | — | Recherche, filtres, export PDF/CSV |
| **Saisir une entrée de stock** | Gestion de Stock → Mouvements → Créer → **Créer Entrée stock** | Articles, agence | **+ Nouvelle entrée** → date, agence, motif, lignes (article, qté, prix) → **Enregistrer** → **Valider** |
| **Valider / rejeter une entrée** | Gestion de Stock → Mouvements → Action → **Action Entrée stock** | Entrée en attente | Ouvrir → **Valider** ou **Rejeter** |
| **Consulter les entrées** | Gestion de Stock → Mouvements → Afficher → **Afficher Entrée stock** | — | Filtres par date, agence, statut |
| **Saisir une sortie de stock** | Gestion de Stock → Mouvements → Créer → **Créer Sortie stock** | Stock disponible | **+ Nouvelle sortie** → agence, motif, lignes → **Enregistrer** → **Valider** |
| **Valider / rejeter une sortie** | Gestion de Stock → Mouvements → Action → **Action Sortie stock** | Sortie en attente | Ouvrir → **Valider** ou **Rejeter** |
| **Consulter les sorties** | Gestion de Stock → Mouvements → Afficher → **Afficher Sortie stock** | — | Liste + export |
| **Voir tous les mouvements** | Gestion de Stock → Mouvements → Afficher → **Afficher Liste mouvements** | Mouvements validés | Filtrer par date, article, type → export PDF |
| **Lancer un inventaire** | Gestion de Stock → Inventaire → **Saisie inventaire** | Articles avec stock | **+ Nouvel inventaire** → agence, date → saisir quantités comptées → **Valider** |
| **Consulter les inventaires passés** | Gestion de Stock → Inventaire → **Liste inventaires** | — | Ouvrir un inventaire pour voir les écarts |
| **Voir le stock par entrepôt** | Gestion de Stock → Stocks par Entrepôt → **Stocks par entrepôt** | Mouvements validés | Choisir l’agence → consulter qtés, seuils, valeur |
| **Suivre un article** (historique) | Gestion de Stock → Stocks par Entrepôt → **Suivi des articles** | Articles | Rechercher l’article → voir entrées/sorties par agence |

**Ordre conseillé** : Familles → Articles → Entrées de stock (pour alimenter) → Sorties (ventes, casse…) → Inventaire (contrôle) → Consultation stocks.

---

## 3. Gestion Commerciale

Clients, documents de vente (proforma, BC, facture, avoir), livraisons et paramètres de facturation/comptabilité commerciale.

| Action | Où (menu) | Avant | Comment |
| --- | --- | --- | --- |
| **Créer un client** | Gestion Commerciale → Clients → **Créer Clients** | Villes, taux TVA, précompte | **+ Nouveau** → nom, catégorie, contact, comptabilité → **Enregistrer** |
| **Modifier / désactiver un client** | Gestion Commerciale → Clients → **Action Clients** | Client existant | Ouvrir → modifier → **Enregistrer** |
| **Consulter les clients** | Gestion Commerciale → Clients → **Afficher Clients** | — | Liste, recherche, export |
| **Paramétrer la facturation** | Gestion Commerciale → Paramètres facturation → **Paramètres facturation** | Société, agences | Numérotation, délais, validation → **Enregistrer** |
| **Personnaliser les PDF** | Gestion Commerciale → Paramètres facturation → **Format de facturation** | Paramètres facturation | En-tête, pied de page, logo → **Enregistrer** |
| **Créer un proforma** | Gestion Commerciale → Ventes → Créer → **Créer Proforma** | Client, articles | **+ Nouveau** → client, agence, lignes → **Enregistrer** / **Valider** / **Imprimer PDF** |
| **Créer un bon de commande** | Gestion Commerciale → Ventes → Créer → **B. commande** | Client, articles | Même logique que proforma |
| **Créer une facture (vente directe)** | Gestion Commerciale → Ventes → Créer → **Facture vente direct** | Client, articles, stock | **+ Nouvelle** → client, lignes → **Valider** (déstocke + créance si crédit) |
| **Créer un avoir** | Gestion Commerciale → Ventes → Créer → **Facture avoir** | Facture client | Choisir facture → type d’avoir → lignes → **Valider** |
| **Valider / annuler une facture** | Gestion Commerciale → Ventes → Action → **Action Facture** | Facture en brouillon | Ouvrir → **Valider**, **Annuler** ou **Imprimer PDF** |
| **Valider / confirmer un proforma** | Gestion Commerciale → Ventes → Action → **Action Proforma** | Proforma | **Valider**, **Confirmer** (→ facture), **Annuler** |
| **Gérer les avoirs** | Gestion Commerciale → Ventes → Action → **Action Avoir** | Avoir | Valider, annuler, imprimer |
| **Gérer les bons de commande** | Gestion Commerciale → Ventes → Action → **Action Bon de commande** | BC | Confirmer, annuler, convertir |
| **Consulter factures / proformas / avoirs / BC** | Gestion Commerciale → Ventes → Afficher → **Afficher Facture** (etc.) | — | Lecture seule, filtres, export |
| **Gérer les livraisons et bordereaux** | Gestion Commerciale → Livraisons → **Gestion des Livraisons** | Facture ou BC, transporteur | Onglet Bordereaux → **+ Nouveau** → source, lignes → **Valider** ; onglet Livraisons → **Commencer** / **Terminer** |
| **Convertir BL en facture** | Gestion Commerciale → Livraisons → **Conversion bordereau → facture** | BL livré | Cocher les bordereaux → **Convertir** → valider la facture |
| **Gérer les transporteurs** | Gestion Commerciale → Livraisons → **Transporteurs** | Rien | **+ Nouveau** → société, contact, véhicule → **Enregistrer** |
| **Voir les écritures comptables ventes** | Gestion Commerciale → Comptabilité GesCom → **Écritures comptables GesCom** | Factures validées, paramètres compta | Filtrer période → consulter / **Régénérer** |
| **Paramétrer la compta commerciale** | Gestion Commerciale → Comptabilité GesCom → **Paramètres comptables GesCom** | Plan comptable | Comptes par défaut → **Enregistrer** |
| **Paramètres comptables généraux** | Gestion Commerciale → Comptabilité GesCom → **Paramètres comptables** | Plan comptable | Idem |
| **Gérer le plan comptable** | Gestion Commerciale → Comptabilité GesCom → **Gestion Comptes Standards** | Rien | **Importer** SYSCOHADA ou **+ Nouveau compte** |

**Parcours vente typique** : Client → Proforma (devis) → Bon de commande → Facture → Bordereau de livraison → Livraison → Encaissement (module Financier).

---

## 4. Gestion Financière

Banques, caisses, encaissements, décaissements, créances et écritures comptables globales.

| Action | Où (menu) | Avant | Comment |
| --- | --- | --- | --- |
| **Créer une banque** | Gestion Financière → Trésorerie → **Banque** | Rien | **+ Nouvelle banque** → nom, sigle → **Enregistrer** |
| **Configurer une caisse** | Gestion Financière → Paramètres trésorerie → **Configuration caisses** | Agence, caissier | **+ Nouvelle caisse** → libellé, agence, caissier, solde ouverture → **Enregistrer** |
| **Enregistrer un encaissement** | Gestion Financière → Trésorerie → **Saisie encaissement** | Caisse, facture/créance | **+ Nouveau** → caisse, client, cocher factures, montant, mode → **Enregistrer** |
| **Enregistrer un décaissement** | Gestion Financière → Trésorerie → **Saisie décaissement** | Caisse | **+ Nouveau** → bénéficiaire, motif, montant → **Enregistrer** |
| **Voir / annuler les mouvements de caisse** | Gestion Financière → Trésorerie → **Gestion mouvements caisse** | Mouvements saisis | Filtrer → transfert entre caisses ou **Annuler** (motif) |
| **Clôturer la journée de caisse** | Gestion Financière → Trésorerie → **Clôture journalière** | Mouvements du jour saisis | Choisir caisse + date → saisir solde physique → **Clôturer** |
| **Suivre les créances clients** | Gestion Financière → Créances → **Gestion des Créances** | Factures impayées | Filtrer → rappel, modifier échéance, recouvrement |
| **Saisir une créance manuelle** | Gestion Financière → Créances → **Saisie créance manuelle** | Client | **+ Nouvelle** → client, montant, échéance → **Enregistrer** |
| **Consulter les écritures comptables** | Gestion Financière → **Écritures Comptables** | Documents validés | Période → grand livre, balance, solde compte |

**Parcours caisse typique** : Configuration caisses → Encaissements / décaissements dans la journée → Clôture journalière.

---

## 5. Gestion Production

Ordres de production, enregistrement des productions et comptabilité production (si le module est activé).

| Action | Où (menu) | Avant | Comment |
| --- | --- | --- | --- |
| **Créer un ordre de production** | Gestion Production → Production → **Ordre de production** | Articles, matières premières | **+ Nouvel ordre** → article à produire, qté, composants → **Enregistrer** → **Démarrer** |
| **Enregistrer une production terminée** | Gestion Production → Production → **Production** | Ordre démarré | Sélectionner l’ordre → qté produite, entrepôt → **Terminer** |
| **Voir les écritures compta production** | Gestion Production → Production → **Écritures comptables de production** | Production validée | Filtrer période → consulter / régénérer |
| **Paramétrer la compta production** | Gestion Production → Paramètres → **Paramètres comptables GesPro** | Plan comptable | Comptes production, consommation → **Enregistrer** |

**Ordre** : Paramètres GesPro → Ordre de production → Démarrer → Terminer la production → Vérifier les écritures.

---

## 6. Rapports & Analyses

Consultation et export des indicateurs (aucune saisie métier ici, uniquement lecture).

| Rapport | Où (menu) | Données nécessaires | Comment |
| --- | --- | --- | --- |
| **Chiffre d’affaires** | Rapports & Analyses → Commercial → **Chiffre d'affaire** | Factures validées | Période + filtres (agence, vendeur…) → **Générer** → export PDF/CSV |
| **Chiffre mensuel comptable** | Rapports & Analyses → Commercial → **Chiffre mensuel comptable** | Écritures compta | Choisir le mois → tableaux et graphiques |
| **Rapport de trésorerie** | Rapports & Analyses → Financier → **Rapport de trésorerie** | Mouvements caisse/banque | Période → **Générer** |
| **Analyse des créances** | Rapports & Analyses → Financier → **Analyse des créances** | Créances | Filtres client, échéance → export |
| **Rapport de caisse** | Rapports & Analyses → Financier → **Rapport de caisse** | Clôtures | Caisse + période → **Imprimer** |
| **État des stocks** | Rapports & Analyses → Stock → **État des stocks** | Stock à jour | Agence, date → export |
| **Mouvements de stock** | Rapports & Analyses → Stock → **Mouvements de stock** | Entrées/sorties | Période, article → export |
| **Valeur du stock** | Rapports & Analyses → Stock → **Valeur du stock** | Articles + prix | Agence → valorisation |
| **Rapport de production** | Rapports & Analyses → Production → **Rapport de production** | Productions | Période → synthèse |
| **Analyse des coûts** | Rapports & Analyses → Production → **Analyse des coûts** | Ordres/productions | Filtres → rapport |
| **Rendement production** | Rapports & Analyses → Production → **Rendement production** | Productions terminées | Comparer prévu / réalisé |

---

## 7. Utilitaires

Import/export de données, sauvegarde, restauration et traçabilité.

| Action | Où (menu) | Avant | Comment |
| --- | --- | --- | --- |
| **Importer des données** | Utilitaires → **Import** | Fichier CSV/Excel, **ordre des tables** respecté | Choisir la table → uploader → mapper colonnes → **Aperçu** → **Valider** |
| **Exporter des données** | Utilitaires → **Export** | Données en base | Choisir table/module → filtres → format PDF/CSV/TXT → **Exporter** |
| **Corriger un mapping d’import** | Utilitaires → **Correction mappings** | Import en échec | Recharger le fichier → ajuster le mapping → relancer |
| **Sauvegarder la base** | Utilitaires → **Sauvegarde** | Droits admin | **Générer une sauvegarde** → télécharger le fichier |
| **Restaurer la base** | Utilitaires → **Restauration** | Fichier de sauvegarde | Uploader → confirmer (⚠️ écrase les données) → **Restaurer** |
| **Consulter les logs** | Utilitaires → **Logs système** | — | Filtrer utilisateur, action, date → audit des opérations |

**Ordre d’import recommandé** : villes → agences → clients → articles → entrées stock → factures → paiements → caisses (détail complet dans `ORDRE_IMPORTATION.md`).

---

## 8. Tableau de Bord

Vue synthétique et alertes (lecture seule).

| Action | Où (menu) | Comment |
| --- | --- | --- |
| **Vue d’ensemble** | Tableau de Bord → **Vue d'ensemble** | KPIs globaux : CA, créances, stock critique |
| **Indicateurs détaillés** | Tableau de Bord → **Indicateurs détaillés** | Graphiques par module (commercial, financier, stock) |
| **Alertes critiques** | Tableau de Bord → **Alertes critiques** | Liste : stock bas, échéances dépassées, anomalies |

> Les **commerciaux** et **vendeurs** voient aussi un tableau de bord dédié directement sur la page d’accueil (sans passer par ce menu).

---

## Schéma : quel module pour quelle tâche ?

```
Configurer l'entreprise          → Paramétrage
Créer utilisateurs / droits      → Paramétrage
Définir TVA, remises, paiements  → Paramétrage

Référencer produits              → Gestion de Stock (Articles)
Entrer / sortir du stock         → Gestion de Stock (Mouvements)
Compter le stock                 → Gestion de Stock (Inventaire)

Gérer les clients                → Gestion Commerciale (Clients)
Devis / commande / facture       → Gestion Commerciale (Ventes)
Livrer la marchandise            → Gestion Commerciale (Livraisons)

Encaisser un client              → Gestion Financière (Encaissement)
Gérer la caisse                  → Gestion Financière (Trésorerie)
Suivre les impayés               → Gestion Financière (Créances)

Fabriquer en interne             → Gestion Production

Voir les chiffres / rapports     → Rapports & Analyses
Importer / sauvegarder           → Utilitaires
Vue globale                      → Tableau de Bord
```

---

## Rappel navigation

1. **Connexion** → page Accueil  
2. **Menu latéral gauche** → cliquer sur le module (ex. *Gestion Commerciale*)  
3. **Sous-menus** → *Créer* = nouvelle saisie | *Action* = modifier/valider/annuler | *Afficher* = consultation seule  
4. **Fenêtre flottante** → formulaire ou liste ; déplacer/redimensionner/fermer avec les icônes de la barre de titre  

Pour le détail pas à pas de chaque opération et l’ordre de mise en service, voir aussi **`MANUEL_UTILISATEUR.md`**.
