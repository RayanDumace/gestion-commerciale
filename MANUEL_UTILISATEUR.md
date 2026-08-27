# 📖 MANUEL D'UTILISATION — ExSafe Manager 360 (EM360-EXCELTAX)

> **Public visé** : Utilisateurs finaux (gérant, comptable, commercial, vendeur, caissier, magasinier).
> **Objectif** : Décrire **pas à pas** chaque opération réalisable dans l'application.
> **Logique de classement** : les opérations sont rangées des **plus indépendantes** (rien n'est requis avant) vers les **plus dépendantes** (nécessitent que d'autres données aient été créées). Suivre cet ordre garantit qu'aucune saisie ne sera bloquée par un champ manquant.

---

## 📑 Table des matières

- [Conventions du manuel](#conventions-du-manuel)
- [PHASE 0 — Premiers pas](#phase-0--premiers-pas)
  - [0.1. Se connecter à l'application](#01-se-connecter-à-lapplication)
  - [0.2. Comprendre l'écran d'accueil](#02-comprendre-lécran-daccueil)
  - [0.3. Naviguer dans les menus](#03-naviguer-dans-les-menus)
  - [0.4. Gérer les fenêtres flottantes](#04-gérer-les-fenêtres-flottantes)
  - [0.5. Se déconnecter](#05-se-déconnecter)
- [PHASE 1 — Opérations 100 % INDÉPENDANTES (à faire en premier)](#phase-1--opérations-100--indépendantes-à-faire-en-premier)
  - [1.1. Paramétrer la société](#11-paramétrer-la-société)
  - [1.2. Créer les villes](#12-créer-les-villes)
  - [1.3. Créer les banques](#13-créer-les-banques)
  - [1.4. Créer les modes / types de règlement](#14-créer-les-modes--types-de-règlement)
  - [1.5. Créer les taux de TVA](#15-créer-les-taux-de-tva)
  - [1.6. Créer les taux de précompte](#16-créer-les-taux-de-précompte)
  - [1.7. Créer les taux de remise](#17-créer-les-taux-de-remise)
  - [1.8. Créer les types d'avoir](#18-créer-les-types-davoir)
  - [1.9. Créer les transporteurs](#19-créer-les-transporteurs)
  - [1.10. Créer les conditionnements](#110-créer-les-conditionnements)
  - [1.11. Importer / vérifier le plan comptable](#111-importer--vérifier-le-plan-comptable)
- [PHASE 2 — Structure de l'organisation](#phase-2--structure-de-lorganisation)
  - [2.1. Créer les agences / succursales](#21-créer-les-agences--succursales)
  - [2.2. Créer les rôles et permissions](#22-créer-les-rôles-et-permissions)
- [PHASE 3 — Utilisateurs et acteurs](#phase-3--utilisateurs-et-acteurs)
  - [3.1. Créer les utilisateurs (ROOT et autres)](#31-créer-les-utilisateurs-root-et-autres)
  - [3.2. Gérer les accès](#32-gérer-les-accès)
  - [3.3. Créer les commerciaux](#33-créer-les-commerciaux)
  - [3.4. Créer les vendeurs](#34-créer-les-vendeurs)
  - [3.5. Créer les caissiers](#35-créer-les-caissiers)
  - [3.6. Créer les magasiniers](#36-créer-les-magasiniers)
  - [3.7. Créer les clients](#37-créer-les-clients)
- [PHASE 4 — Articles et stocks](#phase-4--articles-et-stocks)
  - [4.1. Créer les familles d'articles](#41-créer-les-familles-darticles)
  - [4.2. Créer les articles](#42-créer-les-articles)
  - [4.3. Saisir une entrée de stock](#43-saisir-une-entrée-de-stock)
  - [4.4. Saisir une sortie de stock](#44-saisir-une-sortie-de-stock)
  - [4.5. Réaliser un inventaire](#45-réaliser-un-inventaire)
  - [4.6. Consulter les stocks par entrepôt](#46-consulter-les-stocks-par-entrepôt)
- [PHASE 5 — Ventes (Gestion Commerciale)](#phase-5--ventes-gestion-commerciale)
  - [5.1. Paramétrer la facturation](#51-paramétrer-la-facturation)
  - [5.2. Créer un proforma](#52-créer-un-proforma)
  - [5.3. Créer un bon de commande](#53-créer-un-bon-de-commande)
  - [5.4. Créer une facture (vente directe)](#54-créer-une-facture-vente-directe)
  - [5.5. Créer un avoir](#55-créer-un-avoir)
  - [5.6. Valider / annuler / réimprimer un document de vente](#56-valider--annuler--réimprimer-un-document-de-vente)
- [PHASE 6 — Livraisons](#phase-6--livraisons)
  - [6.1. Créer un bordereau de livraison](#61-créer-un-bordereau-de-livraison)
  - [6.2. Suivre et clôturer une livraison](#62-suivre-et-clôturer-une-livraison)
  - [6.3. Convertir un bordereau en facture](#63-convertir-un-bordereau-en-facture)
- [PHASE 7 — Trésorerie et caisse](#phase-7--trésorerie-et-caisse)
  - [7.1. Configurer les caisses](#71-configurer-les-caisses)
  - [7.2. Saisir un encaissement](#72-saisir-un-encaissement)
  - [7.3. Saisir un décaissement](#73-saisir-un-décaissement)
  - [7.4. Gérer les mouvements de caisse](#74-gérer-les-mouvements-de-caisse)
  - [7.5. Clôture journalière](#75-clôture-journalière)
- [PHASE 8 — Créances et recouvrement](#phase-8--créances-et-recouvrement)
  - [8.1. Saisir une créance manuelle](#81-saisir-une-créance-manuelle)
  - [8.2. Suivre les échéances et faire un rappel](#82-suivre-les-échéances-et-faire-un-rappel)
- [PHASE 9 — Production (optionnel)](#phase-9--production-optionnel)
  - [9.1. Créer un ordre de production](#91-créer-un-ordre-de-production)
  - [9.2. Enregistrer une production](#92-enregistrer-une-production)
- [PHASE 10 — Comptabilité](#phase-10--comptabilité)
  - [10.1. Paramètres comptables](#101-paramètres-comptables)
  - [10.2. Générer / régénérer les écritures comptables](#102-générer--régénérer-les-écritures-comptables)
  - [10.3. Réaliser le pont comptable](#103-réaliser-le-pont-comptable)
- [PHASE 11 — Rapports et analyses](#phase-11--rapports-et-analyses)
- [PHASE 12 — Utilitaires](#phase-12--utilitaires)
  - [12.1. Importer des données](#121-importer-des-données)
  - [12.2. Exporter des données](#122-exporter-des-données)
  - [12.3. Sauvegarder / restaurer la base](#123-sauvegarder--restaurer-la-base)
  - [12.4. Consulter les logs d'activité](#124-consulter-les-logs-dactivité)
- [Annexe A — Carte des dépendances](#annexe-a--carte-des-dépendances)
- [Annexe B — Erreurs fréquentes et solutions](#annexe-b--erreurs-fréquentes-et-solutions)

---

## Conventions du manuel

| Symbole | Signification |
| --- | --- |
| **Menu →** | Chemin à suivre dans la barre latérale gauche, du menu principal jusqu'au sous-menu cliquable |
| **Pré-requis** | Ce qui doit déjà exister dans la base AVANT de pouvoir réaliser l'opération |
| **Résultat** | Ce que vous obtenez en fin d'opération |
| ⚠️ | Point d'attention / piège à éviter |
| 💡 | Astuce |
| 🔒 | Action soumise à permission (vérifiez votre rôle) |

> **Règle d'or** : si vous trouvez un champ marqué d'une `*` rouge dans un formulaire et que la liste déroulante est vide → c'est qu'une **donnée parente n'a pas encore été créée**. Reportez-vous à la carte des dépendances en annexe.

---

## PHASE 0 — Premiers pas

### 0.1. Se connecter à l'application

**Pré-requis** : disposer d'un compte utilisateur valide (créé par un administrateur) ou s'inscrire si l'option est activée.

1. Ouvrir le navigateur et saisir l'URL fournie par votre administrateur (ex. `http://exsafe.local` ou l'URL en ligne).
2. Sur l'écran de connexion, saisir :
   - **Adresse e-mail**
   - **Mot de passe**
3. Cocher **"Se souvenir de moi"** si vous êtes sur un poste personnel.
4. Cliquer sur **Se connecter**.

**Résultat** : vous arrivez sur la page **Accueil** (ExSafe Manager 360).

> 💡 Si vous avez oublié votre mot de passe, cliquer sur **"Mot de passe oublié ?"** et suivre le lien reçu par e-mail.

### 0.2. Comprendre l'écran d'accueil

L'écran est divisé en 3 zones :

- **Barre latérale gauche (sidebar)** : tous les menus de l'application, regroupés par domaine (Paramétrage, Gestion de Stock, Gestion Commerciale, Gestion Financière, Production, Rapports, Utilitaires, Tableau de Bord).
- **Bandeau supérieur** : fil d'Ariane (chemin courant), voyant de connexion à la base (vert = MySQL en ligne, gris = SQLite hors ligne), nombre de fenêtres ouvertes, votre nom, boutons **Debug** et **Déconnexion**.
- **Zone centrale** : tableau de bord personnalisé selon votre rôle (commercial, vendeur ou général) et fenêtres flottantes ouvertes.

### 0.3. Naviguer dans les menus

1. Dans la barre latérale, cliquer sur un **menu principal** (ex. *Gestion de Stock*) pour le déplier.
2. Cliquer sur un **sous-menu** (ex. *Articles*) pour afficher ses options.
3. Cliquer sur une **action** (ex. *Créer Articles*) pour **ouvrir une fenêtre flottante** contenant la vue correspondante.

⚠️ Si une entrée de menu n'apparaît pas, c'est que votre rôle n'a pas la permission associée. Demander à un administrateur d'ajuster vos droits.

### 0.4. Gérer les fenêtres flottantes

Chaque module s'ouvre dans une **fenêtre flottante** dont vous pouvez :

- **Déplacer** : glisser par sa barre de titre.
- **Redimensionner** : tirer le coin inférieur droit.
- **Réduire** : cliquer sur l'icône **─**.
- **Maximiser** : cliquer sur l'icône **▢**.
- **Fermer** : cliquer sur **✕**.

💡 Le compteur "Fenêtres ouvertes : X" du bandeau vous indique combien d'opérations sont en cours.

### 0.5. Se déconnecter

1. Cliquer sur **Déconnexion** (bouton rouge en haut à droite).
2. Vous êtes ramené à l'écran de connexion.

⚠️ Toujours se déconnecter sur un poste partagé.

---

## PHASE 1 — Opérations 100 % INDÉPENDANTES (à faire en premier)

Ces opérations **n'ont aucun pré-requis métier**. Elles doivent être réalisées **avant tout le reste** car presque toutes les autres opérations en dépendent.

### 1.1. Paramétrer la société

**Menu →** *Paramétrage → Paramètre société*
**Pré-requis** : aucun.

1. Renseigner la **dénomination sociale**, le **sigle**, le **logo** (uploadable).
2. Saisir le **numéro contribuable**, le **registre de commerce**, le **CNSS**, le **NIF**.
3. Saisir les coordonnées : **adresse, téléphone, e-mail, site web**.
4. Définir la **devise**, la **langue par défaut**, le **format de date**.
5. Cliquer sur **Enregistrer**.

**Résultat** : les en-têtes de tous les documents imprimés (factures, proformas, BL, avoirs…) seront pré-remplis avec ces informations.

⚠️ À faire **en tout premier** : tous les documents PDF en dépendent.

### 1.2. Créer les villes

**Menu →** *Paramétrage → Villes*
**Pré-requis** : aucun.

1. Cliquer sur **+ Nouvelle ville**.
2. Saisir :
   - **Nom de la ville** (ex. *Yaoundé*) — **obligatoire**
   - **Code postal**
   - **Région / pays**
3. Cliquer sur **Enregistrer**.
4. Répéter pour chaque ville où vous opérez.

💡 Utilisez **Import** (Utilitaires) si vous avez une liste de villes en CSV.

⚠️ Les villes sont indispensables pour : **agences**, **clients**.

### 1.3. Créer les banques

**Menu →** *Gestion Financière → Trésorerie → Banque*
**Pré-requis** : aucun.

1. Cliquer sur **+ Ajouter une banque**.
2. Saisir : **Nom**, **Sigle**, **Pays**, **Site web** (optionnel).
3. Cliquer sur **Enregistrer**.
4. Activer/désactiver une banque via le toggle de la liste.

**Résultat** : les banques sont disponibles pour la création des comptes bancaires des agences/clients.

### 1.4. Créer les modes / types de règlement

**Menu →** *Paramétrage → Configurations commerciales → Types règlement*
**Pré-requis** : aucun.

1. Cliquer sur **+ Nouveau mode de paiement**.
2. Saisir :
   - **Libellé** (ex. *Espèces*, *Chèque*, *Virement*, *Mobile Money*, *Carte*)
   - **Code** (auto-généré possible)
   - **Compte comptable associé** (si la comptabilité est activée)
3. Activer le mode.
4. Cliquer sur **Enregistrer**.

⚠️ Ces modes seront proposés sur **toutes** les factures, proformas, encaissements et décaissements.

### 1.5. Créer les taux de TVA

**Menu →** *Paramétrage → Configurations commerciales → Taux TVA*
**Pré-requis** : aucun.

1. Cliquer sur **+ Nouveau taux**.
2. Saisir :
   - **Libellé** (ex. *TVA 19,25 %*)
   - **Taux** (en %, ex. `19.25`)
   - **Type** (collectée / déductible / exonérée)
   - **Compte comptable**
3. Marquer le taux comme **actif**.
4. Cliquer sur **Enregistrer**.

**Résultat** : les taux apparaissent dans la fiche client et lors de la saisie d'articles/factures.

### 1.6. Créer les taux de précompte

**Menu →** *Paramétrage → Configurations commerciales → Taux precompte*
**Pré-requis** : aucun.

1. Cliquer sur **+ Nouveau taux**.
2. Renseigner le **libellé**, le **taux (%)**, la **catégorie** (taxable, exonéré, export…), le **compte comptable**.
3. Activer le taux.
4. Enregistrer.

⚠️ À créer **avant les clients** : la fiche client demande un taux de précompte.

### 1.7. Créer les taux de remise

**Menu →** *Paramétrage → Configurations commerciales → Taux remise*
**Pré-requis** : aucun.

1. Cliquer sur **+ Nouveau taux**.
2. Saisir : **libellé**, **taux (%)**, **type** (commercial / financier), **catégorie**.
3. (Optionnel) Associer un **motif de remise**.
4. Activer et enregistrer.

💡 Les taux de remise sont proposés automatiquement lors de la saisie d'une ligne de facture/proforma.

### 1.8. Créer les types d'avoir

**Menu →** *Paramétrage → Configurations commerciales → Type avoir*
**Pré-requis** : aucun.

1. Cliquer sur **+ Nouveau type**.
2. Saisir : **libellé** (ex. *Retour marchandise*, *Erreur de facturation*, *Remise commerciale*), **code**, **validation requise** (oui/non).
3. Activer et enregistrer.

### 1.9. Créer les transporteurs

**Menu →** *Gestion Commerciale → Livraisons → Transporteurs*
**Pré-requis** : aucun.

1. Cliquer sur **+ Nouveau transporteur**.
2. Saisir : **nom de la société**, **personne de contact**, **téléphone**, **véhicule(s)**, **tarification** (si applicable).
3. Enregistrer.

⚠️ À créer **avant les livraisons**.

### 1.10. Créer les conditionnements

**Menu →** *Paramétrage → Configurations de stocks → Conditionnement*
**Pré-requis** : aucun.

1. Cliquer sur **+ Nouveau conditionnement**.
2. Saisir : **libellé** (ex. *Carton de 12*, *Sac de 50 kg*, *Litre*), **unité de base**, **facteur de conversion**.
3. Enregistrer.

### 1.11. Importer / vérifier le plan comptable

**Menu →** *Gestion Commerciale → Comptabilité GesCom → Gestion Comptes Standards*
**Pré-requis** : aucun (le fichier `plan-comptable-syscohada.xlsx` est livré avec l'application).

1. Cliquer sur **Importer le plan comptable**.
2. Sélectionner le fichier `plan-comptable-syscohada.xlsx` (ou votre plan personnalisé).
3. Vérifier la prévisualisation, puis cliquer sur **Valider l'import**.
4. Une fois l'import terminé, la liste des comptes SYSCOHADA est consultable.

💡 Vous pouvez ajouter manuellement des comptes complémentaires via **+ Nouveau compte**.

---

## PHASE 2 — Structure de l'organisation

### 2.1. Créer les agences / succursales

**Menu →** *Paramétrage → Agence*
**Pré-requis** : Villes (§1.2), Banques (§1.3) — recommandé pour les coordonnées bancaires.

1. Cliquer sur **+ Nouvelle agence**.
2. Renseigner l'**onglet Informations générales** :
   - **Nom** *
   - **Type** (siège, succursale, point de vente)
   - **Ville** * (liste déroulante)
   - **Adresse, téléphone, e-mail, responsable**
3. Onglet **Informations légales** : numéro contribuable, RCCM, CNSS.
4. Onglet **Informations bancaires** : banque, IBAN, SWIFT, compte bancaire.
5. Onglet **Capacités & sécurité** : surface de stockage, surface de vente, nombre d'employés, système de sécurité.
6. Onglet **Horaires & livraison** : jours et heures d'ouverture, rayon de couverture.
7. Cliquer sur **Enregistrer**.

**Résultat** : l'agence apparaît dans les listes de filtrage de presque tous les modules.

⚠️ Sans agence créée, vous ne pourrez ni créer de **caisse**, ni de **vendeur**, ni saisir d'**entrée de stock** ni de **facture**.

### 2.2. Créer les rôles et permissions

**Menu →** *Paramétrage → Paramètres utilisateurs → Gestion des rôles et permissions*
**Pré-requis** : aucun (permissions livrées par défaut).

1. **Créer un rôle parent** (ex. *Direction*) :
   - Cliquer sur **+ Nouveau rôle**.
   - Saisir : **nom**, **description**, **niveau hiérarchique** (0 = racine), **parent_id** = vide.
   - Cocher les **permissions** souhaitées dans la liste (par module : Articles, Clients, Factures, etc.).
   - **Enregistrer**.
2. **Créer un rôle enfant** (ex. *Comptable* sous *Direction*) :
   - Même procédure mais sélectionner le **rôle parent**.
3. Pour modifier les permissions d'un rôle, cliquer sur l'icône **✏️** puis cocher/décocher les permissions.

⚠️ Toujours créer les **rôles parents AVANT** les rôles enfants (auto-référence).

---

## PHASE 3 — Utilisateurs et acteurs

### 3.1. Créer les utilisateurs (ROOT et autres)

**Menu →** *Paramétrage → Paramètres utilisateurs → Paramètre ROOT* (pour le super-admin)
**Menu →** *Paramétrage → Paramètres utilisateurs → Autres utilisateurs* (pour les autres)
**Pré-requis** : rôles (§2.2) si vous voulez assigner un rôle immédiatement.

1. Cliquer sur **+ Nouvel utilisateur**.
2. Saisir : **nom**, **prénom**, **e-mail unique** *, **mot de passe** *, **téléphone**.
3. Sélectionner un ou plusieurs **rôles**.
4. (Optionnel) Cocher **Forcer le changement de mot de passe à la première connexion**.
5. Cliquer sur **Enregistrer**.

**Résultat** : un e-mail (si configuré) est envoyé à l'utilisateur avec ses identifiants.

### 3.2. Gérer les accès

**Menu →** *Paramétrage → Paramètres utilisateurs → Gestion des accès*
**Pré-requis** : utilisateurs (§3.1), rôles (§2.2), permissions (livrées).

1. Sélectionner un **utilisateur** dans la liste.
2. Onglet **Rôles** : ajouter/retirer des rôles.
3. Onglet **Permissions directes** : cocher des permissions individuelles supplémentaires.
4. Onglet **Agences accessibles** : restreindre l'utilisateur à certaines agences.
5. **Enregistrer**.

💡 Utilisez le bouton **Debug** en haut à droite pour visualiser les permissions effectives.

### 3.3. Créer les commerciaux

**Menu →** *Paramétrage → Paramètres utilisateurs → Commerciaux*
**Pré-requis** : aucun (un commercial peut être indépendant d'un compte utilisateur).

1. Cliquer sur **+ Nouveau commercial**.
2. Saisir : **nom**, **prénom**, **téléphone**, **e-mail**, **code commercial** (auto), **agence** (optionnel).
3. Définir le **taux de commission**, **l'objectif mensuel**.
4. Activer le commercial.
5. Enregistrer.

### 3.4. Créer les vendeurs

**Menu →** *Paramétrage → Paramètres utilisateurs → Vendeur*
**Pré-requis** : agences (§2.1).

1. Cliquer sur **+ Nouveau vendeur**.
2. Saisir : **nom**, **prénom**, **téléphone**, **e-mail**, **agence** *, **zone géographique**.
3. Définir : **commission de base (%)**, **commission supplémentaire (%)**, **objectif mensuel**.
4. (Optionnel) Lier à un **compte utilisateur** existant.
5. Enregistrer.

💡 Vous pouvez **importer** une liste de vendeurs en CSV via l'utilitaire d'import.

### 3.5. Créer les caissiers

**Menu →** *Paramétrage → Paramètres utilisateurs → Gestion caissiers*
**Pré-requis** : agences (§2.1) **obligatoire**.

1. Cliquer sur **+ Nouveau caissier**.
2. Saisir : **nom**, **prénom**, **téléphone**, **agence** *.
3. Lier (optionnel) à un compte utilisateur.
4. Enregistrer.

### 3.6. Créer les magasiniers

**Menu →** *Paramétrage → Paramètres utilisateurs → Magasiniers*
**Pré-requis** : aucun (agence optionnelle).

1. Cliquer sur **+ Nouveau magasinier**.
2. Renseigner les informations personnelles et l'**agence d'affectation**.
3. Enregistrer.

### 3.7. Créer les clients

**Menu →** *Gestion Commerciale → Clients → Créer Clients*
**Pré-requis** : Villes (§1.2), Taux TVA (§1.5), Taux précompte (§1.6).

1. Cliquer sur **+ Nouveau client**.
2. Onglet **Identité** :
   - **Nom / Raison sociale** *
   - **Type** : particulier / entreprise
   - **Catégorie** : taxable, exonéré, export, autre
3. Onglet **Contact** : adresse, ville (liste), téléphone, e-mail.
4. Onglet **Comptabilité** :
   - **Code comptable** (auto-généré possible)
   - **Taux TVA** par défaut
   - **Taux précompte** par défaut
   - **Numéro contribuable**, **RCCM**
5. Onglet **Conditions commerciales** : plafond de crédit, délai de paiement, mode de paiement préféré.
6. **Enregistrer**.

**Résultat** : le client peut maintenant être sélectionné dans les factures, proformas, BC, avoirs et livraisons.

---

## PHASE 4 — Articles et stocks

### 4.1. Créer les familles d'articles

**Menu →** *Gestion de Stock → Articles → Créer → Créer Familles articles*
**Pré-requis** : plan comptable importé (§1.11) si vous souhaitez lier un compte comptable.

1. Cliquer sur **+ Nouvelle famille**.
2. Saisir :
   - **Libellé** * (ex. *Boissons*)
   - **Code** (auto-généré)
   - **Famille parente** (optionnelle pour hiérarchie)
   - **Type d'élément comptable** (marchandise, matière première, service…)
   - **Taux de TVA par défaut**
   - **Compte comptable de vente / d'achat**
3. **Enregistrer**.

⚠️ Toujours créer la **famille parente AVANT** les sous-familles.

### 4.2. Créer les articles

**Menu →** *Gestion de Stock → Articles → Créer → Créer Articles*
**Pré-requis** : Familles d'articles (§4.1).

1. Cliquer sur **+ Nouvel article**.
2. Onglet **Identification** :
   - **Désignation** *
   - **Code article** * (auto-généré possible)
   - **Famille** * (héritera du compte comptable et du taux de TVA)
3. Onglet **Prix** :
   - **Prix d'achat HT**
   - **Prix de vente HT** *
   - **Prix de vente TTC** (calculé automatiquement)
   - **Taux de TVA**
4. Onglet **Stock** :
   - **Unité de mesure / conditionnement**
   - **Stock initial** par agence
   - **Seuil minimum** (déclenche les alertes)
5. (Optionnel) Onglet **Image** : uploader la photo de l'article.
6. **Enregistrer**.

💡 Pour saisir rapidement plusieurs articles, utilisez **Import** (Utilitaires).

### 4.3. Saisir une entrée de stock

**Menu →** *Gestion de Stock → Mouvements → Créer → Créer Entrée stock*
**Pré-requis** : Articles (§4.2), Agences (§2.1). **Fournisseur** si entrée d'achat.

1. Cliquer sur **+ Nouvelle entrée**.
2. Saisir :
   - **Date d'entrée** *
   - **Agence / entrepôt de destination** *
   - **Motif** (achat, retour client, transfert, production…)
   - **Fournisseur** (si motif = achat)
3. Cliquer sur **+ Ajouter ligne** pour chaque article :
   - **Article** *
   - **Quantité** *
   - **Prix unitaire d'achat**
   - **Numéro de lot / série** (si applicable)
4. Vérifier le total.
5. Cliquer sur **Enregistrer en attente**.
6. (Étape suivante 🔒) **Valider** l'entrée pour qu'elle impacte le stock. Bouton **Valider** dans la liste.

⚠️ Tant que l'entrée n'est **pas validée**, les quantités ne sont **pas ajoutées au stock**.

### 4.4. Saisir une sortie de stock

**Menu →** *Gestion de Stock → Mouvements → Créer → Créer Sortie stock*
**Pré-requis** : Articles avec stock disponible.

1. Cliquer sur **+ Nouvelle sortie**.
2. Saisir : **date**, **agence source**, **motif** (vente, casse, transfert, consommation interne…).
3. Ajouter les lignes : article, quantité.
4. Enregistrer puis **Valider**.

⚠️ Le système refuse une sortie si la quantité demandée dépasse le stock disponible (sauf si autorisation négative configurée).

### 4.5. Réaliser un inventaire

**Menu →** *Gestion de Stock → Inventaire → Saisie inventaire*
**Pré-requis** : Articles avec stock.

1. Cliquer sur **+ Nouvel inventaire**.
2. Sélectionner l'**agence** et la **date de comptage**.
3. Le système charge la **liste des articles avec leur stock théorique**.
4. Pour chaque article, saisir la **quantité physiquement comptée**.
5. L'écart est calculé automatiquement.
6. Cliquer sur **Enregistrer en brouillon** pour revenir plus tard, ou **Valider l'inventaire** pour appliquer les ajustements.

**Résultat** : un mouvement de régularisation (entrée ou sortie) est généré automatiquement pour chaque écart.

### 4.6. Consulter les stocks par entrepôt

**Menu →** *Gestion de Stock → Stocks par Entrepôt → Stocks par entrepôt*
**Pré-requis** : articles avec mouvements validés.

1. Choisir l'**agence/entrepôt** dans le filtre.
2. La liste affiche : article, stock disponible, stock minimum, valeur du stock.
3. Cliquer sur un article pour voir le **détail des mouvements**.
4. Cliquer sur **Exporter** (PDF / CSV / TXT) pour générer une fiche imprimable.

💡 Les lignes en **rouge** signalent un stock sous le seuil minimum.

---

## PHASE 5 — Ventes (Gestion Commerciale)

### 5.1. Paramétrer la facturation

**Menu →** *Gestion Commerciale → Paramètres facturation → Paramètres facturation*
**Pré-requis** : Société paramétrée, agences.

1. Définir le **format de numérotation** des factures, proformas, BC, avoirs (ex. `FAC-{ANNEE}-{NUM:000000}`).
2. Choisir le **séparateur** des montants (espace, virgule…).
3. Activer/désactiver la **validation par responsable** sur les factures.
4. Définir le **délai de paiement par défaut** (en jours).
5. Cliquer sur **Format de facturation** pour personnaliser les en-têtes, pieds de page, logo des PDF.
6. **Enregistrer**.

### 5.2. Créer un proforma

**Menu →** *Gestion Commerciale → Ventes → Créer → Créer Proforma*
**Pré-requis** : Clients (§3.7), Articles (§4.2), Modes de paiement, Agences, Vendeur/Commercial (recommandé).

1. Cliquer sur **+ Nouveau proforma**.
2. **En-tête** :
   - **Client** *
   - **Agence émettrice** *
   - **Date d'émission** (par défaut aujourd'hui)
   - **Date d'expiration**
   - **Commercial / Vendeur**
   - **Mode de paiement prévu**
3. **Lignes** : cliquer sur **+ Ajouter ligne** :
   - Article (autocomplétion)
   - Quantité
   - Prix unitaire HT (pré-rempli)
   - Remise (% ou montant)
   - TVA (auto)
4. Vérifier les **totaux** (HT, remises, TVA, TTC).
5. (Optionnel) Saisir un **commentaire d'impression**.
6. Choisir l'action :
   - **Enregistrer en brouillon**
   - **Valider** (le proforma est définitif mais non confirmé)
   - **Imprimer PDF**

⚠️ Un proforma n'impacte ni le stock, ni la comptabilité.

### 5.3. Créer un bon de commande

**Menu →** *Gestion Commerciale → Ventes → Créer → B. commande*
**Pré-requis** : identiques au proforma.

1. Procédure **identique** à la création d'un proforma.
2. Différence : un BC peut être lié à un proforma existant (champ **proforma source**).
3. À la confirmation, le BC peut être **converti en facture** ou en **bordereau de livraison** depuis l'onglet **Action**.

### 5.4. Créer une facture (vente directe)

**Menu →** *Gestion Commerciale → Ventes → Créer → Facture vente direct*
**Pré-requis** : Clients, Articles, Modes de paiement, **stock disponible** (l'application déstockera à la validation).

1. Cliquer sur **+ Nouvelle facture**.
2. En-tête : client, agence, date, commercial/vendeur, mode de paiement.
3. (Optionnel) **Lier à un proforma ou un BC** : le contenu est repris automatiquement.
4. Ajouter / modifier les lignes (article, qté, prix, remise).
5. Choisir l'**échéance** si paiement à crédit.
6. **Enregistrer en brouillon** puis **Valider** :
   - 🔒 La validation déstocke les articles et crée une **créance** si le client n'a pas payé comptant.
   - L'écriture comptable est générée si le pont comptable est actif.
7. **Imprimer PDF** ou envoyer par e-mail.

⚠️ Une facture validée ne peut être supprimée → seule solution : créer un **avoir** (§5.5).

### 5.5. Créer un avoir

**Menu →** *Gestion Commerciale → Ventes → Créer → Facture avoir*
**Pré-requis** : Facture existante du client.

1. Cliquer sur **+ Nouvel avoir**.
2. Sélectionner le **client** puis la **facture d'origine** dans la liste des factures éligibles.
3. Choisir le **type d'avoir** (§1.8).
4. Cocher les **lignes à avoir** (totalement ou partiellement).
5. Saisir éventuellement la **quantité avoirée** (si retour partiel).
6. **Valider** : le stock est ré-incrémenté et la créance ajustée.

### 5.6. Valider / annuler / réimprimer un document de vente

**Menu →** *Gestion Commerciale → Ventes → Action → (Facture / Proforma / Avoir / BC)*

1. Trouver le document dans la liste (filtres : date, client, statut, agence).
2. Boutons disponibles selon le statut :
   - **Valider** (brouillon → validé)
   - **Confirmer** (proforma → conversion en facture)
   - **Annuler** (avec motif obligatoire) 🔒
   - **Imprimer PDF**
   - **Liste PDF** (impression groupée d'une sélection)
   - **Commenter** (commentaire d'impression)

💡 Le module **Afficher** permet uniquement la **consultation** (lecture seule).

---

## PHASE 6 — Livraisons

### 6.1. Créer un bordereau de livraison

**Menu →** *Gestion Commerciale → Livraisons → Gestion des Livraisons* (onglet **Bordereaux**)
**Pré-requis** : facture, BC ou proforma existant — ou saisie libre — client, agence, transporteur.

1. Cliquer sur **+ Nouveau bordereau**.
2. Sélectionner la **source** :
   - À partir d'une **facture**, ou
   - À partir d'un **bon de commande**, ou
   - Saisie **libre**.
3. Vérifier les lignes (la quantité livrée peut être inférieure à la quantité commandée → livraison partielle).
4. Choisir le **transporteur** et la **date de livraison prévue**.
5. **Enregistrer** puis **Valider**.
6. **Imprimer le bordereau** pour qu'il accompagne la marchandise.

### 6.2. Suivre et clôturer une livraison

**Menu →** *Gestion Commerciale → Livraisons → Gestion des Livraisons* (onglet **Livraisons**)

1. Cliquer sur la livraison.
2. Boutons disponibles :
   - **Commencer** (statut → *en cours*)
   - **Terminer** (statut → *livrée*) — saisir éventuellement la signature client
   - **Annuler** (avec motif)
3. Visualiser l'historique des statuts.

### 6.3. Convertir un bordereau en facture

**Menu →** *Gestion Commerciale → Livraisons → Conversion bordereau → facture*
**Pré-requis** : bordereaux livrés non encore facturés.

1. Filtrer les bordereaux à statut **livré**.
2. Cocher le ou les bordereaux à facturer.
3. Cliquer sur **Convertir en facture**.
4. Vérifier les lignes (fusionnables si même client), saisir le mode de paiement.
5. **Valider** : une facture est créée et liée aux bordereaux.

---

## PHASE 7 — Trésorerie et caisse

### 7.1. Configurer les caisses

**Menu →** *Gestion Financière → Paramètres trésorerie → Configuration caisses*
**Pré-requis** : Agences (§2.1), Caissiers (§3.5).

1. Cliquer sur **+ Nouvelle caisse**.
2. Saisir : **libellé** (ex. *Caisse principale Yaoundé*), **agence** *, **caissier responsable**, **devise**, **solde d'ouverture**.
3. **Enregistrer**.

### 7.2. Saisir un encaissement

**Menu →** *Gestion Financière → Trésorerie → Saisie encaissement*
**Pré-requis** : caisse (§7.1), facture/créance ou client.

1. Cliquer sur **+ Nouvel encaissement**.
2. Saisir : **date**, **caisse**, **caissier**, **mode de paiement**.
3. Sélectionner le **client**.
4. Le système affiche les **factures / créances ouvertes** : cocher celles à régler.
5. Saisir le **montant encaissé** (partiel possible — lettrage automatique).
6. Ajouter la **référence** (n° chèque, n° transaction Mobile Money…).
7. **Enregistrer**.

**Résultat** : la créance est diminuée, le solde de la caisse augmenté, l'écriture comptable générée.

### 7.3. Saisir un décaissement

**Menu →** *Gestion Financière → Trésorerie → Saisie décaissement*
**Pré-requis** : caisse, bénéficiaire (fournisseur, salarié, etc.).

1. Cliquer sur **+ Nouveau décaissement**.
2. Saisir : **date**, **caisse**, **bénéficiaire**, **mode de paiement**, **motif** (achat, salaire, transport…).
3. Indiquer le **montant** et la **référence**.
4. **Enregistrer**.

### 7.4. Gérer les mouvements de caisse

**Menu →** *Gestion Financière → Trésorerie → Gestion mouvements caisse*

1. Filtrer par **caisse, date, type** (avance, encaissement, décaissement, transfert).
2. Pour **transférer** entre caisses : cliquer sur **+ Transfert**, choisir caisse source et destination, montant.
3. Pour **annuler** un mouvement : cliquer sur l'icône **🗑️** (motif obligatoire) 🔒.

### 7.5. Clôture journalière

**Menu →** *Gestion Financière → Trésorerie → Clôture journalière*
**Pré-requis** : tous les mouvements de la journée saisis.

1. Sélectionner la **caisse** et la **date**.
2. Le système calcule : **solde d'ouverture + encaissements − décaissements = solde théorique**.
3. Le caissier saisit le **solde physique compté**.
4. Justifier l'écart éventuel.
5. Cliquer sur **Clôturer**.

⚠️ Une fois clôturée, la journée ne peut plus recevoir de nouveaux mouvements (sauf réouverture par un admin).

---

## PHASE 8 — Créances et recouvrement

### 8.1. Saisir une créance manuelle

**Menu →** *Gestion Financière → Créances → Saisie créance manuelle*
**Pré-requis** : Clients (§3.7).

1. Cliquer sur **+ Nouvelle créance**.
2. Saisir : **client**, **montant**, **date d'échéance**, **libellé/motif**, **document de référence** (optionnel).
3. **Enregistrer**.

💡 La plupart des créances sont créées **automatiquement** lors de la validation d'une facture impayée. Utilisez la saisie manuelle uniquement pour les reprises ou créances exceptionnelles.

### 8.2. Suivre les échéances et faire un rappel

**Menu →** *Gestion Financière → Créances → Gestion des Créances*

1. Filtrer : **client**, **niveau de recouvrement**, **échéance dépassée**.
2. Cliquer sur une créance pour voir : factures associées, paiements, historique des rappels.
3. Actions :
   - **Envoyer un rappel** (e-mail) → choisir le **niveau** (1 = courtois, 2 = ferme, 3 = mise en demeure)
   - **Modifier l'échéance** (avec motif) 🔒
   - **Mettre en recouvrement** (transfère au contentieux)
   - **Imprimer la fiche client** des créances en cours

---

## PHASE 9 — Production (optionnel)

### 9.1. Créer un ordre de production

**Menu →** *Gestion Production → Production → Ordre de production*
**Pré-requis** : Articles de type **matière première** ou **marchandise**, magasinier/responsable.

1. Cliquer sur **+ Nouvel ordre**.
2. Choisir le **type** : production MP ou production marchandise.
3. Saisir :
   - **Article à produire** *
   - **Quantité à produire** *
   - **Date de début prévue / fin prévue**
   - **Responsable de production**
4. Ajouter les **composants / matières premières** (nomenclature) :
   - Pour chaque composant : article + quantité nécessaire pour 1 unité produite.
5. **Enregistrer en attente**.
6. Pour lancer : cliquer sur **Démarrer** (statut → *en cours*) — les composants seront déstockés.

### 9.2. Enregistrer une production

**Menu →** *Gestion Production → Production → Production*
**Pré-requis** : ordre de production démarré.

1. Sélectionner l'ordre.
2. Saisir la **quantité réellement produite** (peut être inférieure à la quantité prévue).
3. Indiquer l'**entrepôt de destination**.
4. Cliquer sur **Terminer** : le stock de l'article produit est incrémenté.
5. (Auto) Les écritures comptables de production sont générées.

⚠️ Un ordre **annulé** ne déstocke pas / ne produit pas.

---

## PHASE 10 — Comptabilité

### 10.1. Paramètres comptables

**Menu →** *Gestion Commerciale → Comptabilité GesCom → Paramètres comptables GesCom*
(et son équivalent *Paramètres comptables GesPro* pour la production)

1. Définir les **comptes par défaut** :
   - Compte de vente
   - Compte de TVA collectée
   - Compte client
   - Compte caisse / banque
   - Compte de produits exceptionnels
2. Cliquer sur **Initialiser les comptes par défaut** pour pré-remplir (SYSCOHADA).
3. Cliquer sur **Générer les comptes auxiliaires** pour créer un compte client par client, un compte vendeur par vendeur, etc.
4. **Enregistrer**.

### 10.2. Générer / régénérer les écritures comptables

**Menu →** *Gestion Commerciale → Comptabilité GesCom → Écritures comptables GesCom*

1. Filtrer par **période**.
2. Bouton **Régénérer les écritures** : recrée toutes les écritures à partir des documents validés (utile après modification de paramètres comptables).
3. Consulter :
   - **Solde d'un compte** → onglet Solde
   - **Grand livre** → onglet Grand livre
   - **Balance comptable** → onglet Balance

### 10.3. Réaliser le pont comptable

**Menu →** *Paramétrage → Configuration système → Pont comptable*
**Pré-requis** : écritures générées (§10.2), logiciel comptable cible compatible.

1. Choisir la **période d'export**.
2. Sélectionner le **format cible** (Sage, Ciel, fichier FEC, CSV générique).
3. Cliquer sur **Générer le pont**.
4. Télécharger le fichier et l'importer dans votre logiciel comptable.
5. Pour annuler un pont déjà généré : **Paramétrage → Configuration système → Annuler pont**.

---

## PHASE 11 — Rapports et analyses

**Menu →** *Rapports & Analyses*

| Rapport | Chemin | Pré-requis |
| --- | --- | --- |
| Chiffre d'affaires global | *Commercial → Chiffre d'affaire* | Factures validées |
| Chiffre mensuel comptable | *Commercial → Chiffre mensuel comptable* | Écritures générées |
| Rapport de trésorerie | *Financier → Rapport de trésorerie* | Mouvements de caisse |
| Analyse des créances | *Financier → Analyse des créances* | Créances saisies |
| Rapport de caisse | *Financier → Rapport de caisse* | Clôtures journalières |
| État des stocks | *Stock → État des stocks* | Articles avec mouvements |
| Mouvements de stock | *Stock → Mouvements de stock* | Entrées / sorties validées |
| Valeur du stock | *Stock → Valeur du stock* | Articles + PMP/CMUP renseigné |
| Rapport de production | *Production → Rapport de production* | Productions terminées |
| Vue d'ensemble (tableau de bord) | *Tableau de Bord → Vue d'ensemble* | — |
| Indicateurs détaillés | *Tableau de Bord → Indicateurs détaillés* | Données dans tous modules |
| Alertes critiques | *Tableau de Bord → Alertes critiques* | Seuils configurés |

**Procédure générale** :

1. Ouvrir le rapport souhaité.
2. Définir la **période** (date début / date fin) et autres filtres (agence, client, vendeur…).
3. Cliquer sur **Générer**.
4. Exporter : **PDF**, **CSV** ou **TXT**.

---

## PHASE 12 — Utilitaires

### 12.1. Importer des données

**Menu →** *Utilitaires → Import*
**Pré-requis** : un fichier CSV ou Excel correctement structuré.

⚠️ **Respecter l'ordre d'importation** : `users → permissions → villes → banques → modes_paiement → taux → fournisseurs → roles → agences → catégories articles → role_permissions/user_roles → clients → commerciaux → vendeurs → caissiers → articles → entrées_stock → factures → bordereaux → paiements → caisses → mouvements_caisse → ...` (voir [Annexe A](#annexe-a--carte-des-dépendances)).

1. Cliquer sur **Sélectionner le type de table** (ex. *Clients*).
2. **Uploader** le fichier.
3. **Mapper les colonnes** du fichier avec les champs de la table.
4. Choisir le mode :
   - **Ajouter** : ajoute sans supprimer l'existant
   - **Remplacer** : supprime puis ajoute (⚠️ destructif)
5. Cliquer sur **Aperçu** pour vérifier.
6. Cliquer sur **Valider l'import**.

💡 En cas d'erreur de mapping, utilisez **Utilitaires → Correction mappings** pour rejouer le fichier après ajustement.

### 12.2. Exporter des données

**Menu →** *Utilitaires → Export*

1. Choisir la **table** ou le **module** à exporter.
2. Définir les **filtres** (période, agence, statut…).
3. Choisir le **format** : PDF, CSV, TXT.
4. Cliquer sur **Exporter** : le fichier est téléchargé.

### 12.3. Sauvegarder / restaurer la base

**Menu →** *Utilitaires → Sauvegarde* puis *Restauration* 🔒 (admin uniquement).

1. **Sauvegarde** : cliquer sur **Générer une sauvegarde**. Un fichier `.sql` (ou `.zip`) est téléchargé.
2. **Restauration** : uploader un fichier de sauvegarde, confirmer (⚠️ écrase les données actuelles), cliquer sur **Restaurer**.

💡 Faites une sauvegarde **avant chaque grande opération** (import massif, clôture, mise à jour).

### 12.4. Consulter les logs d'activité

**Menu →** *Utilitaires → Logs système*

1. Filtrer : **utilisateur**, **action**, **module**, **période**.
2. Consulter l'historique chronologique : qui a fait quoi, quand, sur quelle donnée.
3. Exporter pour audit.

---

## Annexe A — Carte des dépendances

```
NIVEAU 0 (indépendant)
├── Paramètre société
├── Villes
├── Banques
├── Modes/types de règlement
├── Taux TVA
├── Taux précompte
├── Taux remise
├── Types d'avoir
├── Transporteurs
├── Conditionnements
├── Plan comptable
└── Permissions (livrées)

NIVEAU 1 (dépend du niveau 0)
├── Rôles (auto-référence : parents avant enfants)
├── Agences ─────────┐ (besoin: Villes, Banques)
└── Familles articles│

NIVEAU 2 (dépend des niveaux 0-1)
├── Utilisateurs (besoin: Rôles)
├── Vendeurs (besoin: Agences)
├── Caissiers (besoin: Agences)
├── Magasiniers
├── Commerciaux
├── Clients (besoin: Villes, Taux TVA, Taux précompte)
└── Articles (besoin: Familles articles)

NIVEAU 3 (transactions de stock)
├── Entrées de stock (besoin: Articles, Agences, Fournisseurs)
├── Sorties de stock (besoin: Articles avec stock)
└── Inventaire (besoin: Articles avec stock)

NIVEAU 4 (documents de vente)
├── Proforma ───┐
├── Bon de commande │ (besoin: Clients, Articles, Modes paiement,
├── Facture     │   Agences, Vendeur/Commercial)
└── Avoir (besoin: Facture existante)

NIVEAU 5 (livraisons)
├── Bordereau de livraison (besoin: Facture/BC, Transporteur, Articles)
├── Livraison (besoin: Bordereau)
└── Conversion BL → Facture (besoin: Bordereaux livrés)

NIVEAU 6 (paiements / caisse)
├── Caisses (besoin: Agences, Caissiers)
├── Encaissements (besoin: Caisse + Facture/Créance)
├── Décaissements (besoin: Caisse)
├── Mouvements de caisse (besoin: Caisses)
└── Clôture journalière (besoin: Mouvements du jour)

NIVEAU 7 (production)
├── Ordre de production (besoin: Articles, Composants)
└── Production (besoin: Ordre démarré)

NIVEAU 8 (comptabilité)
├── Paramètres comptables (besoin: Plan comptable)
├── Écritures comptables (besoin: Documents validés)
└── Pont comptable (besoin: Écritures)

NIVEAU 9 (analyse)
└── Rapports et tableaux de bord (besoin: données dans modules concernés)
```

---

## Annexe B — Erreurs fréquentes et solutions

| Message d'erreur | Cause probable | Solution |
| --- | --- | --- |
| *« Champ ville obligatoire »* dans la fiche client | Aucune ville n'a été créée | Créer une ville (§1.2) puis recharger la fiche client |
| *« Aucune agence disponible »* | Aucune agence active | Créer une agence (§2.1) |
| *« Aucun taux TVA »* lors de la création article | Taux non saisis ou inactifs | Créer/activer un taux TVA (§1.5) |
| *« Stock insuffisant »* sur facture | Stock physique < quantité demandée | Saisir une entrée de stock (§4.3) ou réduire la quantité |
| *« Caisse fermée »* sur encaissement | Journée déjà clôturée | Ouvrir une nouvelle journée ou demander la réouverture |
| *« Foreign key constraint failed »* à l'import | Ordre d'importation non respecté | Voir [Annexe A](#annexe-a--carte-des-dépendances) — importer les parents avant |
| *« Vous n'avez pas la permission »* | Rôle insuffisant | Demander à l'admin d'ajuster vos droits (§3.2) |
| Facture validée mais pas d'écriture | Pont comptable inactif ou comptes non paramétrés | Configurer §10.1 puis régénérer §10.2 |
| Le PDF est vide / mal formaté | En-têtes société manquants | Compléter §1.1 + §5.1 |
| Le menu attendu n'apparaît pas | Permission non accordée à votre rôle | Voir §2.2 / §3.2 |

---

**📌 Conseils finaux**

1. **Toujours respecter l'ordre des phases** lors d'une première configuration ou d'un import de données.
2. **Sauvegarder la base** (§12.3) avant toute opération massive (import, régénération d'écritures, restauration).
3. **Tester d'abord en environnement de pré-production** si vous avez accès à plusieurs environnements.
4. Utiliser les **filtres et exports** pour produire des rapports avant les réunions de gestion.
5. En cas de doute, vérifier les **logs d'activité** (§12.4) pour comprendre l'historique d'une donnée.

---

*Manuel mis à jour le : 2026-05-13 — Application : ExSafe Manager 360 (Laravel 12 + Inertia v2 + Vue 3 + Tailwind v4).*
