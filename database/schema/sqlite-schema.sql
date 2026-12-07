CREATE TABLE IF NOT EXISTS "migrations"(
  "id" integer primary key autoincrement not null,
  "migration" varchar not null,
  "batch" integer not null
);
CREATE TABLE IF NOT EXISTS "password_reset_tokens"(
  "email" varchar not null,
  "token" varchar not null,
  "created_at" datetime,
  primary key("email")
);
CREATE TABLE IF NOT EXISTS "sessions"(
  "id" varchar not null,
  "user_id" integer,
  "ip_address" varchar,
  "user_agent" text,
  "payload" text not null,
  "last_activity" integer not null,
  "user_uuid" varchar,
  primary key("id")
);
CREATE INDEX "sessions_user_id_index" on "sessions"("user_id");
CREATE INDEX "sessions_last_activity_index" on "sessions"("last_activity");
CREATE TABLE IF NOT EXISTS "cache"(
  "key" varchar not null,
  "value" text not null,
  "expiration" integer not null,
  primary key("key")
);
CREATE TABLE IF NOT EXISTS "cache_locks"(
  "key" varchar not null,
  "owner" varchar not null,
  "expiration" integer not null,
  primary key("key")
);
CREATE TABLE IF NOT EXISTS "jobs"(
  "id" integer primary key autoincrement not null,
  "queue" varchar not null,
  "payload" text not null,
  "attempts" integer not null,
  "reserved_at" integer,
  "available_at" integer not null,
  "created_at" integer not null
);
CREATE INDEX "jobs_queue_index" on "jobs"("queue");
CREATE TABLE IF NOT EXISTS "job_batches"(
  "id" varchar not null,
  "name" varchar not null,
  "total_jobs" integer not null,
  "pending_jobs" integer not null,
  "failed_jobs" integer not null,
  "failed_job_ids" text not null,
  "options" text,
  "cancelled_at" integer,
  "created_at" integer not null,
  "finished_at" integer,
  primary key("id")
);
CREATE TABLE IF NOT EXISTS "failed_jobs"(
  "id" integer primary key autoincrement not null,
  "uuid" varchar not null,
  "connection" text not null,
  "queue" text not null,
  "payload" text not null,
  "exception" text not null,
  "failed_at" datetime not null default CURRENT_TIMESTAMP
);
CREATE UNIQUE INDEX "failed_jobs_uuid_unique" on "failed_jobs"("uuid");
CREATE TABLE IF NOT EXISTS "comptes_bancaires"(
  "id" integer primary key autoincrement not null,
  "banque_id" integer not null,
  "numero_compte" varchar not null,
  "intitule" varchar not null,
  "type_compte" varchar check("type_compte" in('courant', 'epargne', 'professionnel')) not null default 'courant',
  "solde" numeric not null default '0',
  "devise" varchar,
  "date_ouverture" date not null,
  "date_fermeture" date,
  "statut" varchar check("statut" in('actif', 'ferme', 'bloque')) not null default 'actif',
  "plafond_retrait" numeric,
  "plafond_virement" numeric,
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "compte_comptable" varchar,
  "uuid" varchar,
  "banque_uuid" varchar,
  foreign key("banque_id") references "banques"("id") on delete cascade
);
CREATE INDEX "comptes_bancaires_banque_id_statut_index" on "comptes_bancaires"(
  "banque_id",
  "statut"
);
CREATE INDEX "comptes_bancaires_numero_compte_type_compte_index" on "comptes_bancaires"(
  "numero_compte",
  "type_compte"
);
CREATE INDEX "comptes_bancaires_devise_solde_index" on "comptes_bancaires"(
  "devise",
  "solde"
);
CREATE UNIQUE INDEX "comptes_bancaires_numero_compte_unique" on "comptes_bancaires"(
  "numero_compte"
);
CREATE TABLE IF NOT EXISTS "operations_bancaires"(
  "id" integer primary key autoincrement not null,
  "compte_bancaire_id" integer not null,
  "type_operation" varchar check("type_operation" in('credit', 'debit', 'versement', 'retrait', 'virement_entrant', 'virement_sortant')) not null,
  "montant" numeric not null,
  "devise" varchar,
  "date_operation" datetime not null,
  "date_valeur" date not null,
  "libelle" varchar not null,
  "reference" varchar,
  "categorie" varchar check("categorie" in('salaires', 'fournisseurs', 'clients', 'impots', 'charges', 'divers')) not null default 'divers',
  "statut" varchar check("statut" in('en_cours', 'valide', 'rejete', 'annule')) not null default 'en_cours',
  "notes" text,
  "piece_jointe" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "uuid" varchar,
  "compte_bancaire_uuid" varchar,
  foreign key("compte_bancaire_id") references "comptes_bancaires"("id") on delete cascade
);
CREATE INDEX "operations_bancaires_compte_bancaire_id_date_operation_index" on "operations_bancaires"(
  "compte_bancaire_id",
  "date_operation"
);
CREATE INDEX "operations_bancaires_type_operation_statut_index" on "operations_bancaires"(
  "type_operation",
  "statut"
);
CREATE INDEX "operations_bancaires_categorie_date_operation_index" on "operations_bancaires"(
  "categorie",
  "date_operation"
);
CREATE INDEX "operations_bancaires_montant_devise_index" on "operations_bancaires"(
  "montant",
  "devise"
);
CREATE TABLE IF NOT EXISTS "roles"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "display_name" varchar not null,
  "description" text,
  "parent_id" integer,
  "level" integer not null default '0',
  "is_system" tinyint(1) not null default '0',
  "is_active" tinyint(1) not null default '1',
  "metadata" text,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "parent_uuid" varchar,
  foreign key("parent_id") references "roles"("id") on delete cascade
);
CREATE INDEX "roles_parent_id_level_index" on "roles"("parent_id", "level");
CREATE INDEX "roles_is_active_is_system_index" on "roles"(
  "is_active",
  "is_system"
);
CREATE UNIQUE INDEX "roles_name_unique" on "roles"("name");
CREATE TABLE IF NOT EXISTS "permissions"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "display_name" varchar not null,
  "module" varchar,
  "action" varchar,
  "resource" varchar,
  "description" text,
  "is_system" tinyint(1) not null default '0',
  "is_active" tinyint(1) not null default '1',
  "metadata" text,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar
);
CREATE INDEX "permissions_module_action_resource_index" on "permissions"(
  "module",
  "action",
  "resource"
);
CREATE INDEX "permissions_is_active_is_system_index" on "permissions"(
  "is_active",
  "is_system"
);
CREATE UNIQUE INDEX "permissions_name_unique" on "permissions"("name");
CREATE TABLE IF NOT EXISTS "activity_logs"(
  "id" integer primary key autoincrement not null,
  "user_id" integer,
  "action" varchar not null,
  "model_type" varchar,
  "model_id" integer,
  "resource" varchar,
  "description" text,
  "properties" text,
  "ip_address" varchar,
  "user_agent" varchar,
  "route" varchar,
  "method" varchar,
  "performed_at" datetime not null default CURRENT_TIMESTAMP,
  "created_at" datetime,
  "updated_at" datetime,
  "code" varchar,
  "uuid" varchar,
  "user_uuid" varchar,
  "model_uuid" varchar,
  foreign key("user_id") references "users"("id") on delete set null
);
CREATE INDEX "activity_logs_user_id_performed_at_index" on "activity_logs"(
  "user_id",
  "performed_at"
);
CREATE INDEX "activity_logs_model_type_model_id_index" on "activity_logs"(
  "model_type",
  "model_id"
);
CREATE INDEX "activity_logs_action_resource_index" on "activity_logs"(
  "action",
  "resource"
);
CREATE INDEX "activity_logs_performed_at_index" on "activity_logs"(
  "performed_at"
);
CREATE TABLE IF NOT EXISTS "user_permissions"(
  "id" integer primary key autoincrement not null,
  "user_id" integer not null,
  "permission_id" integer not null,
  "granted" tinyint(1) not null default '1',
  "assigned_by" integer,
  "assigned_at" datetime not null default CURRENT_TIMESTAMP,
  "expires_at" datetime,
  "metadata" text,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "assigned_by_uuid" varchar,
  "permission_uuid" varchar,
  "user_uuid" varchar,
  foreign key("user_id") references "users"("id") on delete cascade,
  foreign key("permission_id") references "permissions"("id") on delete cascade,
  foreign key("assigned_by") references "users"("id") on delete set null
);
CREATE INDEX "user_permissions_user_id_permission_id_index" on "user_permissions"(
  "user_id",
  "permission_id"
);
CREATE INDEX "user_permissions_assigned_by_assigned_at_index" on "user_permissions"(
  "assigned_by",
  "assigned_at"
);
CREATE UNIQUE INDEX "user_permissions_user_id_permission_id_unique" on "user_permissions"(
  "user_id",
  "permission_id"
);
CREATE INDEX "activity_logs_code_index" on "activity_logs"("code");
CREATE UNIQUE INDEX "activity_logs_code_unique" on "activity_logs"("code");
CREATE TABLE IF NOT EXISTS "motifs_remise"(
  "id" integer primary key autoincrement not null,
  "code" varchar not null,
  "libelle" varchar not null,
  "description" text,
  "categorie" varchar not null default 'general',
  "icone" varchar,
  "couleur" varchar not null default 'blue',
  "actif" tinyint(1) not null default '1',
  "ordre" integer not null default '0',
  "created_by" integer,
  "updated_by" integer,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "updated_by_uuid" varchar,
  "created_by_uuid" varchar,
  foreign key("created_by") references "users"("id") on delete set null,
  foreign key("updated_by") references "users"("id") on delete set null
);
CREATE INDEX "motifs_remise_code_index" on "motifs_remise"("code");
CREATE INDEX "motifs_remise_categorie_index" on "motifs_remise"("categorie");
CREATE INDEX "motifs_remise_actif_index" on "motifs_remise"("actif");
CREATE INDEX "motifs_remise_ordre_index" on "motifs_remise"("ordre");
CREATE UNIQUE INDEX "motifs_remise_code_unique" on "motifs_remise"("code");
CREATE TABLE IF NOT EXISTS "stocks_par_agence"(
  "id" integer primary key autoincrement not null,
  "article_id" integer not null,
  "entrepot_id" integer not null,
  "stock_actuel" numeric not null default '0',
  "stock_min" numeric,
  "stock_max" numeric,
  "seuil_alerte" numeric,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "entrepot_uuid" varchar,
  "article_uuid" varchar,
  foreign key("article_id") references "articles"("id") on delete cascade,
  foreign key("entrepot_id") references "agences"("id") on delete cascade
);
CREATE INDEX "stocks_par_entrepot_article_id_entrepot_id_index" on "stocks_par_agence"(
  "article_id",
  "entrepot_id"
);
CREATE INDEX "stocks_par_entrepot_stock_actuel_index" on "stocks_par_agence"(
  "stock_actuel"
);
CREATE INDEX "stocks_par_entrepot_seuil_alerte_index" on "stocks_par_agence"(
  "seuil_alerte"
);
CREATE UNIQUE INDEX "stocks_par_entrepot_article_id_entrepot_id_unique" on "stocks_par_agence"(
  "article_id",
  "entrepot_id"
);
CREATE TABLE IF NOT EXISTS "remise_motif"(
  "id" integer primary key autoincrement not null,
  "remise_id" integer not null,
  "motif_remise_id" integer not null,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "motif_remise_uuid" varchar,
  "remise_uuid" varchar,
  foreign key("remise_id") references "remises"("id") on delete cascade,
  foreign key("motif_remise_id") references "motifs_remise"("id") on delete cascade
);
CREATE UNIQUE INDEX "remise_motif_remise_id_motif_remise_id_unique" on "remise_motif"(
  "remise_id",
  "motif_remise_id"
);
CREATE INDEX "remise_motif_remise_id_index" on "remise_motif"("remise_id");
CREATE INDEX "remise_motif_motif_remise_id_index" on "remise_motif"(
  "motif_remise_id"
);
CREATE TABLE IF NOT EXISTS "taux_precomptes"(
  "id" integer primary key autoincrement not null,
  "code" varchar not null,
  "libelle" varchar not null,
  "description" text,
  "taux_precompte" numeric not null,
  "type_precompte" varchar check("type_precompte" in('standard', 'reduit', 'exonere', 'special')) not null default 'standard',
  "categorie_client" varchar check("categorie_client" in('particulier', 'professionnel', 'gros_client', 'distributeur', 'tous')) not null default 'tous',
  "montant_minimum" numeric,
  "montant_maximum" numeric,
  "actif" tinyint(1) not null default '1',
  "date_debut" date,
  "date_fin" date,
  "compte_comptable" varchar,
  "notes" text,
  "created_by" integer,
  "updated_by" integer,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "updated_by_uuid" varchar,
  "created_by_uuid" varchar,
  foreign key("created_by") references "users"("id") on delete set null,
  foreign key("updated_by") references "users"("id") on delete set null
);
CREATE INDEX "taux_precomptes_actif_date_debut_date_fin_index" on "taux_precomptes"(
  "actif",
  "date_debut",
  "date_fin"
);
CREATE INDEX "taux_precomptes_type_precompte_categorie_client_index" on "taux_precomptes"(
  "type_precompte",
  "categorie_client"
);
CREATE INDEX "taux_precomptes_code_index" on "taux_precomptes"("code");
CREATE UNIQUE INDEX "taux_precomptes_code_unique" on "taux_precomptes"("code");
CREATE TABLE IF NOT EXISTS "banques"(
  "id" integer primary key autoincrement not null,
  "code" varchar not null,
  "libelle" varchar not null,
  "code_journal" varchar not null,
  "compte" varchar not null,
  "classe" varchar not null,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "uuid" varchar
);
CREATE UNIQUE INDEX "banques_code_unique" on "banques"("code");
CREATE TABLE IF NOT EXISTS "parametre_societes"(
  "id" integer primary key autoincrement not null,
  "nom" varchar not null,
  "nom_court" varchar not null,
  "activite" varchar not null,
  "description" text,
  "num_contribuable" varchar not null,
  "adresse" text,
  "tel_1" varchar not null,
  "tel_2" varchar,
  "fax" varchar,
  "bp" varchar,
  "devise" varchar not null,
  "tva" numeric not null,
  "created_at" datetime,
  "updated_at" datetime,
  "siret" varchar,
  "centre_rattachement" varchar,
  "devise_custom" varchar,
  "contact1_nom" varchar,
  "contact1_fonction" varchar,
  "contact1_telephone" varchar,
  "contact1_email" varchar,
  "contact2_nom" varchar,
  "contact2_fonction" varchar,
  "contact2_telephone" varchar,
  "email" varchar,
  "site_web" varchar,
  "contact2_email" varchar,
  "contact3_nom" varchar,
  "contact3_fonction" varchar,
  "contact3_telephone" varchar,
  "contact3_email" varchar,
  "modele_header" varchar not null default 'classique',
  "modele_footer" varchar not null default 'simple',
  "modele_facture_type" varchar not null default 'modulaire',
  "modele_facture_complet" varchar,
  "afficher_agences_construction" tinyint(1) not null default '0',
  "is_active" tinyint(1) not null default '0',
  "logo_path" varchar,
  "presence_visible_roles" text,
  "uuid" varchar,
  "forme_juridique" varchar,
  "rcc" varchar,
  "nui" varchar,
  "tva_autre" varchar,
  "capital_social" varchar,
  "code_postal" varchar,
  "ville" varchar,
  "region" varchar,
  "pays" varchar
);
CREATE TABLE IF NOT EXISTS "utilisateurs"(
  "id" integer primary key autoincrement not null,
  "nom" varchar not null,
  "login" varchar not null default 'user',
  "password" varchar not null default '$2y$12$uujZ1TCyd.YfL.SpPtOZvuBh3Z6j3pgvlsOqlHjkQ8ZnPNYTh3aaO',
  "log" varchar not null default 'user',
  "privilege" varchar check("privilege" in('A', 'B', 'C', 'D', 'E')) not null,
  "access" text,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar
);
CREATE TABLE IF NOT EXISTS "chiffres_affaires"(
  "id" integer primary key autoincrement not null,
  "date" date not null,
  "client_id" integer,
  "acheteur" integer,
  "commercial_id" integer,
  "vendeur_id" integer,
  "facturier_id" integer,
  "article_id" integer,
  "categorie_id" integer,
  "mode_paiement" varchar,
  "montant" numeric not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "categorie_uuid" varchar,
  "article_uuid" varchar,
  "facturier_uuid" varchar,
  "vendeur_uuid" varchar,
  "commercial_uuid" varchar,
  "client_uuid" varchar,
  foreign key("client_id") references "clients"("id"),
  foreign key("commercial_id") references "commercials"("id"),
  foreign key("vendeur_id") references "vendeurs"("id"),
  foreign key("facturier_id") references "facturiers"("id"),
  foreign key("article_id") references "articles"("id"),
  foreign key("categorie_id") references "categories"("id")
);
CREATE TABLE IF NOT EXISTS "plans_comptables_standards"(
  "id" integer primary key autoincrement not null,
  "code" varchar not null,
  "nom" varchar not null,
  "pays" varchar not null,
  "version" varchar not null,
  "description" text,
  "actif" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar
);
CREATE UNIQUE INDEX "plans_comptables_standards_code_unique" on "plans_comptables_standards"(
  "code"
);
CREATE TABLE IF NOT EXISTS "comptes_standards"(
  "id" integer primary key autoincrement not null,
  "plan_standard_id" integer not null,
  "numero" varchar not null,
  "libelle" varchar not null,
  "type" varchar check("type" in('actif', 'passif', 'charge', 'produit', 'tresorerie')) not null,
  "niveau" integer not null default '1',
  "parent_numero" varchar,
  "collectif" tinyint(1) not null default '0',
  "obligatoire" tinyint(1) not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "plan_standard_uuid" varchar,
  foreign key("plan_standard_id") references "plans_comptables_standards"("id") on delete cascade
);
CREATE INDEX "comptes_standards_plan_standard_id_numero_index" on "comptes_standards"(
  "plan_standard_id",
  "numero"
);
CREATE INDEX "comptes_standards_plan_standard_id_type_index" on "comptes_standards"(
  "plan_standard_id",
  "type"
);
CREATE TABLE IF NOT EXISTS "ecritures_comptables"(
  "id" integer primary key autoincrement not null,
  "facture_id" integer,
  "numero" varchar not null,
  "date_ecriture" date not null,
  "libelle" text not null,
  "montant" numeric not null,
  "statut" varchar check("statut" in('brouillon', 'validée', 'annulée')) not null default 'brouillon',
  "created_at" datetime,
  "updated_at" datetime,
  "type_source" varchar,
  "source_id" integer,
  "uuid" varchar,
  "facture_uuid" varchar,
  "source_uuid" varchar,
  foreign key("facture_id") references "facture_vente_directs"("id") on delete cascade
);
CREATE INDEX "ecritures_comptables_facture_id_date_ecriture_index" on "ecritures_comptables"(
  "facture_id",
  "date_ecriture"
);
CREATE INDEX "ecritures_comptables_statut_date_ecriture_index" on "ecritures_comptables"(
  "statut",
  "date_ecriture"
);
CREATE UNIQUE INDEX "ecritures_comptables_numero_unique" on "ecritures_comptables"(
  "numero"
);
CREATE TABLE IF NOT EXISTS "lignes_ecritures"(
  "id" integer primary key autoincrement not null,
  "ecriture_id" integer not null,
  "compte" varchar not null,
  "libelle" varchar not null,
  "debit" numeric not null default '0',
  "credit" numeric not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "ecriture_uuid" varchar,
  foreign key("ecriture_id") references "ecritures_comptables"("id") on delete cascade
);
CREATE INDEX "lignes_ecritures_ecriture_id_compte_index" on "lignes_ecritures"(
  "ecriture_id",
  "compte"
);
CREATE INDEX "lignes_ecritures_compte_debit_credit_index" on "lignes_ecritures"(
  "compte",
  "debit",
  "credit"
);
CREATE TABLE IF NOT EXISTS "type_elements_comptes"(
  "id" integer primary key autoincrement not null,
  "type_element" varchar not null,
  "libelle" varchar not null,
  "compte_defaut" varchar not null,
  "compte_libelle" varchar not null,
  "actif" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar
);
CREATE UNIQUE INDEX "type_elements_comptes_type_element_unique" on "type_elements_comptes"(
  "type_element"
);
CREATE TABLE IF NOT EXISTS "series_lots"(
  "id" integer primary key autoincrement not null,
  "numero_lot" varchar not null,
  "matiere_premiere_id" integer not null,
  "quantite" numeric not null,
  "prix_unitaire" numeric not null,
  "fournisseur_id" integer,
  "date_reception" date not null,
  "date_fabrication" date,
  "date_peremption" date,
  "numero_facture" varchar,
  "observations" text,
  "statut" varchar check("statut" in('actif', 'epuise', 'perime')) not null default 'actif',
  "created_at" datetime,
  "updated_at" datetime,
  "quantite_restante" numeric not null default '0',
  "uuid" varchar,
  "fournisseur_uuid" varchar,
  "matiere_premiere_uuid" varchar,
  foreign key("matiere_premiere_id") references "matieres_premieres"("id") on delete cascade,
  foreign key("fournisseur_id") references "clients"("id") on delete set null
);
CREATE UNIQUE INDEX "series_lots_numero_lot_unique" on "series_lots"(
  "numero_lot"
);
CREATE TABLE IF NOT EXISTS "lignes_ordre_production"(
  "id" integer primary key autoincrement not null,
  "ordre_production_id" integer not null,
  "matiere_premiere_id" integer not null,
  "quantite_requise" numeric not null,
  "quantite_consommee" numeric not null default '0',
  "unite" varchar not null,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "matiere_premiere_uuid" varchar,
  "ordre_production_uuid" varchar,
  foreign key("ordre_production_id") references "ordres_production"("id") on delete cascade,
  foreign key("matiere_premiere_id") references "matieres_premieres"("id") on delete restrict
);
CREATE TABLE IF NOT EXISTS "sorties_stock_mp"(
  "id" integer primary key autoincrement not null,
  "reference" varchar not null,
  "matiere_premiere_id" integer not null,
  "quantite_sortie" numeric not null,
  "type_usage" varchar check("type_usage" in('test', 'maintenance', 'formation', 'bureau', 'autre')) not null,
  "date_sortie" date not null,
  "responsable" varchar not null,
  "motif" text,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "matiere_premiere_uuid" varchar,
  foreign key("matiere_premiere_id") references "matieres_premieres"("id") on delete restrict
);
CREATE UNIQUE INDEX "sorties_stock_mp_reference_unique" on "sorties_stock_mp"(
  "reference"
);
CREATE TABLE IF NOT EXISTS "categories_mp"(
  "id" integer primary key autoincrement not null,
  "code" varchar not null,
  "libelle" varchar not null,
  "description" text,
  "actif" tinyint(1) not null default('1'),
  "created_at" datetime,
  "updated_at" datetime,
  "categorie_parente_id" integer,
  "responsable_id" integer,
  "compte_comptable" varchar,
  "unite_mesure" varchar,
  "taux_tva" numeric not null default '0',
  "seuil_alerte" numeric,
  "conditions_stockage" varchar check("conditions_stockage" in('standard', 'refrigere', 'congele', 'sec', 'humide', 'ventile', 'obscurite')),
  "tags" text,
  "notes_internes" text,
  "created_by" integer,
  "updated_by" integer,
  "uuid" varchar,
  "updated_by_uuid" varchar,
  "created_by_uuid" varchar,
  "responsable_uuid" varchar,
  "categorie_parente_uuid" varchar,
  foreign key("categorie_parente_id") references "categories_mp"("id") on delete set null,
  foreign key("responsable_id") references "users"("id") on delete set null,
  foreign key("created_by") references "users"("id") on delete set null,
  foreign key("updated_by") references "users"("id") on delete set null
);
CREATE UNIQUE INDEX "categories_mp_code_unique" on "categories_mp"("code");
CREATE INDEX "categories_mp_categorie_parente_id_index" on "categories_mp"(
  "categorie_parente_id"
);
CREATE INDEX "categories_mp_responsable_id_index" on "categories_mp"(
  "responsable_id"
);
CREATE INDEX "categories_mp_compte_comptable_index" on "categories_mp"(
  "compte_comptable"
);
CREATE INDEX "categories_mp_actif_index" on "categories_mp"("actif");
CREATE TABLE IF NOT EXISTS "parametres_comptables_mp"(
  "id" integer primary key autoincrement not null,
  "created_at" datetime,
  "updated_at" datetime,
  "production_cours" varchar,
  "produits_finis" varchar,
  "cout_production" varchar,
  "methode_valorisation" varchar check("methode_valorisation" in('fifo', 'lifo', 'cmup', 'standard')) not null default 'cmup',
  "seuil_alerte_jours" integer not null default '30',
  "taux_tva_defaut" numeric not null default '18',
  "devise_principale" varchar not null default 'XAF',
  "created_by" integer,
  "updated_by" integer,
  "compte_salaires" varchar,
  "charges_indirectes" varchar,
  "compte_amortissements" varchar,
  "compte_energie" varchar,
  "compte_entretien" varchar,
  "compte_emballages" varchar,
  "compte_qualite" varchar,
  "compte_transport_prod" varchar,
  "compte_stock_encours" varchar,
  "compte_dechets" varchar,
  "compte_rendement" varchar,
  "stock_articles_finis" varchar,
  "cout_articles_finis" varchar,
  "vente_articles_finis" varchar,
  "stock_mp_produites" varchar,
  "cout_mp_produites" varchar,
  "vente_mp_produites" varchar,
  "uuid" varchar
);
CREATE TABLE IF NOT EXISTS "taux_tvas"(
  "id" integer primary key autoincrement not null,
  "libelle" varchar not null,
  "taux_tva" numeric not null,
  "created_at" datetime,
  "updated_at" datetime,
  "code" varchar not null,
  "description" text,
  "type_tva" varchar check("type_tva" in('standard', 'reduit', 'super_reduit', 'zero', 'exonere')) not null default 'standard',
  "actif" tinyint(1) not null default '1',
  "date_debut" date,
  "date_fin" date,
  "compte_comptable" varchar,
  "notes" text,
  "created_by" integer,
  "updated_by" integer,
  "uuid" varchar,
  "updated_by_uuid" varchar,
  "created_by_uuid" varchar,
  foreign key("created_by") references "users"("id") on delete set null,
  foreign key("updated_by") references "users"("id") on delete set null
);
CREATE INDEX "taux_tvas_actif_type_tva_index" on "taux_tvas"(
  "actif",
  "type_tva"
);
CREATE INDEX "taux_tvas_code_index" on "taux_tvas"("code");
CREATE INDEX "taux_tvas_taux_tva_index" on "taux_tvas"("taux_tva");
CREATE UNIQUE INDEX "taux_tvas_code_unique" on "taux_tvas"("code");
CREATE TABLE IF NOT EXISTS "remises"(
  "id" integer primary key autoincrement not null,
  "libelle" varchar not null,
  "taux_remise" numeric not null,
  "created_at" datetime,
  "updated_at" datetime,
  "code" varchar not null,
  "description" text,
  "type_remise" varchar check("type_remise" in('pourcentage', 'montant_fixe', 'quantite')) not null default 'pourcentage',
  "categorie_client" varchar check("categorie_client" in('particulier', 'professionnel', 'gros_client', 'distributeur', 'tous')) not null default 'tous',
  "actif" tinyint(1) not null default '1',
  "date_debut" date,
  "date_fin" date,
  "montant_minimum" numeric,
  "montant_maximum" numeric,
  "quantite_minimum" integer,
  "quantite_maximum" integer,
  "cumulable" tinyint(1) not null default '0',
  "compte_comptable" varchar,
  "notes" text,
  "created_by" integer,
  "updated_by" integer,
  "uuid" varchar,
  "updated_by_uuid" varchar,
  "created_by_uuid" varchar,
  foreign key("created_by") references "users"("id") on delete set null,
  foreign key("updated_by") references "users"("id") on delete set null
);
CREATE INDEX "remises_code_index" on "remises"("code");
CREATE INDEX "remises_type_remise_index" on "remises"("type_remise");
CREATE INDEX "remises_categorie_client_index" on "remises"("categorie_client");
CREATE INDEX "remises_actif_index" on "remises"("actif");
CREATE INDEX "remises_taux_remise_index" on "remises"("taux_remise");
CREATE UNIQUE INDEX "remises_code_unique" on "remises"("code");
CREATE TABLE IF NOT EXISTS "mode_paiements"(
  "id" integer primary key autoincrement not null,
  "libelle" varchar not null,
  "description" text,
  "actif" tinyint(1) not null default('1'),
  "created_at" datetime,
  "updated_at" datetime,
  "delai_echeance" integer not null default('30'),
  "compte_comptable" varchar,
  "type_comptabilisation" varchar check("type_comptabilisation" in('debit', 'credit')) not null default 'credit',
  "journal_comptable" varchar,
  "securise" tinyint(1) not null default '0',
  "exige_reference" tinyint(1) not null default '0',
  "exige_justificatif" tinyint(1) not null default '0',
  "created_by" integer,
  "updated_by" integer,
  "commission_fixe" numeric not null default '0',
  "commission_pourcentage" numeric not null default '0',
  "frais_fixes" numeric not null default '0',
  "ordre_affichage" integer not null default '0',
  "couleur" varchar,
  "icone" varchar,
  "groupe" varchar,
  "montant_minimum" numeric,
  "montant_maximum" numeric,
  "valide_automatiquement" tinyint(1) not null default '0',
  "banque_associee" varchar,
  "numero_compte" varchar,
  "swift_code" varchar,
  "iban" varchar,
  "parametres_specifiques" text,
  "notes_internes" text,
  "uuid" varchar,
  "updated_by_uuid" varchar,
  "created_by_uuid" varchar,
  "systeme" tinyint(1) not null default '0',
  foreign key("created_by") references "users"("id") on delete set null,
  foreign key("updated_by") references "users"("id") on delete set null
);
CREATE UNIQUE INDEX "mode_paiements_libelle_unique" on "mode_paiements"(
  "libelle"
);
CREATE INDEX "mode_paiements_groupe_index" on "mode_paiements"("groupe");
CREATE INDEX "mode_paiements_securise_index" on "mode_paiements"("securise");
CREATE INDEX "mode_paiements_ordre_affichage_index" on "mode_paiements"(
  "ordre_affichage"
);
CREATE INDEX "mode_paiements_compte_comptable_index" on "mode_paiements"(
  "compte_comptable"
);
CREATE TABLE IF NOT EXISTS "matieres_premieres"(
  "id" integer primary key autoincrement not null,
  "code" varchar not null,
  "nom" varchar not null,
  "description" text,
  "categorie_id" integer not null,
  "unite" varchar not null,
  "seuil_alerte" numeric not null default('0'),
  "prix_achat_moyen" numeric not null default('0'),
  "actif" tinyint(1) not null default('1'),
  "created_at" datetime,
  "updated_at" datetime,
  "stock_actuel" numeric not null default '0',
  "valeur_stock" numeric not null default '0',
  "prix_vente" numeric not null default '0',
  "taux_tva" numeric not null default '0',
  "fournisseur_principal" varchar,
  "code_fournisseur" varchar,
  "delai_livraison" integer not null default '7',
  "emplacement" varchar,
  "conditions_stockage" varchar check("conditions_stockage" in('refrigere', 'congele', 'sec', 'humide', 'ventile', 'obscurite')),
  "compte_comptable" varchar,
  "responsable_id" integer,
  "rotation_stocks" integer not null default '12',
  "consommation_mensuelle" numeric not null default '0',
  "cout_possession" numeric not null default '25',
  "niveau_criticite" varchar check("niveau_criticite" in('faible', 'moyen', 'eleve', 'critique')) not null default 'moyen',
  "uuid" varchar,
  "responsable_uuid" varchar,
  "categorie_uuid" varchar,
  foreign key("categorie_id") references categories_mp("id") on delete set null on update no action,
  foreign key("responsable_id") references "users"("id") on delete set null
);
CREATE UNIQUE INDEX "matieres_premieres_code_unique" on "matieres_premieres"(
  "code"
);
CREATE TABLE IF NOT EXISTS "categorie_marchandises"(
  "id" integer primary key autoincrement not null,
  "code" varchar not null,
  "libelle" varchar not null,
  "description" text,
  "categorie_parente_id" integer,
  "unite_mesure" varchar not null default 'PIECE',
  "taux_tva" numeric not null default '0',
  "compte_comptable" varchar,
  "type_produit" varchar check("type_produit" in('PRODUIT_FINI', 'PRODUIT_SEMI_FINI', 'SOUS_TRAITANCE')) not null default 'PRODUIT_FINI',
  "niveau_criticite" varchar check("niveau_criticite" in('FAIBLE', 'MOYEN', 'ELEVE', 'CRITIQUE')) not null default 'MOYEN',
  "delai_production_jours" integer not null default '1',
  "cout_production_standard" numeric,
  "marge_beneficiaire" numeric not null default '20',
  "actif" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "categorie_parente_uuid" varchar,
  foreign key("categorie_parente_id") references "categorie_marchandises"("id") on delete set null
);
CREATE UNIQUE INDEX "categorie_marchandises_code_unique" on "categorie_marchandises"(
  "code"
);
CREATE TABLE IF NOT EXISTS "marchandises"(
  "id" integer primary key autoincrement not null,
  "code" varchar not null,
  "libelle" varchar not null,
  "description" text,
  "categorie_id" integer not null,
  "unite_mesure" varchar not null,
  "stock_actuel" numeric not null default '0',
  "seuil_alerte" numeric not null default '0',
  "valeur_stock" numeric not null default '0',
  "prix_achat_moyen" numeric not null default '0',
  "prix_vente" numeric not null default '0',
  "taux_tva" numeric not null default '0',
  "fournisseur_principal" varchar,
  "code_fournisseur" varchar,
  "delai_livraison" integer not null default '0',
  "emplacement" varchar,
  "conditions_stockage" text,
  "compte_comptable" varchar,
  "responsable_id" integer,
  "rotation_stocks" numeric not null default '0',
  "consommation_mensuelle" numeric not null default '0',
  "cout_possession" numeric not null default '0',
  "niveau_criticite" varchar check("niveau_criticite" in('FAIBLE', 'MOYEN', 'ELEVE', 'CRITIQUE')) not null default 'MOYEN',
  "delai_production_jours" integer not null default '1',
  "cout_production_standard" numeric not null default '0',
  "marge_beneficiaire" numeric not null default '20',
  "actif" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "responsable_uuid" varchar,
  "categorie_uuid" varchar,
  foreign key("categorie_id") references "categorie_marchandises"("id") on delete restrict,
  foreign key("responsable_id") references "users"("id") on delete set null
);
CREATE INDEX "marchandises_code_libelle_index" on "marchandises"(
  "code",
  "libelle"
);
CREATE INDEX "marchandises_categorie_id_index" on "marchandises"(
  "categorie_id"
);
CREATE INDEX "marchandises_actif_index" on "marchandises"("actif");
CREATE UNIQUE INDEX "marchandises_code_unique" on "marchandises"("code");
CREATE TABLE IF NOT EXISTS "ordre_production_m_p_s"(
  "id" integer primary key autoincrement not null,
  "numero" varchar not null,
  "matiere_premiere_id" integer not null,
  "quantite_a_produire" numeric not null,
  "quantite_produite" numeric not null default '0',
  "date_debut" datetime,
  "date_fin_prevue" datetime not null,
  "date_fin_reelle" datetime,
  "statut" varchar check("statut" in('en_attente', 'en_cours', 'termine', 'annule')) not null default 'en_attente',
  "priorite" varchar check("priorite" in('basse', 'normale', 'haute', 'urgente')) not null default 'normale',
  "instructions" text,
  "observations" text,
  "cout_estime" numeric not null default '0',
  "cout_reel" numeric not null default '0',
  "responsable_id" integer,
  "temps_estime_heures" numeric not null default '0',
  "temps_reel_heures" numeric not null default '0',
  "rendement" numeric not null default '0',
  "qualite" numeric not null default '100',
  "actif" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "uuid" varchar,
  "responsable_uuid" varchar,
  "matiere_premiere_uuid" varchar,
  foreign key("matiere_premiere_id") references "matieres_premieres"("id") on delete cascade,
  foreign key("responsable_id") references "users"("id") on delete set null
);
CREATE INDEX "ordre_production_m_p_s_statut_priorite_index" on "ordre_production_m_p_s"(
  "statut",
  "priorite"
);
CREATE INDEX "ordre_production_m_p_s_date_debut_date_fin_prevue_index" on "ordre_production_m_p_s"(
  "date_debut",
  "date_fin_prevue"
);
CREATE INDEX "ordre_production_m_p_s_matiere_premiere_id_index" on "ordre_production_m_p_s"(
  "matiere_premiere_id"
);
CREATE INDEX "ordre_production_m_p_s_responsable_id_index" on "ordre_production_m_p_s"(
  "responsable_id"
);
CREATE UNIQUE INDEX "ordre_production_m_p_s_numero_unique" on "ordre_production_m_p_s"(
  "numero"
);
CREATE TABLE IF NOT EXISTS "ligne_ordre_production_m_p_s"(
  "id" integer primary key autoincrement not null,
  "ordre_production_m_p_id" integer not null,
  "composant_id" integer not null,
  "composant_type" varchar check("composant_type" in('matiere_premiere', 'marchandise')) not null default 'matiere_premiere',
  "quantite_requise" numeric not null,
  "quantite_consommee" numeric not null default '0',
  "unite" varchar not null,
  "prix_unitaire" numeric not null default '0',
  "cout_total" numeric not null default '0',
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "ordre_production_m_p_uuid" varchar,
  "composant_uuid" varchar,
  foreign key("ordre_production_m_p_id") references "ordre_production_m_p_s"("id") on delete cascade
);
CREATE INDEX "ligne_ordre_production_m_p_s_ordre_production_m_p_id_index" on "ligne_ordre_production_m_p_s"(
  "ordre_production_m_p_id"
);
CREATE INDEX "ligne_ordre_production_m_p_s_composant_id_composant_type_index" on "ligne_ordre_production_m_p_s"(
  "composant_id",
  "composant_type"
);
CREATE TABLE IF NOT EXISTS "matieres_premieres_produites"(
  "id" integer primary key autoincrement not null,
  "numero_production" varchar not null,
  "ordre_production_m_p_id" integer not null,
  "matiere_premiere_id" integer not null,
  "quantite_produite" numeric not null,
  "quantite_prevue" numeric not null,
  "ecart_quantite" numeric not null default '0',
  "rendement" numeric,
  "cout_unitaire" numeric,
  "cout_total" numeric,
  "temps_production_heures" numeric,
  "temps_prevue_heures" numeric,
  "ecart_temps" numeric not null default '0',
  "qualite" numeric,
  "observations" text,
  "problemes_rencontres" text,
  "operateur" varchar,
  "atelier" varchar,
  "machine" varchar,
  "statut_qualite" varchar check("statut_qualite" in('conforme', 'non_conforme', 'a_controler')) not null default 'conforme',
  "notes_qualite" text,
  "date_production" datetime not null,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "uuid" varchar,
  "matiere_premiere_uuid" varchar,
  "ordre_production_m_p_uuid" varchar,
  foreign key("ordre_production_m_p_id") references "ordre_production_m_p_s"("id") on delete cascade,
  foreign key("matiere_premiere_id") references "matieres_premieres"("id")
);
CREATE INDEX "matieres_premieres_produites_ordre_production_m_p_id_index" on "matieres_premieres_produites"(
  "ordre_production_m_p_id"
);
CREATE INDEX "matieres_premieres_produites_matiere_premiere_id_index" on "matieres_premieres_produites"(
  "matiere_premiere_id"
);
CREATE INDEX "matieres_premieres_produites_date_production_index" on "matieres_premieres_produites"(
  "date_production"
);
CREATE INDEX "matieres_premieres_produites_statut_qualite_index" on "matieres_premieres_produites"(
  "statut_qualite"
);
CREATE UNIQUE INDEX "matieres_premieres_produites_numero_production_unique" on "matieres_premieres_produites"(
  "numero_production"
);
CREATE TABLE IF NOT EXISTS "ligne_ordre_production_marchandises"(
  "id" integer primary key autoincrement not null,
  "ordre_production_marchandise_id" integer not null,
  "composant_id" integer not null,
  "composant_type" varchar check("composant_type" in('mp', 'marchandise')) not null,
  "quantite_requise" numeric not null,
  "quantite_consommee" numeric,
  "cout_prevue" numeric not null default '0',
  "cout_reel" numeric,
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "unite" varchar,
  "uuid" varchar,
  "ordre_production_marchandise_uuid" varchar,
  "composant_uuid" varchar,
  foreign key("ordre_production_marchandise_id") references "ordre_production_marchandises"("id") on delete cascade
);
CREATE INDEX "lopm_composant_idx" on "ligne_ordre_production_marchandises"(
  "composant_id",
  "composant_type"
);
CREATE INDEX "lopm_ordre_prod_idx" on "ligne_ordre_production_marchandises"(
  "ordre_production_marchandise_id"
);
CREATE TABLE IF NOT EXISTS "marchandises_produites"(
  "id" integer primary key autoincrement not null,
  "numero" varchar not null,
  "ordre_production_id" integer not null,
  "marchandise_id" integer not null,
  "quantite_prevue" numeric not null,
  "quantite_produite" numeric not null,
  "cout_prevue" numeric not null default '0',
  "cout_reel" numeric not null default '0',
  "cout_total" numeric not null default '0',
  "temps_prevue_heures" numeric not null default '0',
  "temps_reel_heures" numeric not null default '0',
  "qualite_prevue" numeric not null default '100',
  "qualite_reelle" numeric not null default '100',
  "date_production" datetime not null,
  "operateur_id" integer,
  "notes" text,
  "created_by" integer,
  "updated_by" integer,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "uuid" varchar,
  "updated_by_uuid" varchar,
  "created_by_uuid" varchar,
  "operateur_uuid" varchar,
  "marchandise_uuid" varchar,
  "ordre_production_uuid" varchar,
  foreign key("ordre_production_id") references "ordre_production_marchandises"("id") on delete cascade,
  foreign key("marchandise_id") references "marchandises"("id") on delete cascade,
  foreign key("operateur_id") references "users"("id") on delete set null,
  foreign key("created_by") references "users"("id") on delete set null,
  foreign key("updated_by") references "users"("id") on delete set null
);
CREATE INDEX "marchandises_produites_date_production_marchandise_id_index" on "marchandises_produites"(
  "date_production",
  "marchandise_id"
);
CREATE INDEX "marchandises_produites_ordre_production_id_index" on "marchandises_produites"(
  "ordre_production_id"
);
CREATE INDEX "marchandises_produites_operateur_id_index" on "marchandises_produites"(
  "operateur_id"
);
CREATE UNIQUE INDEX "marchandises_produites_numero_unique" on "marchandises_produites"(
  "numero"
);
CREATE TABLE IF NOT EXISTS "ordre_production_marchandises"(
  "id" integer primary key autoincrement not null,
  "numero" varchar not null,
  "marchandise_id" integer not null,
  "quantite_a_produire" numeric not null,
  "quantite_produite" numeric not null default('0'),
  "date_debut" datetime not null,
  "date_fin_prevue" datetime not null,
  "date_debut_reelle" datetime,
  "date_fin_reelle" datetime,
  "cout_prevue" numeric not null default('0'),
  "cout_reel" numeric,
  "cout_total" numeric not null default('0'),
  "temps_prevue_heures" numeric not null default('0'),
  "temps_reel_heures" numeric,
  "qualite_prevue" numeric not null default('100'),
  "qualite_reelle" numeric,
  "statut" varchar check("statut" in('en_attente', 'en_cours', 'termine', 'annule')) not null default 'en_attente',
  "priorite" varchar not null default('normale'),
  "instructions" text,
  "responsable_id" integer,
  "created_by" integer,
  "updated_by" integer,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "observations" text,
  "uuid" varchar,
  "marchandise_uuid" varchar,
  "responsable_uuid" varchar,
  "created_by_uuid" varchar,
  "updated_by_uuid" varchar,
  foreign key("updated_by") references users("id") on delete set null on update no action,
  foreign key("created_by") references users("id") on delete set null on update no action,
  foreign key("responsable_id") references users("id") on delete set null on update no action,
  foreign key("marchandise_id") references marchandises("id") on delete cascade on update no action
);
CREATE INDEX "opm_dates_prevues_idx" on "ordre_production_marchandises"(
  "date_debut",
  "date_fin_prevue"
);
CREATE INDEX "opm_marchandise_idx" on "ordre_production_marchandises"(
  "marchandise_id"
);
CREATE INDEX "opm_responsable_idx" on "ordre_production_marchandises"(
  "responsable_id"
);
CREATE INDEX "opm_statut_priorite_idx" on "ordre_production_marchandises"(
  "statut",
  "priorite"
);
CREATE UNIQUE INDEX "ordre_production_marchandises_numero_unique" on "ordre_production_marchandises"(
  "numero"
);
CREATE TABLE IF NOT EXISTS "vendeurs"(
  "id" integer primary key autoincrement not null,
  "code" varchar not null,
  "nom" varchar not null,
  "prenom" varchar,
  "telephone" varchar,
  "email" varchar,
  "adresse" text,
  "actif" tinyint(1) not null default('1'),
  "created_at" datetime,
  "updated_at" datetime,
  "agence_id" integer,
  "matricule" varchar,
  "date_embauche" date,
  "statut" varchar not null default('actif'),
  "poste" varchar,
  "departement" varchar,
  "superviseur" varchar,
  "telephone_portable" varchar,
  "ville" varchar,
  "pays" varchar not null default('Cameroun'),
  "zone_geographique" varchar,
  "commission_base" numeric not null default('0'),
  "commission_supplementaire" numeric not null default('0'),
  "objectif_mensuel" numeric not null default('0'),
  "objectif_annuel" numeric not null default('0'),
  "chiffre_affaires_actuel" numeric not null default('0'),
  "banque" varchar,
  "numero_compte" varchar,
  "code_banque" varchar,
  "numero_cni" varchar,
  "date_naissance" date,
  "lieu_naissance" varchar,
  "sexe" varchar,
  "notes" text,
  "competences" text,
  "langues_parlees" varchar,
  "vehicule_personnel" tinyint(1) not null default('0'),
  "permis_conduire" varchar,
  "contact_urgence_nom" varchar,
  "contact_urgence_telephone" varchar,
  "contact_urgence_relation" varchar,
  "uuid" varchar,
  "agence_uuid" varchar,
  foreign key("agence_id") references agences("id") on delete set null on update no action
);
CREATE UNIQUE INDEX "vendeurs_code_unique" on "vendeurs"("code");
CREATE TABLE IF NOT EXISTS "transporteurs"(
  "id" integer primary key autoincrement not null,
  "nom" varchar not null,
  "adresse" text,
  "telephone" varchar,
  "email" varchar,
  "contact_principal" varchar,
  "numero_agrement" varchar,
  "actif" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "ville" varchar,
  "pays" varchar,
  "zone_geographique" varchar,
  "zone_couverture" text,
  "type_vehicule" varchar,
  "capacite_charge" numeric not null default '0',
  "immatriculation" varchar,
  "marque_vehicule" varchar,
  "modele_vehicule" varchar,
  "annee_vehicule" integer,
  "tarif_base" numeric not null default '0',
  "tarif_km" numeric not null default '0',
  "tarif_kg" numeric not null default '0',
  "conditions_tarifaires" text,
  "date_agrement" date,
  "date_expiration_agrement" date,
  "autorite_agrement" varchar,
  "conditions_agrement" text,
  "banque" varchar,
  "numero_compte" varchar,
  "code_banque" varchar,
  "titulaire_compte" varchar,
  "notes" text,
  "conditions_particulieres" text,
  "assurance_vehicule" varchar,
  "date_expiration_assurance" date,
  "permis_conduire" varchar,
  "date_expiration_permis" date,
  "contact_urgence_nom" varchar,
  "contact_urgence_telephone" varchar,
  "contact_urgence_relation" varchar,
  "note_satisfaction" integer not null default '0',
  "nombre_evaluations" integer not null default '0',
  "taux_ponctualite" numeric not null default '0',
  "taux_reussite" numeric not null default '0',
  "horaires_disponibilite" text,
  "disponible_weekend" tinyint(1) not null default '0',
  "disponible_jours_feries" tinyint(1) not null default '0',
  "zones_exclues" text,
  "derniere_activite" datetime,
  "derniere_livraison" varchar,
  "chiffre_affaires_total" numeric not null default '0',
  "nombre_livraisons_total" integer not null default '0',
  "uuid" varchar,
  "frais_expedition_actif" tinyint(1) not null default '0'
);
CREATE TABLE IF NOT EXISTS "types_avoir"(
  "id" integer primary key autoincrement not null,
  "code" varchar not null,
  "libelle" varchar not null,
  "description" text,
  "categorie" varchar check("categorie" in('retour_produit', 'erreur_facturation', 'remise_commerciale', 'erreur_prix', 'autre')) not null default 'autre',
  "actif" tinyint(1) not null default '1',
  "exige_justificatif" tinyint(1) not null default '0',
  "exige_autorisation" tinyint(1) not null default '0',
  "delai_maximum_jours" integer,
  "montant_minimum" numeric,
  "montant_maximum" numeric,
  "compte_comptable" varchar,
  "journal_comptable" varchar,
  "ordre_affichage" integer not null default '0',
  "couleur" varchar,
  "icone" varchar,
  "parametres_specifiques" text,
  "notes_internes" text,
  "created_by" integer,
  "updated_by" integer,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "updated_by_uuid" varchar,
  "created_by_uuid" varchar,
  foreign key("created_by") references "users"("id") on delete set null,
  foreign key("updated_by") references "users"("id") on delete set null
);
CREATE INDEX "types_avoir_categorie_index" on "types_avoir"("categorie");
CREATE INDEX "types_avoir_actif_index" on "types_avoir"("actif");
CREATE INDEX "types_avoir_ordre_affichage_index" on "types_avoir"(
  "ordre_affichage"
);
CREATE INDEX "types_avoir_code_index" on "types_avoir"("code");
CREATE UNIQUE INDEX "types_avoir_code_unique" on "types_avoir"("code");
CREATE TABLE IF NOT EXISTS "parametres_comptables_gescom"(
  "id" integer primary key autoincrement not null,
  "compte_ventes" varchar not null default '7070',
  "compte_tva_collectee" varchar not null default '4457',
  "compte_clients" varchar not null default '411',
  "compte_remises" varchar not null default '7090',
  "compte_banque" varchar not null default '521',
  "validation_automatique" tinyint(1) not null default '1',
  "controle_equilibre" tinyint(1) not null default '1',
  "controle_comptes" tinyint(1) not null default '1',
  "controle_dates" tinyint(1) not null default '1',
  "prefixe_ecritures" varchar not null default 'EC',
  "format_numero" varchar check("format_numero" in('YYYY-NNNN', 'MM-YYYY-NNNN', 'JJ-MM-YYYY-NNNN')) not null default 'YYYY-NNNN',
  "prochain_numero" integer not null default '1',
  "devise" varchar check("devise" in('XAF', 'EUR', 'USD')) not null default 'XAF',
  "format_montant" varchar check("format_montant" in('standard', 'decimal', 'entier')) not null default 'standard',
  "ecritures_par_page" integer not null default '25',
  "confirmation_suppression" tinyint(1) not null default '1',
  "log_modifications" tinyint(1) not null default '1',
  "backup_automatique" tinyint(1) not null default '0',
  "niveau_acces" varchar check("niveau_acces" in('lecture', 'modification', 'validation', 'administration')) not null default 'modification',
  "format_export" varchar check("format_export" in('pdf', 'excel', 'csv', 'txt')) not null default 'pdf',
  "export_avec_totaux" tinyint(1) not null default '1',
  "export_avec_filtres" tinyint(1) not null default '1',
  "actif" tinyint(1) not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar
);
CREATE INDEX "parametres_comptables_gescom_actif_index" on "parametres_comptables_gescom"(
  "actif"
);
CREATE INDEX "parametres_comptables_gescom_devise_index" on "parametres_comptables_gescom"(
  "devise"
);
CREATE INDEX "parametres_comptables_gescom_format_numero_index" on "parametres_comptables_gescom"(
  "format_numero"
);
CREATE INDEX "parametres_comptables_mp_created_by_index" on "parametres_comptables_mp"(
  "created_by"
);
CREATE INDEX "parametres_comptables_mp_updated_by_index" on "parametres_comptables_mp"(
  "updated_by"
);
CREATE TABLE IF NOT EXISTS "stock_production"(
  "id" integer primary key autoincrement not null,
  "article_id" integer not null,
  "entrepot_id" integer not null,
  "emplacement" varchar,
  "quantite_disponible" numeric not null default '0',
  "quantite_reservee" numeric not null default '0',
  "quantite_en_transit" numeric not null default '0',
  "quantite_totale" numeric not null default '0',
  "seuil_alerte" numeric not null default '0',
  "cout_moyen_unitaire" numeric not null default '0',
  "valeur_stock" numeric not null default '0',
  "date_derniere_entree" date,
  "date_derniere_sortie" date,
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "entrepot_uuid" varchar,
  "article_uuid" varchar,
  foreign key("article_id") references "articles"("id") on delete cascade,
  foreign key("entrepot_id") references "agences"("id") on delete cascade
);
CREATE UNIQUE INDEX "stock_production_article_id_entrepot_id_emplacement_unique" on "stock_production"(
  "article_id",
  "entrepot_id",
  "emplacement"
);
CREATE TABLE IF NOT EXISTS "ecritures_comptables_production"(
  "id" integer primary key autoincrement not null,
  "numero" varchar not null,
  "date_ecriture" date not null,
  "libelle" varchar not null,
  "type" varchar check("type" in('consommation_mp', 'production_fini', 'charges_production', 'variation_stock', 'cout_production')) not null default 'consommation_mp',
  "montant_debit" numeric not null default '0',
  "montant_credit" numeric not null default '0',
  "statut" varchar check("statut" in('brouillon', 'valide', 'comptabilise')) not null default 'brouillon',
  "reference" varchar,
  "description" text,
  "compte_debit_id" integer,
  "compte_credit_id" integer,
  "journal_id" integer,
  "piece_comptable_id" integer,
  "utilisateur_id" integer,
  "date_validation" datetime,
  "date_comptabilisation" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "uuid" varchar,
  "utilisateur_uuid" varchar,
  "piece_comptable_uuid" varchar,
  "journal_uuid" varchar,
  "compte_credit_uuid" varchar,
  "compte_debit_uuid" varchar,
  foreign key("compte_debit_id") references "comptes"("id") on delete set null,
  foreign key("compte_credit_id") references "comptes"("id") on delete set null,
  foreign key("journal_id") references "journaux"("id") on delete set null,
  foreign key("piece_comptable_id") references "pieces_comptables"("id") on delete set null,
  foreign key("utilisateur_id") references "users"("id") on delete set null
);
CREATE UNIQUE INDEX "ecritures_comptables_production_numero_unique" on "ecritures_comptables_production"(
  "numero"
);
CREATE TABLE IF NOT EXISTS "parametres_comptables_gespro"(
  "id" integer primary key autoincrement not null,
  "cle" varchar not null,
  "valeur" varchar not null,
  "description" varchar,
  "categorie" varchar not null default 'general',
  "actif" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar
);
CREATE UNIQUE INDEX "parametres_comptables_gespro_cle_unique" on "parametres_comptables_gespro"(
  "cle"
);
CREATE TABLE IF NOT EXISTS "composants_ordre_production"(
  "id" integer primary key autoincrement not null,
  "ordre_production_id" integer not null,
  "article_id" integer not null,
  "quantite_requise" numeric not null,
  "quantite_consommee" numeric not null default '0',
  "cout_unitaire" numeric not null default '0',
  "cout_total" numeric not null default '0',
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "article_uuid" varchar,
  "ordre_production_uuid" varchar,
  foreign key("ordre_production_id") references "ordres_production"("id") on delete cascade,
  foreign key("article_id") references "articles"("id") on delete cascade
);
CREATE UNIQUE INDEX "cop_ordre_article_unique" on "composants_ordre_production"(
  "ordre_production_id",
  "article_id"
);
CREATE TABLE IF NOT EXISTS "composants_production"(
  "id" integer primary key autoincrement not null,
  "production_id" integer not null,
  "article_id" integer not null,
  "quantite_consommee" numeric not null,
  "cout_unitaire" numeric not null default '0',
  "cout_total" numeric not null default '0',
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "article_uuid" varchar,
  "production_uuid" varchar,
  foreign key("production_id") references "productions"("id") on delete cascade,
  foreign key("article_id") references "articles"("id") on delete cascade
);
CREATE UNIQUE INDEX "composants_production_production_id_article_id_unique" on "composants_production"(
  "production_id",
  "article_id"
);
CREATE TABLE IF NOT EXISTS "mouvements_stock_production"(
  "id" integer primary key autoincrement not null,
  "article_id" integer not null,
  "entrepot_id" integer not null,
  "emplacement" varchar,
  "type_mouvement" varchar check("type_mouvement" in('entree', 'sortie', 'transfert', 'ajustement')) not null default 'entree',
  "quantite" numeric not null,
  "quantite_avant" numeric not null,
  "quantite_apres" numeric not null,
  "cout_unitaire" numeric not null default '0',
  "valeur_mouvement" numeric not null default '0',
  "reference" varchar,
  "motif" varchar,
  "description" text,
  "utilisateur_id" integer,
  "date_mouvement" datetime not null,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "utilisateur_uuid" varchar,
  "entrepot_uuid" varchar,
  "article_uuid" varchar,
  foreign key("article_id") references "articles"("id") on delete cascade,
  foreign key("entrepot_id") references "agences"("id") on delete cascade,
  foreign key("utilisateur_id") references "users"("id") on delete set null
);
CREATE TABLE IF NOT EXISTS "parametre_comptable_stocks"(
  "id" integer primary key autoincrement not null,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar
);
CREATE TABLE IF NOT EXISTS "ordres_production"(
  "id" integer primary key autoincrement not null,
  "numero_ordre" varchar not null,
  "article_produit_id" integer not null,
  "quantite_a_produire" numeric not null,
  "date_debut" date not null,
  "date_fin_prevue" date,
  "statut" varchar not null default('en_attente'),
  "priorite" varchar not null default('normale'),
  "instructions" text,
  "observations" text,
  "created_at" datetime,
  "updated_at" datetime,
  "date_debut_reelle" datetime,
  "date_fin_reelle" datetime,
  "quantite_produite" numeric not null default '0',
  "description" text,
  "cout_matieres" numeric not null default '0',
  "cout_main_oeuvre" numeric not null default '0',
  "cout_total_estime" numeric not null default '0',
  "responsable_id" integer,
  "deleted_at" datetime,
  "uuid" varchar,
  "responsable_uuid" varchar,
  "article_produit_uuid" varchar,
  foreign key("article_produit_id") references articles("id") on delete restrict on update no action,
  foreign key("responsable_id") references "users"("id") on delete set null
);
CREATE UNIQUE INDEX "ordres_production_numero_unique" on "ordres_production"(
  "numero_ordre"
);
CREATE INDEX "ordres_production_statut_priorite_index" on "ordres_production"(
  "statut",
  "priorite"
);
CREATE INDEX "ordres_production_date_debut_date_fin_prevue_index" on "ordres_production"(
  "date_debut",
  "date_fin_prevue"
);
CREATE INDEX "ordres_production_article_produit_id_index" on "ordres_production"(
  "article_produit_id"
);
CREATE INDEX "ordres_production_responsable_id_index" on "ordres_production"(
  "responsable_id"
);
CREATE TABLE IF NOT EXISTS "productions"(
  "id" integer primary key autoincrement not null,
  "numero" varchar not null,
  "ordre_production_id" integer,
  "article_id" integer not null,
  "quantite_produite" numeric not null,
  "quantite_conforme" numeric not null default('0'),
  "quantite_defectueuse" numeric not null default('0'),
  "date_production" date not null,
  "heure_debut" time,
  "heure_fin" time,
  "cout_materiaux" numeric not null default('0'),
  "cout_main_oeuvre" numeric not null default('0'),
  "cout_indirect" numeric not null default('0'),
  "cout_total" numeric not null default('0'),
  "cout_unitaire" numeric not null default('0'),
  "statut" varchar not null default('en_cours'),
  "observations_qualite" text,
  "entrepot_id" integer,
  "emplacement" varchar,
  "responsable_id" integer,
  "notes" text,
  "valide" tinyint(1) not null default('0'),
  "date_validation" datetime,
  "valide_par" integer,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "stock_actuel" numeric not null default '0',
  "uuid" varchar,
  "ordre_production_uuid" varchar,
  "article_uuid" varchar,
  "responsable_uuid" varchar,
  "valide_par_uuid" varchar,
  "entrepot_uuid" varchar,
  foreign key("valide_par") references users("id") on delete set null on update no action,
  foreign key("responsable_id") references users("id") on delete set null on update no action,
  foreign key("article_id") references articles("id") on delete cascade on update no action,
  foreign key("ordre_production_id") references ordres_production("id") on delete set null on update no action
);
CREATE UNIQUE INDEX "productions_numero_unique" on "productions"("numero");
CREATE TABLE IF NOT EXISTS "ecriture_comptable_productions"(
  "id" integer primary key autoincrement not null,
  "numero_ecriture" varchar not null,
  "date_ecriture" date not null,
  "libelle" varchar not null,
  "description" text,
  "matiere_premiere_produite_id" integer,
  "ordre_production_m_p_id" integer,
  "compte_debit" varchar not null,
  "compte_credit" varchar not null,
  "montant_debit" numeric not null,
  "montant_credit" numeric not null,
  "montant_ht" numeric not null,
  "montant_tva" numeric not null default('0'),
  "montant_ttc" numeric not null,
  "type_ecriture" varchar not null,
  "statut" varchar not null default('brouillon'),
  "piece_jointe" varchar,
  "notes" text,
  "responsable_id" integer,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "type_production" varchar not null default('mp'),
  "marchandise_produite_id" integer,
  "ordre_production_id" integer,
  "uuid" varchar,
  "ordre_production_uuid" varchar,
  "marchandise_produite_uuid" varchar,
  "matiere_premiere_produite_uuid" varchar,
  "ordre_production_m_p_uuid" varchar,
  "responsable_uuid" varchar,
  foreign key("responsable_id") references users("id") on delete set null on update no action,
  foreign key("ordre_production_m_p_id") references ordre_production_m_p_s("id") on delete cascade on update no action,
  foreign key("matiere_premiere_produite_id") references matieres_premieres_produites("id") on delete cascade on update no action,
  foreign key("marchandise_produite_id") references marchandises_produites("id") on delete cascade on update no action,
  foreign key("ordre_production_id") references "ordres_production"("id") on delete cascade
);
CREATE INDEX "ecp_comptes_idx" on "ecriture_comptable_productions"(
  "compte_debit",
  "compte_credit"
);
CREATE INDEX "ecp_date_type_idx" on "ecriture_comptable_productions"(
  "date_ecriture",
  "type_ecriture"
);
CREATE INDEX "ecp_mp_produite_idx" on "ecriture_comptable_productions"(
  "matiere_premiere_produite_id"
);
CREATE INDEX "ecp_ordre_prod_idx" on "ecriture_comptable_productions"(
  "ordre_production_m_p_id"
);
CREATE INDEX "ecp_statut_idx" on "ecriture_comptable_productions"("statut");
CREATE INDEX "ecp_type_prod_date_idx" on "ecriture_comptable_productions"(
  "type_production",
  "date_ecriture"
);
CREATE UNIQUE INDEX "ecriture_comptable_productions_numero_ecriture_unique" on "ecriture_comptable_productions"(
  "numero_ecriture"
);
CREATE TABLE IF NOT EXISTS "lignes_entree_stock"(
  "id" integer primary key autoincrement not null,
  "entree_stock_id" integer not null,
  "article_id" integer not null,
  "categorie_id" integer,
  "quantite" numeric not null,
  "unite" varchar not null,
  "prix_achat" numeric,
  "montant_total_ht" numeric,
  "date_peremption" date,
  "created_at" datetime,
  "updated_at" datetime,
  "entrepot_id" integer,
  "production_id" integer,
  "type_saisie" varchar,
  "multiplicateur" numeric,
  "conditionnement" varchar,
  "uuid" varchar,
  "production_uuid" varchar,
  "entrepot_uuid" varchar,
  "entree_stock_uuid" varchar,
  "article_uuid" varchar,
  "categorie_uuid" varchar,
  foreign key("categorie_id") references categorie_articles("id") on delete set null on update no action,
  foreign key("article_id") references articles("id") on delete restrict on update no action,
  foreign key("entree_stock_id") references entrees_stock("id") on delete cascade on update no action,
  foreign key("categorie_id") references categorie_articles("id") on delete set null on update no action,
  foreign key("article_id") references articles("id") on delete restrict on update no action,
  foreign key("entree_stock_id") references entrees_stock("id") on delete cascade on update no action,
  foreign key("entrepot_id") references agences("id") on delete set null on update no action,
  foreign key("production_id") references "productions"("id") on delete set null
);
CREATE TABLE IF NOT EXISTS "ligne_facture_vente_directs"(
  "id" integer primary key autoincrement not null,
  "facture_vente_direct_id" integer not null,
  "article_id" integer,
  "quantite" numeric not null,
  "prix_vente_ht" numeric not null,
  "remise" numeric not null default('0'),
  "tva" numeric not null default('0'),
  "total_ligne_ht" numeric not null default('0'),
  "total_ligne_ttc" numeric not null default('0'),
  "created_at" datetime,
  "updated_at" datetime,
  "designation" varchar,
  "montant_ht" numeric not null default('0'),
  "montant_tva" numeric not null default('0'),
  "montant_ttc" numeric not null default('0'),
  "unite" varchar,
  "type_unite" varchar not null default 'pack',
  "type_prix_saisi" varchar not null default 'pack',
  "prix_pour" varchar,
  "multiplicateur" numeric not null default '1',
  "uuid" varchar,
  "article_uuid" varchar,
  "facture_vente_direct_uuid" varchar,
  foreign key("facture_vente_direct_id") references facture_vente_directs("id") on delete cascade on update no action,
  foreign key("article_id") references "articles"("id") on delete set null
);
CREATE TABLE IF NOT EXISTS "alertes_creances"(
  "id" integer primary key autoincrement not null,
  "creance_id" integer not null,
  "type_alerte" varchar check("type_alerte" in('rappel', 'relance', 'mise_en_demeure', 'recouvrement')) not null,
  "date_alerte" date not null,
  "date_echeance" date not null,
  "montant_du" numeric not null,
  "jours_retard" integer not null default '0',
  "statut_alerte" varchar check("statut_alerte" in('envoyee', 'lue', 'traitee')) not null default 'envoyee',
  "mode_envoi" varchar check("mode_envoi" in('email', 'sms', 'courrier', 'telephone')) not null,
  "contenu_message" text,
  "reponse_client" text,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "creance_uuid" varchar,
  foreign key("creance_id") references "facture_vente_directs"("id") on delete cascade
);
CREATE INDEX "alertes_creances_creance_id_index" on "alertes_creances"(
  "creance_id"
);
CREATE INDEX "alertes_creances_type_alerte_index" on "alertes_creances"(
  "type_alerte"
);
CREATE INDEX "alertes_creances_date_alerte_index" on "alertes_creances"(
  "date_alerte"
);
CREATE INDEX "alertes_creances_statut_alerte_index" on "alertes_creances"(
  "statut_alerte"
);
CREATE TABLE IF NOT EXISTS "comptes_comptables_tresorerie"(
  "id" integer primary key autoincrement not null,
  "code_comptable" varchar not null,
  "libelle_comptable" varchar not null,
  "type_tresorerie" varchar check("type_tresorerie" in('banque', 'caisse', 'electronique', 'cheque', 'virement', 'autre')) not null,
  "classe_comptable" varchar not null,
  "devise" varchar,
  "description" text,
  "actif" tinyint(1) not null default '1',
  "ordre_affichage" integer not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "uuid" varchar
);
CREATE INDEX "comptes_comptables_tresorerie_type_tresorerie_actif_index" on "comptes_comptables_tresorerie"(
  "type_tresorerie",
  "actif"
);
CREATE INDEX "comptes_comptables_tresorerie_classe_comptable_index" on "comptes_comptables_tresorerie"(
  "classe_comptable"
);
CREATE INDEX "comptes_comptables_tresorerie_devise_index" on "comptes_comptables_tresorerie"(
  "devise"
);
CREATE UNIQUE INDEX "comptes_comptables_tresorerie_code_comptable_unique" on "comptes_comptables_tresorerie"(
  "code_comptable"
);
CREATE TABLE IF NOT EXISTS "villes"(
  "id" integer primary key autoincrement not null,
  "code" varchar not null,
  "nom" varchar not null,
  "pays" varchar,
  "code_postal" varchar,
  "zone_horaire" varchar,
  "langues_officielles" text,
  "monnaie" varchar,
  "created_by" integer,
  "updated_by" integer,
  "notes" text,
  "description" text,
  "site_web" varchar,
  "email_contact" varchar,
  "telephone_contact" varchar,
  "adresse_contact" text,
  "zone_livraison" tinyint(1) not null default '1',
  "transporteur_principal" varchar,
  "conditions_livraison" text,
  "restrictions_livraison" text,
  "horaires_livraison" text,
  "actif" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "updated_by_uuid" varchar,
  "created_by_uuid" varchar,
  foreign key("created_by") references "users"("id") on delete set null,
  foreign key("updated_by") references "users"("id") on delete set null
);
CREATE INDEX "villes_nom_pays_idx" on "villes"("nom", "pays");
CREATE INDEX "villes_actif_idx" on "villes"("actif");
CREATE INDEX "villes_zone_livraison_idx" on "villes"("zone_livraison");
CREATE UNIQUE INDEX "villes_code_unique" on "villes"("code");
CREATE TABLE IF NOT EXISTS "agences"(
  "id" integer primary key autoincrement not null,
  "identifiant" varchar not null,
  "libelle" varchar not null,
  "ville" varchar not null,
  "localisation" varchar not null,
  "depot" varchar not null,
  "tel_1" varchar not null,
  "tel_2" varchar,
  "fax" varchar,
  "responsable" varchar not null,
  "blocage_prix" integer not null default('0'),
  "created_at" datetime,
  "updated_at" datetime,
  "pays" varchar not null default('Côte d''Ivoire'),
  "code_postal" varchar,
  "region" varchar,
  "quartier" varchar,
  "email" varchar,
  "site_web" varchar,
  "contact_urgence" varchar,
  "tel_urgence" varchar,
  "code_comptable" varchar,
  "compte_bancaire" varchar,
  "banque" varchar,
  "swift_code" varchar,
  "iban" varchar,
  "numero_contribuable" varchar,
  "registre_commerce" varchar,
  "numero_cnss" varchar,
  "type_agence" varchar not null default('agence'),
  "statut" varchar not null default('active'),
  "date_ouverture" date,
  "date_fermeture" date,
  "capacite_stockage" integer,
  "capacite_vente" integer,
  "nombre_employes" integer,
  "horaires_ouverture" varchar,
  "jours_fermeture" varchar,
  "systeme_securite" tinyint(1) not null default('0'),
  "camera_surveillance" tinyint(1) not null default('0'),
  "garde_securite" tinyint(1) not null default('0'),
  "zone_livraison" tinyint(1) not null default('1'),
  "zone_couverture" varchar,
  "rayon_livraison" numeric,
  "notes_maintenance" text,
  "equipements" text,
  "commentaires" text,
  "created_by" varchar,
  "updated_by" varchar,
  "last_activity" datetime,
  "ville_id" integer,
  "uuid" varchar,
  "ville_uuid" varchar,
  foreign key("ville_id") references "villes"("id") on delete set null
);
CREATE INDEX "agences_ville_id_index" on "agences"("ville_id");
CREATE TABLE IF NOT EXISTS "caissiers"(
  "id" integer primary key autoincrement not null,
  "nom" varchar not null,
  "prenom" varchar not null,
  "email" varchar,
  "telephone" varchar,
  "matricule" varchar,
  "agence_id" integer not null,
  "statut" varchar check("statut" in('actif', 'inactif', 'suspendu')) not null default 'actif',
  "role" varchar check("role" in('caissier', 'superviseur', 'chef_caisse')) not null default 'caissier',
  "limite_journaliere" numeric not null default '0',
  "date_affectation" date not null,
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "agence_uuid" varchar,
  foreign key("agence_id") references "agences"("id") on delete cascade
);
CREATE INDEX "caissiers_statut_agence_id_index" on "caissiers"(
  "statut",
  "agence_id"
);
CREATE INDEX "caissiers_date_affectation_index" on "caissiers"(
  "date_affectation"
);
CREATE UNIQUE INDEX "caissiers_email_unique" on "caissiers"("email");
CREATE UNIQUE INDEX "caissiers_matricule_unique" on "caissiers"("matricule");
CREATE TABLE IF NOT EXISTS "caisses"(
  "id" integer primary key autoincrement not null,
  "agence_id" integer not null,
  "caissier_id" integer,
  "nom_caisse" varchar not null,
  "solde_initial" numeric not null default '0',
  "solde_actuel" numeric not null default '0',
  "statut" varchar check("statut" in('active', 'inactive', 'maintenance')) not null default 'active',
  "type" varchar check("type" in('principale', 'secondaire', 'mobile')) not null default 'principale',
  "description" text,
  "limite_journaliere" numeric,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "caissier_uuid" varchar,
  "agence_uuid" varchar,
  foreign key("agence_id") references "agences"("id") on delete cascade,
  foreign key("caissier_id") references "caissiers"("id") on delete set null
);
CREATE INDEX "caisses_agence_id_statut_index" on "caisses"(
  "agence_id",
  "statut"
);
CREATE INDEX "caisses_caissier_id_index" on "caisses"("caissier_id");
CREATE TABLE IF NOT EXISTS "users"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "email" varchar,
  "email_verified_at" datetime,
  "password" varchar not null,
  "remember_token" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  "authenticatable_type" varchar,
  "authenticatable_id" integer,
  "role" varchar,
  "uuid" varchar,
  "authenticatable_uuid" varchar
);
CREATE UNIQUE INDEX "users_email_unique" on "users"("email");
CREATE INDEX "users_authenticatable_type_authenticatable_id_index" on "users"(
  "authenticatable_type",
  "authenticatable_id"
);
CREATE TABLE IF NOT EXISTS "categorie_articles"(
  id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
  code VARCHAR NOT NULL UNIQUE,
  libelle VARCHAR,
  description TEXT,
  categorie_parente_id INTEGER,
  conditionnement VARCHAR,
  compte_comptable VARCHAR,
  taux_tva REAL,
  actif BOOLEAN DEFAULT 1 NOT NULL,
  type_element VARCHAR,
  categorie_mp_id INTEGER,
  categorie_marchandise_id INTEGER,
  source_sync VARCHAR,
  last_sync_at DATETIME,
  responsable_id INTEGER,
  seuil_alerte NUMERIC,
  stock_maximum NUMERIC,
  conditions_stockage VARCHAR,
  duree_conservation INTEGER,
  tags TEXT,
  notes_internes TEXT,
  synchronisation_erp BOOLEAN,
  niveau_hierarchique INTEGER,
  type_produit VARCHAR,
  niveau_criticite VARCHAR,
  delai_production_jours INTEGER,
  cout_production_standard NUMERIC,
  marge_beneficiaire NUMERIC,
  created_at DATETIME,
  updated_at DATETIME
  ,
  created_by INTEGER NULL,
  updated_by INTEGER NULL,
  "uuid" varchar,
  "responsable_uuid" varchar,
  "categorie_marchandise_uuid" varchar,
  "categorie_mp_uuid" varchar,
  "categorie_parente_uuid" varchar
);
CREATE TABLE IF NOT EXISTS "ligne_factures"(
  "id" integer primary key autoincrement not null,
  "facture_id" integer not null,
  "article_id" integer,
  "nom" varchar not null,
  "description" text,
  "quantite" numeric not null,
  "unite" varchar,
  "prix_vente_ht" numeric not null,
  "remise" numeric not null default '0',
  "taux_tva" numeric not null default '0',
  "total_ligne_ht" numeric not null default '0',
  "total_ligne_ttc" numeric not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "type_unite" varchar not null default 'pack',
  "multiplicateur" numeric not null default '1',
  "uuid" varchar,
  "article_uuid" varchar,
  "facture_uuid" varchar,
  foreign key("facture_id") references "factures"("id") on delete cascade,
  foreign key("article_id") references "articles"("id") on delete set null
);
CREATE TABLE IF NOT EXISTS "ligne_proformas"(
  "id" integer primary key autoincrement not null,
  "proforma_id" integer not null,
  "article_id" integer,
  "nom" varchar not null,
  "description" text,
  "quantite" numeric not null,
  "unite" varchar,
  "prix_vente_ht" numeric not null,
  "remise" numeric not null default '0',
  "taux_tva" numeric not null default '0',
  "total_ligne_ht" numeric not null default '0',
  "total_ligne_ttc" numeric not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "type_unite" varchar not null default 'pack',
  "multiplicateur" numeric not null default '1',
  "uuid" varchar,
  "article_uuid" varchar,
  "proforma_uuid" varchar,
  foreign key("proforma_id") references "proformas"("id") on delete cascade,
  foreign key("article_id") references "articles"("id") on delete set null
);
CREATE TABLE IF NOT EXISTS "ligne_bons_commande"(
  "id" integer primary key autoincrement not null,
  "bon_commande_id" integer not null,
  "article_id" integer,
  "nom" varchar not null,
  "description" text,
  "quantite" numeric not null,
  "unite" varchar,
  "prix_vente_ht" numeric not null,
  "remise" numeric not null default '0',
  "taux_tva" numeric not null default '0',
  "total_ligne_ht" numeric not null default '0',
  "total_ligne_ttc" numeric not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "type_unite" varchar not null default 'piece',
  "prix_pour" varchar,
  "multiplicateur" numeric not null default '1',
  "uuid" varchar,
  "article_uuid" varchar,
  "bon_commande_uuid" varchar,
  foreign key("bon_commande_id") references "bons_commande"("id") on delete cascade,
  foreign key("article_id") references "articles"("id") on delete set null
);
CREATE TABLE IF NOT EXISTS "conversions_bordereau_factures"(
  "id" integer primary key autoincrement not null,
  "bordereau_id" integer not null,
  "facture_id" integer not null,
  "vendeur_id" integer,
  "mode_paiement_id" integer,
  "agence_id" integer,
  "date_conversion" date not null,
  "date_facture" date not null,
  "date_echeance" date not null,
  "montant_ht" numeric not null default('0'),
  "montant_tva" numeric not null default('0'),
  "montant_ttc" numeric not null default('0'),
  "remise" numeric not null default('0'),
  "conditions_paiement" text,
  "observations" text,
  "statut" varchar not null default('validee'),
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "facture_uuid" varchar,
  "bordereau_uuid" varchar,
  "vendeur_uuid" varchar,
  "mode_paiement_uuid" varchar,
  "agence_uuid" varchar,
  foreign key("agence_id") references agences("id") on delete set null on update no action,
  foreign key("mode_paiement_id") references mode_paiements("id") on delete set null on update no action,
  foreign key("vendeur_id") references vendeurs("id") on delete set null on update no action,
  foreign key("bordereau_id") references bordereaux_livraison("id") on delete cascade on update no action,
  foreign key("facture_id") references "factures"("id") on delete cascade
);
CREATE INDEX "conversions_bordereau_factures_bordereau_id_facture_id_index" on "conversions_bordereau_factures"(
  "bordereau_id",
  "facture_id"
);
CREATE INDEX "conversions_bordereau_factures_date_conversion_index" on "conversions_bordereau_factures"(
  "date_conversion"
);
CREATE INDEX "conversions_bordereau_factures_statut_index" on "conversions_bordereau_factures"(
  "statut"
);
CREATE TABLE IF NOT EXISTS "commerciaux"(
  "id" integer primary key autoincrement not null,
  "code" varchar,
  "nom" varchar not null,
  "created_at" datetime,
  "updated_at" datetime,
  "prenom" varchar,
  "email" varchar,
  "telephone" varchar,
  "telephone_portable" varchar,
  "matricule" varchar,
  "date_embauche" date,
  "statut" varchar,
  "poste" varchar,
  "departement" varchar,
  "superviseur" varchar,
  "adresse" text,
  "ville" varchar,
  "pays" varchar,
  "zone_geographique" varchar,
  "commission_base" numeric,
  "commission_supplementaire" numeric,
  "objectif_mensuel" numeric,
  "objectif_annuel" numeric,
  "chiffre_affaires_actuel" numeric,
  "banque" varchar,
  "numero_compte" varchar,
  "code_banque" varchar,
  "numero_cni" varchar,
  "date_naissance" date,
  "lieu_naissance" varchar,
  "sexe" varchar,
  "notes" text,
  "competences" text,
  "langues_parlees" varchar,
  "vehicule_personnel" tinyint(1),
  "permis_conduire" varchar,
  "contact_urgence_nom" varchar,
  "contact_urgence_telephone" varchar,
  "contact_urgence_relation" varchar,
  "uuid" varchar
);
CREATE UNIQUE INDEX "commerciaux_code_unique" on "commerciaux"("code");
CREATE TABLE IF NOT EXISTS "inventaires"(
  "id" integer primary key autoincrement not null,
  "numero" varchar not null,
  "date_inventaire" date not null,
  "entrepot_id" integer,
  "total_articles" integer not null default '0',
  "articles_comptes" integer not null default '0',
  "articles_avec_ecarts" integer not null default '0',
  "total_ecarts" numeric not null default '0',
  "valeur_ecarts" numeric not null default '0',
  "entrees_creees" integer not null default '0',
  "sorties_creees" integer not null default '0',
  "statut" varchar not null default 'en_cours',
  "valide_par" integer,
  "date_validation" datetime,
  "commentaire" text,
  "created_by" integer,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "created_by_uuid" varchar,
  "valide_par_uuid" varchar,
  "entrepot_uuid" varchar,
  "annule_par" integer,
  "annule_par_uuid" varchar,
  "date_annulation" datetime,
  foreign key("entrepot_id") references "agences"("id") on delete set null,
  foreign key("valide_par") references "users"("id") on delete set null,
  foreign key("created_by") references "users"("id") on delete set null
);
CREATE UNIQUE INDEX "inventaires_numero_unique" on "inventaires"("numero");
CREATE TABLE IF NOT EXISTS "ligne_inventaires"(
  "id" integer primary key autoincrement not null,
  "inventaire_id" integer not null,
  "article_id" integer not null,
  "entrepot_id" integer,
  "stock_theorique" numeric not null default '0',
  "stock_reel" numeric,
  "ecart" numeric not null default '0',
  "prix_unitaire" numeric not null default '0',
  "valeur_ecart" numeric not null default '0',
  "unite" varchar,
  "conforme" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "entrepot_uuid" varchar,
  "article_uuid" varchar,
  "inventaire_uuid" varchar,
  "justifie" tinyint(1) not null default '0',
  "justification" text,
  "justifie_par" integer,
  "justifie_par_uuid" varchar,
  "date_justification" datetime,
  "entree_stock_id" integer,
  "sortie_stock_id" integer,
  foreign key("inventaire_id") references "inventaires"("id") on delete cascade,
  foreign key("article_id") references "articles"("id") on delete cascade,
  foreign key("entrepot_id") references "agences"("id") on delete set null
);
CREATE TABLE IF NOT EXISTS "entrees_stock"(
  "id" integer primary key autoincrement not null,
  "numero" varchar not null,
  "date_entree" date not null,
  "motif" varchar not null,
  "document_source" varchar,
  "entrepot_id" integer not null,
  "commentaire" text,
  "created_at" datetime,
  "updated_at" datetime,
  "fournisseur" varchar,
  "numero_facture_fournisseur" varchar,
  "date_facture_fournisseur" date,
  "conditions_paiement" varchar,
  "client" varchar,
  "numero_facture_client" varchar,
  "date_facture_client" date,
  "motif_retour" text,
  "etat_produit" varchar,
  "remise_stock_possible" varchar,
  "type_correction" varchar,
  "stock_theorique" numeric,
  "stock_physique" numeric,
  "responsable_inventaire" varchar,
  "date_inventaire" date,
  "entrepot_source" integer,
  "responsable_transfert" varchar,
  "date_transfert" date,
  "motif_transfert" varchar,
  "agence_destination" integer,
  "agence_source" integer,
  "numero_facture" varchar,
  "date_facture" date,
  "quantite_retournee" numeric,
  "prix_unitaire_retour" numeric,
  "detail_motif" text,
  "type_entree" varchar,
  "source_autre" varchar,
  "type_approvisionnement" varchar,
  "agence_origine" integer,
  "responsable_approvisionnement" varchar,
  "cree_par" integer,
  "modifie_par" integer,
  "supprime_par" integer,
  "supprime_le" datetime,
  "deleted_at" datetime,
  "statut" varchar not null default('en_attente'),
  "valide_par" integer,
  "date_validation" datetime,
  "motif_rejet" text,
  "uuid" varchar,
  "valide_par_uuid" varchar,
  "agence_origine_uuid" varchar,
  "entrepot_source_uuid" varchar,
  "entrepot_uuid" varchar,
  "agence_destination_uuid" varchar,
  "agence_source_uuid" varchar,
  "cree_par_uuid" varchar,
  "modifie_par_uuid" varchar,
  "supprime_par_uuid" varchar,
  "reference_evenement" varchar,
  "tache_id" integer,
  "tache_uuid" varchar,
  "type_document" varchar,
  foreign key("supprime_par") references users("id") on delete set null on update no action,
  foreign key("modifie_par") references users("id") on delete set null on update no action,
  foreign key("cree_par") references users("id") on delete set null on update no action,
  foreign key("agence_source") references agences("id") on delete no action on update no action,
  foreign key("agence_destination") references agences("id") on delete no action on update no action,
  foreign key("entrepot_id") references agences("id") on delete restrict on update no action,
  foreign key("entrepot_id") references agences("id") on delete restrict on update no action,
  foreign key("entrepot_source") references agences("id") on delete restrict on update no action,
  foreign key("agence_origine") references agences("id") on delete set null on update no action,
  foreign key("valide_par") references "users"("id") on delete set null
);
CREATE UNIQUE INDEX "entrees_stock_numero_unique" on "entrees_stock"("numero");
CREATE TABLE IF NOT EXISTS "magasiniers"(
  "id" integer primary key autoincrement not null,
  "nom" varchar not null,
  "prenom" varchar not null,
  "email" varchar,
  "telephone" varchar,
  "matricule" varchar,
  "agence_id" integer not null,
  "statut" varchar check("statut" in('actif', 'inactif', 'suspendu')) not null default 'actif',
  "role" varchar check("role" in('magasinier', 'superviseur', 'chef_magasin')) not null default 'magasinier',
  "date_affectation" date not null,
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "agence_uuid" varchar,
  foreign key("agence_id") references "agences"("id") on delete cascade
);
CREATE INDEX "magasiniers_statut_agence_id_index" on "magasiniers"(
  "statut",
  "agence_id"
);
CREATE INDEX "magasiniers_date_affectation_index" on "magasiniers"(
  "date_affectation"
);
CREATE UNIQUE INDEX "magasiniers_email_unique" on "magasiniers"("email");
CREATE UNIQUE INDEX "magasiniers_matricule_unique" on "magasiniers"(
  "matricule"
);
CREATE TABLE IF NOT EXISTS "articles"(
  "id" integer primary key autoincrement,
  "code" varchar not null,
  "nom" varchar not null,
  "categorie_id" integer,
  "compte" varchar,
  "description" text,
  "unite" varchar,
  "type" varchar not null default('marchandise'),
  "localisation" integer,
  "stock_min" integer,
  "stock_max" integer,
  "prix_achat" numeric,
  "actif" tinyint(1) not null default('1'),
  "remise" numeric not null default('0'),
  "created_at" datetime,
  "updated_at" datetime,
  "stock_actuel" numeric not null default('0'),
  "categorie_mp_id" integer,
  "responsable_id" integer,
  "seuil_alerte" numeric,
  "stock_maximum" numeric,
  "conditions_stockage" varchar,
  "compte_comptable" varchar,
  "tags" text,
  "notes_internes" text,
  "source_sync" varchar,
  "matiere_premiere_id" integer,
  "marchandise_id" integer,
  "last_sync_at" datetime,
  "prix_grossiste" numeric,
  "prix_detailant" numeric,
  "conditionnement" text,
  "prix_relationnel" numeric,
  "prix_passager" numeric,
  "prix_supermarche" numeric,
  "prix_caviste" numeric,
  "created_by" integer,
  "updated_by" integer,
  "uuid" varchar,
  "updated_by_uuid" varchar,
  "created_by_uuid" varchar,
  "responsable_uuid" varchar,
  "categorie_mp_uuid" varchar,
  "categorie_uuid" varchar,
  "localisation_uuid" varchar,
  "matiere_premiere_uuid" varchar,
  "marchandise_uuid" varchar,
  foreign key("created_by") references "users"("id") on delete set null,
  foreign key("updated_by") references "users"("id") on delete set null
);
CREATE TABLE IF NOT EXISTS "clients"(
  "id" integer primary key autoincrement not null,
  "code" varchar,
  "nom" varchar not null,
  "abrege" varchar,
  "type" varchar,
  "remise" numeric,
  "commercial" varchar,
  "transporteur" varchar,
  "adresse" text,
  "lieu_de_livraison" varchar,
  "telephone" varchar,
  "nui" varchar,
  "info_libre_facture" text,
  "mode_livraison" varchar,
  "categorie_comptable" varchar,
  "solde" numeric,
  "credit" numeric,
  "plafond_credit" numeric,
  "created_at" datetime,
  "updated_at" datetime,
  "delai_echeance" integer,
  "taux_tva_id" integer,
  "taux_precompte_id" integer,
  "is_export" tinyint(1),
  "categorie" varchar,
  "ville_id" integer,
  "rcc" varchar,
  "bp" varchar,
  "email" varchar,
  "created_by" integer,
  "updated_by" integer,
  "nom_contact" varchar,
  "tel_contact" varchar,
  "adresse_contact" varchar,
  "mail_contact" varchar,
  "uuid" varchar,
  "updated_by_uuid" varchar,
  "created_by_uuid" varchar,
  "taux_tva_uuid" varchar,
  "taux_precompte_uuid" varchar,
  "ville_uuid" varchar,
  foreign key("ville_id") references villes("id") on delete set null on update no action,
  foreign key("taux_precompte_id") references taux_precomptes("id") on delete set null on update no action,
  foreign key("taux_tva_id") references taux_tvas("id") on delete set null on update no action,
  foreign key("created_by") references "users"("id") on delete set null,
  foreign key("updated_by") references "users"("id") on delete set null
);
CREATE TABLE IF NOT EXISTS "parametres_facturation"(
  "id" integer primary key autoincrement not null,
  "facturation_ttc" tinyint(1) not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar
);
CREATE TABLE IF NOT EXISTS "sorties_stock"(
  "id" integer primary key autoincrement not null,
  "numero" varchar not null,
  "date_sortie" date not null,
  "motif" varchar not null,
  "entrepot_id" integer not null,
  "commentaire" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  "client" varchar,
  "numero_commande" varchar,
  "date_commande" date,
  "mode_livraison" varchar,
  "entrepot_destination" integer,
  "responsable_transfert" varchar,
  "date_transfert" date,
  "motif_transfert" varchar,
  "service_demandeur" varchar,
  "responsable_service" varchar,
  "type_usage" varchar,
  "justification" text,
  "type_correction" varchar,
  "responsable_correction" varchar,
  "date_constat" date,
  "commentaire_correction" text,
  "numero_facture" varchar,
  "date_facture" date,
  "mode_paiement" varchar,
  "statut" varchar not null default('en_attente'),
  "valide_par" integer,
  "date_validation" datetime,
  "motif_rejet" text,
  "cree_par" integer,
  "modifie_par" integer,
  "supprime_par" integer,
  "supprime_le" datetime,
  "entrepot_source" integer,
  "type_approvisionnement" varchar,
  "responsable_approvisionnement" varchar,
  "date_approvisionnement" date,
  "justification_approvisionnement" text,
  "fournisseur" varchar,
  "numero_bon_retour" varchar,
  "motif_retour_fournisseur" varchar,
  "etat_produit" varchar,
  "beneficiaire" varchar,
  "stock_theorique" numeric,
  "stock_physique" numeric,
  "responsable_comptage" varchar,
  "date_comptage" date,
  "uuid" varchar,
  "supprime_par_uuid" varchar,
  "modifie_par_uuid" varchar,
  "cree_par_uuid" varchar,
  "entrepot_destination_uuid" varchar,
  "entrepot_uuid" varchar,
  "valide_par_uuid" varchar,
  "exploitation_id" integer,
  "exploitation_uuid" varchar,
  "exploitation_ligne_id" integer,
  "exploitation_ligne_uuid" varchar,
  "reference_evenement" varchar,
  "tache_id" integer,
  "tache_uuid" varchar,
  foreign key("valide_par") references users("id") on delete set null on update no action,
  foreign key("entrepot_id") references agences("id") on delete cascade on update no action,
  foreign key("entrepot_destination") references agences("id") on delete set null on update no action,
  foreign key("cree_par") references "users"("id") on delete set null,
  foreign key("modifie_par") references "users"("id") on delete set null,
  foreign key("supprime_par") references "users"("id") on delete set null
);
CREATE UNIQUE INDEX "sorties_stock_numero_unique" on "sorties_stock"("numero");
CREATE TABLE IF NOT EXISTS "mouvements_caisse"(
  "id" integer primary key autoincrement not null,
  "caisse_id" integer not null,
  "type_mouvement" varchar not null default('entree'),
  "montant" numeric not null,
  "description" text,
  "caissier_id" integer not null,
  "date_operation" datetime not null,
  "reference" varchar,
  "statut" varchar not null default('valide'),
  "caisse_destination_id" integer,
  "motif" text,
  "document" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  "modified_by" integer,
  "modified_at" datetime,
  "uuid" varchar,
  "modified_by_uuid" varchar,
  "caisse_uuid" varchar,
  "caissier_uuid" varchar,
  "caisse_destination_uuid" varchar,
  foreign key("caisse_destination_id") references caisses("id") on delete set null on update no action,
  foreign key("caissier_id") references caissiers("id") on delete restrict on update no action,
  foreign key("caisse_id") references caisses("id") on delete cascade on update no action,
  foreign key("modified_by") references "users"("id") on delete set null
);
CREATE INDEX "mouvements_caisse_temp_caisse_id_type_mouvement_date_operation_index" on "mouvements_caisse"(
  "caisse_id",
  "type_mouvement",
  "date_operation"
);
CREATE INDEX "mouvements_caisse_temp_caissier_id_index" on "mouvements_caisse"(
  "caissier_id"
);
CREATE INDEX "mouvements_caisse_temp_date_operation_index" on "mouvements_caisse"(
  "date_operation"
);
CREATE UNIQUE INDEX "mouvements_caisse_temp_reference_unique" on "mouvements_caisse"(
  "reference"
);
CREATE INDEX "mouvements_caisse_temp_statut_index" on "mouvements_caisse"(
  "statut"
);
CREATE TABLE IF NOT EXISTS "avoirs"(
  "id" integer primary key autoincrement not null,
  "code_avoir" varchar not null,
  "date_avoir" date not null,
  "client_id" integer,
  "facture_reference" integer not null,
  "motif" varchar not null,
  "montant_ht" numeric not null,
  "montant_tva" numeric not null,
  "montant_ttc" numeric not null,
  "observations" text,
  "statut" varchar not null default('en_attente'),
  "motif_annulation" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  "motif_specifique" text,
  "montant_avoir_direct" numeric,
  "donnees_motif" text,
  "montant_precompte" numeric not null default('0'),
  "commentaire_impression" text,
  "date_annulation" datetime,
  "created_by" integer,
  "valide_par" integer,
  "annule_par" integer,
  "facture_type" varchar,
  "uuid" varchar,
  "client_uuid" varchar,
  "created_by_uuid" varchar,
  "valide_par_uuid" varchar,
  "annule_par_uuid" varchar,
  foreign key("annule_par") references users("id") on delete set null on update no action,
  foreign key("valide_par") references users("id") on delete set null on update no action,
  foreign key("created_by") references users("id") on delete set null on update no action,
  foreign key("client_id") references clients("id") on delete cascade on update no action
);
CREATE UNIQUE INDEX "avoirs_code_avoir_unique" on "avoirs"("code_avoir");
CREATE TABLE IF NOT EXISTS "stock_movements"(
  "id" integer primary key autoincrement not null,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar
);
CREATE TABLE IF NOT EXISTS "billing_formats"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "code" varchar not null,
  "paper_width_mm" integer not null,
  "paper_height_mm" integer,
  "margin_top" integer not null default '5',
  "margin_bottom" integer not null default '5',
  "margin_left" integer not null default '5',
  "margin_right" integer not null default '5',
  "font_size" integer not null default '10',
  "show_table_border" tinyint(1) not null default '1',
  "type" varchar not null default 'page',
  "template_type" varchar not null default 'modular',
  "header_template" varchar,
  "footer_template" varchar,
  "body_template" varchar,
  "is_default" tinyint(1) not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar
);
CREATE UNIQUE INDEX "billing_formats_code_unique" on "billing_formats"("code");
CREATE TABLE IF NOT EXISTS "suivi_creance_actions"(
  "id" integer primary key autoincrement not null,
  "suivi_creance_id" integer not null,
  "type" varchar not null,
  "reference" varchar not null,
  "date_action" datetime not null,
  "commentaire" text,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "suivi_creance_uuid" varchar,
  foreign key("suivi_creance_id") references "suivi_creances"("id") on delete cascade
);
CREATE INDEX "suivi_creance_actions_suivi_creance_id_type_index" on "suivi_creance_actions"(
  "suivi_creance_id",
  "type"
);
CREATE INDEX "suivi_creance_actions_date_action_index" on "suivi_creance_actions"(
  "date_action"
);
CREATE UNIQUE INDEX "suivi_creance_actions_reference_unique" on "suivi_creance_actions"(
  "reference"
);
CREATE TABLE IF NOT EXISTS "paiements"(
  "id" integer primary key autoincrement not null,
  "facture_vente_direct_id" integer,
  "mode_paiement_id" integer not null,
  "montant" numeric not null,
  "date_paiement" date not null,
  "reference" varchar not null,
  "observations" text,
  "created_at" datetime,
  "updated_at" datetime,
  "type_paiement" varchar not null default('paiement_partiel'),
  "montant_avant_paiement" numeric,
  "montant_apres_paiement" numeric,
  "reste_a_payer_avant" numeric,
  "reste_a_payer_apres" numeric,
  "numero_cheque" varchar,
  "banque_emetteur" varchar,
  "valide_par" integer,
  "date_validation" datetime,
  "facture_id" integer,
  "utilisateur_id" integer,
  "suivi_creance_id" integer,
  "uuid" varchar,
  "facture_uuid" varchar,
  "facture_vente_direct_uuid" varchar,
  "mode_paiement_uuid" varchar,
  "valide_par_uuid" varchar,
  "utilisateur_uuid" varchar,
  "suivi_creance_uuid" varchar,
  foreign key("suivi_creance_id") references suivi_creances("id") on delete set null on update no action,
  foreign key("utilisateur_id") references users("id") on delete set null on update no action,
  foreign key("valide_par") references users("id") on delete no action on update no action,
  foreign key("mode_paiement_id") references mode_paiements("id") on delete no action on update no action,
  foreign key("facture_vente_direct_id") references facture_vente_directs("id") on delete cascade on update no action,
  foreign key("facture_id") references factures("id") on delete cascade on update no action
);
CREATE UNIQUE INDEX "paiements_reference_unique" on "paiements"("reference");
CREATE TABLE IF NOT EXISTS "facture_vente_directs"(
  "id" integer primary key autoincrement not null,
  "code_facture" varchar not null,
  "client_id" integer,
  "client_detail" varchar,
  "commercial_id" integer,
  "acheteur" varchar not null,
  "vendeur" varchar not null,
  "remise" numeric not null default('0'),
  "escompte" numeric not null default('0'),
  "tva" numeric not null default('0'),
  "acompte" numeric not null default('0'),
  "mode_paiement" varchar not null,
  "total_ht" numeric not null default('0'),
  "total_ttc" numeric not null default('0'),
  "date_facture" date not null default('2026-12-02 14:38:32'),
  "commentaire" text,
  "statut" varchar not null default('brouillon'),
  "created_at" datetime,
  "updated_at" datetime,
  "motif_annulation" text,
  "date_annulation" datetime,
  "agence_id" integer,
  "date_echeance" date,
  "type_facture" varchar not null default('vente_direct'),
  "reference_externe" varchar,
  "converti" varchar not null default('non'),
  "vendeur_id" integer,
  "mode_paiement_id" integer,
  "montant_ht" numeric not null default('0'),
  "montant_tva" numeric not null default('0'),
  "montant_ttc" numeric not null default('0'),
  "conditions_paiement" text,
  "source_bordereau_id" integer,
  "type_document" varchar not null default('facture'),
  "montant_precompte" numeric not null default('0'),
  "precompte" numeric not null default('0'),
  "annule_par" integer,
  "confirme_par" integer,
  "valide_par" integer,
  "commentaire_impression" text,
  "created_by" integer,
  "remise_id" integer,
  "motif_remise_id" integer,
  "justification_remise" text,
  "uuid" varchar,
  "motif_remise_uuid" varchar,
  "remise_uuid" varchar,
  "valide_par_uuid" varchar,
  "confirme_par_uuid" varchar,
  "annule_par_uuid" varchar,
  "agence_uuid" varchar,
  "client_uuid" varchar,
  "commercial_uuid" varchar,
  "vendeur_uuid" varchar,
  "mode_paiement_uuid" varchar,
  "source_bordereau_uuid" varchar,
  "created_by_uuid" varchar,
  foreign key("created_by") references users("id") on delete set null on update no action,
  foreign key("source_bordereau_id") references bordereaux_livraison("id") on delete set null on update no action,
  foreign key("mode_paiement_id") references mode_paiements("id") on delete set null on update no action,
  foreign key("vendeur_id") references vendeurs("id") on delete set null on update no action,
  foreign key("commercial_id") references commerciaux("id") on delete set null on update no action,
  foreign key("client_id") references clients("id") on delete set null on update no action,
  foreign key("agence_id") references agences("id") on delete set null on update no action,
  foreign key("annule_par") references users("id") on delete set null on update no action,
  foreign key("confirme_par") references users("id") on delete set null on update no action,
  foreign key("valide_par") references users("id") on delete set null on update no action,
  foreign key("remise_id") references "remises"("id") on delete set null,
  foreign key("motif_remise_id") references "motifs_remise"("id") on delete set null
);
CREATE UNIQUE INDEX "facture_vente_directs_code_facture_unique" on "facture_vente_directs"(
  "code_facture"
);
CREATE TABLE IF NOT EXISTS "conditionnements"(
  "id" integer primary key autoincrement not null,
  "libelle" varchar not null,
  "description" text,
  "actif" tinyint(1) not null default('1'),
  "created_at" datetime,
  "updated_at" datetime,
  "multiplicateur" numeric not null default('1'),
  "conditionnement" varchar not null,
  "uuid" varchar,
  "sous_conditionnement_id" integer,
  "sous_conditionnement_uuid" varchar
);
CREATE INDEX "cond_actif_idx" on "conditionnements"("actif");
CREATE INDEX "cond_libelle_idx" on "conditionnements"("libelle");
CREATE INDEX "cond_conditionnement_idx" on "conditionnements"(
  "conditionnement"
);
CREATE TABLE IF NOT EXISTS "lignes_avoirs"(
  "id" integer primary key autoincrement not null,
  "avoir_id" integer not null,
  "article_id" integer not null,
  "quantite_avoir" numeric not null,
  "prix_unitaire" numeric not null,
  "montant_ht" numeric not null,
  "taux_tva" numeric not null,
  "montant_tva" numeric not null,
  "created_at" datetime,
  "updated_at" datetime,
  "prix_unitaire_corrige" numeric,
  "taux_tva_corrige" numeric,
  "pourcentage_remise" numeric,
  "selectionne" tinyint(1) not null default('0'),
  "type_saisie_retour" varchar not null default('piece'),
  "multiplicateur_retour" numeric not null default '1',
  "taux_precompte" numeric not null default('0'),
  "montant_precompte" numeric not null default('0'),
  "conditionnement" varchar,
  "conditionnement_libelle" varchar,
  "uuid" varchar,
  "avoir_uuid" varchar,
  "article_uuid" varchar,
  foreign key("article_id") references articles("id") on delete cascade on update no action,
  foreign key("avoir_id") references avoirs("id") on delete cascade on update no action
);
CREATE TABLE IF NOT EXISTS "clotures_journalieres"(
  "id" integer primary key autoincrement not null,
  "date_cloture" date not null,
  "agence_id" integer,
  "caisse_id" integer,
  "encaissements" numeric not null default('0'),
  "decaissements" numeric not null default('0'),
  "solde_initial" numeric not null default('0'),
  "solde_final" numeric not null default('0'),
  "nombre_mouvements" integer not null default('0'),
  "statut" varchar not null default('en_attente'),
  "valide_par" integer,
  "date_validation" datetime,
  "donnees_factures" text,
  "donnees_encaissements" text,
  "donnees_decaissements" text,
  "mouvements_ids" text,
  "commentaire" text,
  "created_at" datetime,
  "updated_at" datetime,
  "ecarts" text,
  "ouverte_le" datetime,
  "fermee_le" datetime,
  "ouvert_par" integer,
  "ferme_par" integer,
  "uuid" varchar,
  "ferme_par_uuid" varchar,
  "ouvert_par_uuid" varchar,
  "agence_uuid" varchar,
  "caisse_uuid" varchar,
  "valide_par_uuid" varchar,
  foreign key("valide_par") references users("id") on delete set null on update no action,
  foreign key("caisse_id") references caisses("id") on delete set null on update no action,
  foreign key("agence_id") references agences("id") on delete set null on update no action,
  foreign key("ouvert_par") references "users"("id") on delete set null,
  foreign key("ferme_par") references "users"("id") on delete set null
);
CREATE INDEX "clotures_journalieres_agence_id_date_cloture_index" on "clotures_journalieres"(
  "agence_id",
  "date_cloture"
);
CREATE INDEX "clotures_journalieres_caisse_id_date_cloture_index" on "clotures_journalieres"(
  "caisse_id",
  "date_cloture"
);
CREATE INDEX "clotures_journalieres_date_cloture_statut_index" on "clotures_journalieres"(
  "date_cloture",
  "statut"
);
CREATE TABLE IF NOT EXISTS "caissier_caisse"(
  "id" integer primary key autoincrement not null,
  "caissier_id" integer not null,
  "caisse_id" integer not null,
  "is_principale" tinyint(1) not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "caissier_uuid" varchar,
  "caisse_uuid" varchar
);
CREATE UNIQUE INDEX "caissier_caisse_caissier_id_caisse_id_unique" on "caissier_caisse"(
  "caissier_id",
  "caisse_id"
);
CREATE INDEX "caissier_caisse_caisse_id_caissier_id_index" on "caissier_caisse"(
  "caisse_id",
  "caissier_id"
);
CREATE INDEX "caissier_caisse_caissier_id_index" on "caissier_caisse"(
  "caissier_id"
);
CREATE TABLE IF NOT EXISTS "sync_state"(
  "id" integer primary key autoincrement not null,
  "key" varchar not null,
  "value" text,
  "created_at" datetime,
  "updated_at" datetime
);
CREATE UNIQUE INDEX "sync_state_key_unique" on "sync_state"("key");
CREATE TABLE IF NOT EXISTS "sync_outbox"(
  "id" integer primary key autoincrement not null,
  "table_name" varchar not null,
  "record_uuid" varchar not null,
  "operation" varchar not null,
  "payload" text,
  "occurred_at" datetime not null,
  "synced_at" datetime,
  "attempts" integer not null default '0',
  "last_error" text,
  "created_at" datetime,
  "updated_at" datetime
);
CREATE INDEX "sync_outbox_table_name_record_uuid_index" on "sync_outbox"(
  "table_name",
  "record_uuid"
);
CREATE INDEX "sync_outbox_table_name_index" on "sync_outbox"("table_name");
CREATE INDEX "sync_outbox_record_uuid_index" on "sync_outbox"("record_uuid");
CREATE INDEX "sync_outbox_occurred_at_index" on "sync_outbox"("occurred_at");
CREATE INDEX "sync_outbox_synced_at_index" on "sync_outbox"("synced_at");
CREATE TABLE IF NOT EXISTS "sync_tombstones"(
  "id" integer primary key autoincrement not null,
  "table_name" varchar not null,
  "record_uuid" varchar not null,
  "deleted_at" datetime not null,
  "synced_at" datetime,
  "created_at" datetime,
  "updated_at" datetime
);
CREATE UNIQUE INDEX "sync_tombstones_table_name_record_uuid_unique" on "sync_tombstones"(
  "table_name",
  "record_uuid"
);
CREATE INDEX "sync_tombstones_table_name_index" on "sync_tombstones"(
  "table_name"
);
CREATE INDEX "sync_tombstones_record_uuid_index" on "sync_tombstones"(
  "record_uuid"
);
CREATE INDEX "sync_tombstones_deleted_at_index" on "sync_tombstones"(
  "deleted_at"
);
CREATE INDEX "sync_tombstones_synced_at_index" on "sync_tombstones"(
  "synced_at"
);
CREATE TABLE IF NOT EXISTS "sync_logs"(
  "id" integer primary key autoincrement not null,
  "direction" varchar not null,
  "status" varchar not null,
  "started_at" datetime not null,
  "finished_at" datetime,
  "pushed_count" integer not null default '0',
  "pulled_count" integer not null default '0',
  "conflict_count" integer not null default '0',
  "error" text,
  "meta" text,
  "created_at" datetime,
  "updated_at" datetime
);
CREATE UNIQUE INDEX "activity_logs_uuid_unique" on "activity_logs"("uuid");
CREATE UNIQUE INDEX "agences_uuid_unique" on "agences"("uuid");
CREATE UNIQUE INDEX "alertes_creances_uuid_unique" on "alertes_creances"(
  "uuid"
);
CREATE UNIQUE INDEX "articles_uuid_unique" on "articles"("uuid");
CREATE UNIQUE INDEX "avoirs_uuid_unique" on "avoirs"("uuid");
CREATE UNIQUE INDEX "banques_uuid_unique" on "banques"("uuid");
CREATE UNIQUE INDEX "billing_formats_uuid_unique" on "billing_formats"("uuid");
CREATE UNIQUE INDEX "caisses_uuid_unique" on "caisses"("uuid");
CREATE UNIQUE INDEX "caissier_caisse_uuid_unique" on "caissier_caisse"("uuid");
CREATE UNIQUE INDEX "caissiers_uuid_unique" on "caissiers"("uuid");
CREATE UNIQUE INDEX "categorie_articles_uuid_unique" on "categorie_articles"(
  "uuid"
);
CREATE UNIQUE INDEX "categorie_marchandises_uuid_unique" on "categorie_marchandises"(
  "uuid"
);
CREATE UNIQUE INDEX "categories_mp_uuid_unique" on "categories_mp"("uuid");
CREATE UNIQUE INDEX "chiffres_affaires_uuid_unique" on "chiffres_affaires"(
  "uuid"
);
CREATE UNIQUE INDEX "clients_uuid_unique" on "clients"("uuid");
CREATE UNIQUE INDEX "clotures_journalieres_uuid_unique" on "clotures_journalieres"(
  "uuid"
);
CREATE UNIQUE INDEX "commerciaux_uuid_unique" on "commerciaux"("uuid");
CREATE UNIQUE INDEX "composants_ordre_production_uuid_unique" on "composants_ordre_production"(
  "uuid"
);
CREATE UNIQUE INDEX "composants_production_uuid_unique" on "composants_production"(
  "uuid"
);
CREATE UNIQUE INDEX "comptes_bancaires_uuid_unique" on "comptes_bancaires"(
  "uuid"
);
CREATE UNIQUE INDEX "comptes_comptables_tresorerie_uuid_unique" on "comptes_comptables_tresorerie"(
  "uuid"
);
CREATE UNIQUE INDEX "comptes_standards_uuid_unique" on "comptes_standards"(
  "uuid"
);
CREATE UNIQUE INDEX "conditionnements_uuid_unique" on "conditionnements"(
  "uuid"
);
CREATE UNIQUE INDEX "conversions_bordereau_factures_uuid_unique" on "conversions_bordereau_factures"(
  "uuid"
);
CREATE UNIQUE INDEX "ecriture_comptable_productions_uuid_unique" on "ecriture_comptable_productions"(
  "uuid"
);
CREATE UNIQUE INDEX "ecritures_comptables_uuid_unique" on "ecritures_comptables"(
  "uuid"
);
CREATE UNIQUE INDEX "ecritures_comptables_production_uuid_unique" on "ecritures_comptables_production"(
  "uuid"
);
CREATE UNIQUE INDEX "entrees_stock_uuid_unique" on "entrees_stock"("uuid");
CREATE UNIQUE INDEX "facture_vente_directs_uuid_unique" on "facture_vente_directs"(
  "uuid"
);
CREATE UNIQUE INDEX "inventaires_uuid_unique" on "inventaires"("uuid");
CREATE UNIQUE INDEX "ligne_bons_commande_uuid_unique" on "ligne_bons_commande"(
  "uuid"
);
CREATE UNIQUE INDEX "ligne_facture_vente_directs_uuid_unique" on "ligne_facture_vente_directs"(
  "uuid"
);
CREATE UNIQUE INDEX "ligne_factures_uuid_unique" on "ligne_factures"("uuid");
CREATE UNIQUE INDEX "ligne_inventaires_uuid_unique" on "ligne_inventaires"(
  "uuid"
);
CREATE UNIQUE INDEX "ligne_ordre_production_m_p_s_uuid_unique" on "ligne_ordre_production_m_p_s"(
  "uuid"
);
CREATE UNIQUE INDEX "ligne_ordre_production_marchandises_uuid_unique" on "ligne_ordre_production_marchandises"(
  "uuid"
);
CREATE UNIQUE INDEX "ligne_proformas_uuid_unique" on "ligne_proformas"("uuid");
CREATE UNIQUE INDEX "lignes_avoirs_uuid_unique" on "lignes_avoirs"("uuid");
CREATE UNIQUE INDEX "lignes_ecritures_uuid_unique" on "lignes_ecritures"(
  "uuid"
);
CREATE UNIQUE INDEX "lignes_entree_stock_uuid_unique" on "lignes_entree_stock"(
  "uuid"
);
CREATE UNIQUE INDEX "lignes_ordre_production_uuid_unique" on "lignes_ordre_production"(
  "uuid"
);
CREATE UNIQUE INDEX "magasiniers_uuid_unique" on "magasiniers"("uuid");
CREATE UNIQUE INDEX "marchandises_uuid_unique" on "marchandises"("uuid");
CREATE UNIQUE INDEX "marchandises_produites_uuid_unique" on "marchandises_produites"(
  "uuid"
);
CREATE UNIQUE INDEX "matieres_premieres_uuid_unique" on "matieres_premieres"(
  "uuid"
);
CREATE UNIQUE INDEX "matieres_premieres_produites_uuid_unique" on "matieres_premieres_produites"(
  "uuid"
);
CREATE UNIQUE INDEX "mode_paiements_uuid_unique" on "mode_paiements"("uuid");
CREATE UNIQUE INDEX "motifs_remise_uuid_unique" on "motifs_remise"("uuid");
CREATE UNIQUE INDEX "mouvements_caisse_uuid_unique" on "mouvements_caisse"(
  "uuid"
);
CREATE UNIQUE INDEX "mouvements_stock_production_uuid_unique" on "mouvements_stock_production"(
  "uuid"
);
CREATE UNIQUE INDEX "operations_bancaires_uuid_unique" on "operations_bancaires"(
  "uuid"
);
CREATE UNIQUE INDEX "ordre_production_m_p_s_uuid_unique" on "ordre_production_m_p_s"(
  "uuid"
);
CREATE UNIQUE INDEX "ordre_production_marchandises_uuid_unique" on "ordre_production_marchandises"(
  "uuid"
);
CREATE UNIQUE INDEX "ordres_production_uuid_unique" on "ordres_production"(
  "uuid"
);
CREATE UNIQUE INDEX "paiements_uuid_unique" on "paiements"("uuid");
CREATE UNIQUE INDEX "parametre_comptable_stocks_uuid_unique" on "parametre_comptable_stocks"(
  "uuid"
);
CREATE UNIQUE INDEX "parametre_societes_uuid_unique" on "parametre_societes"(
  "uuid"
);
CREATE UNIQUE INDEX "parametres_comptables_gescom_uuid_unique" on "parametres_comptables_gescom"(
  "uuid"
);
CREATE UNIQUE INDEX "parametres_comptables_gespro_uuid_unique" on "parametres_comptables_gespro"(
  "uuid"
);
CREATE UNIQUE INDEX "parametres_comptables_mp_uuid_unique" on "parametres_comptables_mp"(
  "uuid"
);
CREATE UNIQUE INDEX "parametres_facturation_uuid_unique" on "parametres_facturation"(
  "uuid"
);
CREATE UNIQUE INDEX "permissions_uuid_unique" on "permissions"("uuid");
CREATE UNIQUE INDEX "plans_comptables_standards_uuid_unique" on "plans_comptables_standards"(
  "uuid"
);
CREATE UNIQUE INDEX "productions_uuid_unique" on "productions"("uuid");
CREATE UNIQUE INDEX "remise_motif_uuid_unique" on "remise_motif"("uuid");
CREATE UNIQUE INDEX "remises_uuid_unique" on "remises"("uuid");
CREATE UNIQUE INDEX "roles_uuid_unique" on "roles"("uuid");
CREATE UNIQUE INDEX "series_lots_uuid_unique" on "series_lots"("uuid");
CREATE UNIQUE INDEX "sorties_stock_uuid_unique" on "sorties_stock"("uuid");
CREATE UNIQUE INDEX "sorties_stock_mp_uuid_unique" on "sorties_stock_mp"(
  "uuid"
);
CREATE UNIQUE INDEX "stock_movements_uuid_unique" on "stock_movements"("uuid");
CREATE UNIQUE INDEX "stock_production_uuid_unique" on "stock_production"(
  "uuid"
);
CREATE UNIQUE INDEX "stocks_par_agence_uuid_unique" on "stocks_par_agence"(
  "uuid"
);
CREATE UNIQUE INDEX "suivi_creance_actions_uuid_unique" on "suivi_creance_actions"(
  "uuid"
);
CREATE UNIQUE INDEX "taux_precomptes_uuid_unique" on "taux_precomptes"("uuid");
CREATE UNIQUE INDEX "taux_tvas_uuid_unique" on "taux_tvas"("uuid");
CREATE UNIQUE INDEX "transporteurs_uuid_unique" on "transporteurs"("uuid");
CREATE UNIQUE INDEX "type_elements_comptes_uuid_unique" on "type_elements_comptes"(
  "uuid"
);
CREATE UNIQUE INDEX "types_avoir_uuid_unique" on "types_avoir"("uuid");
CREATE UNIQUE INDEX "user_permissions_uuid_unique" on "user_permissions"(
  "uuid"
);
CREATE UNIQUE INDEX "users_uuid_unique" on "users"("uuid");
CREATE UNIQUE INDEX "utilisateurs_uuid_unique" on "utilisateurs"("uuid");
CREATE UNIQUE INDEX "vendeurs_uuid_unique" on "vendeurs"("uuid");
CREATE UNIQUE INDEX "villes_uuid_unique" on "villes"("uuid");
CREATE INDEX "activity_logs_user_uuid_idx" on "activity_logs"("user_uuid");
CREATE INDEX "agences_ville_uuid_idx" on "agences"("ville_uuid");
CREATE INDEX "alertes_creances_creance_uuid_idx" on "alertes_creances"(
  "creance_uuid"
);
CREATE INDEX "articles_updated_by_uuid_idx" on "articles"("updated_by_uuid");
CREATE INDEX "articles_created_by_uuid_idx" on "articles"("created_by_uuid");
CREATE INDEX "articles_responsable_uuid_idx" on "articles"("responsable_uuid");
CREATE INDEX "articles_categorie_mp_uuid_idx" on "articles"(
  "categorie_mp_uuid"
);
CREATE INDEX "articles_categorie_uuid_idx" on "articles"("categorie_uuid");
CREATE INDEX "articles_localisation_uuid_idx" on "articles"(
  "localisation_uuid"
);
CREATE INDEX "articles_matiere_premiere_uuid_idx" on "articles"(
  "matiere_premiere_uuid"
);
CREATE INDEX "articles_marchandise_uuid_idx" on "articles"("marchandise_uuid");
CREATE INDEX "avoirs_client_uuid_idx" on "avoirs"("client_uuid");
CREATE INDEX "avoirs_created_by_uuid_idx" on "avoirs"("created_by_uuid");
CREATE INDEX "avoirs_valide_par_uuid_idx" on "avoirs"("valide_par_uuid");
CREATE INDEX "avoirs_annule_par_uuid_idx" on "avoirs"("annule_par_uuid");
CREATE INDEX "caisses_caissier_uuid_idx" on "caisses"("caissier_uuid");
CREATE INDEX "caisses_agence_uuid_idx" on "caisses"("agence_uuid");
CREATE INDEX "caissiers_agence_uuid_idx" on "caissiers"("agence_uuid");
CREATE INDEX "categorie_articles_responsable_uuid_idx" on "categorie_articles"(
  "responsable_uuid"
);
CREATE INDEX "categorie_articles_categorie_marchandise_uuid_idx" on "categorie_articles"(
  "categorie_marchandise_uuid"
);
CREATE INDEX "categorie_articles_categorie_mp_uuid_idx" on "categorie_articles"(
  "categorie_mp_uuid"
);
CREATE INDEX "categorie_articles_categorie_parente_uuid_idx" on "categorie_articles"(
  "categorie_parente_uuid"
);
CREATE INDEX "categorie_marchandises_categorie_parente_uuid_idx" on "categorie_marchandises"(
  "categorie_parente_uuid"
);
CREATE INDEX "categories_mp_updated_by_uuid_idx" on "categories_mp"(
  "updated_by_uuid"
);
CREATE INDEX "categories_mp_created_by_uuid_idx" on "categories_mp"(
  "created_by_uuid"
);
CREATE INDEX "categories_mp_responsable_uuid_idx" on "categories_mp"(
  "responsable_uuid"
);
CREATE INDEX "categories_mp_categorie_parente_uuid_idx" on "categories_mp"(
  "categorie_parente_uuid"
);
CREATE INDEX "chiffres_affaires_categorie_uuid_idx" on "chiffres_affaires"(
  "categorie_uuid"
);
CREATE INDEX "chiffres_affaires_article_uuid_idx" on "chiffres_affaires"(
  "article_uuid"
);
CREATE INDEX "chiffres_affaires_facturier_uuid_idx" on "chiffres_affaires"(
  "facturier_uuid"
);
CREATE INDEX "chiffres_affaires_vendeur_uuid_idx" on "chiffres_affaires"(
  "vendeur_uuid"
);
CREATE INDEX "chiffres_affaires_commercial_uuid_idx" on "chiffres_affaires"(
  "commercial_uuid"
);
CREATE INDEX "chiffres_affaires_client_uuid_idx" on "chiffres_affaires"(
  "client_uuid"
);
CREATE INDEX "clients_updated_by_uuid_idx" on "clients"("updated_by_uuid");
CREATE INDEX "clients_created_by_uuid_idx" on "clients"("created_by_uuid");
CREATE INDEX "clients_taux_tva_uuid_idx" on "clients"("taux_tva_uuid");
CREATE INDEX "clients_taux_precompte_uuid_idx" on "clients"(
  "taux_precompte_uuid"
);
CREATE INDEX "clients_ville_uuid_idx" on "clients"("ville_uuid");
CREATE INDEX "clotures_journalieres_ferme_par_uuid_idx" on "clotures_journalieres"(
  "ferme_par_uuid"
);
CREATE INDEX "clotures_journalieres_ouvert_par_uuid_idx" on "clotures_journalieres"(
  "ouvert_par_uuid"
);
CREATE INDEX "clotures_journalieres_agence_uuid_idx" on "clotures_journalieres"(
  "agence_uuid"
);
CREATE INDEX "clotures_journalieres_caisse_uuid_idx" on "clotures_journalieres"(
  "caisse_uuid"
);
CREATE INDEX "clotures_journalieres_valide_par_uuid_idx" on "clotures_journalieres"(
  "valide_par_uuid"
);
CREATE INDEX "composants_ordre_production_article_uuid_idx" on "composants_ordre_production"(
  "article_uuid"
);
CREATE INDEX "composants_ordre_production_ordre_production_uuid_idx" on "composants_ordre_production"(
  "ordre_production_uuid"
);
CREATE INDEX "composants_production_article_uuid_idx" on "composants_production"(
  "article_uuid"
);
CREATE INDEX "composants_production_production_uuid_idx" on "composants_production"(
  "production_uuid"
);
CREATE INDEX "comptes_bancaires_banque_uuid_idx" on "comptes_bancaires"(
  "banque_uuid"
);
CREATE INDEX "comptes_standards_plan_standard_uuid_idx" on "comptes_standards"(
  "plan_standard_uuid"
);
CREATE INDEX "conversions_bordereau_factures_facture_uuid_idx" on "conversions_bordereau_factures"(
  "facture_uuid"
);
CREATE INDEX "conversions_bordereau_factures_bordereau_uuid_idx" on "conversions_bordereau_factures"(
  "bordereau_uuid"
);
CREATE INDEX "conversions_bordereau_factures_vendeur_uuid_idx" on "conversions_bordereau_factures"(
  "vendeur_uuid"
);
CREATE INDEX "conversions_bordereau_factures_mode_paiement_uuid_idx" on "conversions_bordereau_factures"(
  "mode_paiement_uuid"
);
CREATE INDEX "conversions_bordereau_factures_agence_uuid_idx" on "conversions_bordereau_factures"(
  "agence_uuid"
);
CREATE INDEX "ecriture_comptable_productions_ordre_production_uuid_idx" on "ecriture_comptable_productions"(
  "ordre_production_uuid"
);
CREATE INDEX "ecriture_comptable_productions_marchandise_produite_uuid_idx" on "ecriture_comptable_productions"(
  "marchandise_produite_uuid"
);
CREATE INDEX "idx_3cec69f15c26aee43cf2186bf88fef72" on "ecriture_comptable_productions"(
  "matiere_premiere_produite_uuid"
);
CREATE INDEX "ecriture_comptable_productions_ordre_production_m_p_uuid_idx" on "ecriture_comptable_productions"(
  "ordre_production_m_p_uuid"
);
CREATE INDEX "ecriture_comptable_productions_responsable_uuid_idx" on "ecriture_comptable_productions"(
  "responsable_uuid"
);
CREATE INDEX "ecritures_comptables_facture_uuid_idx" on "ecritures_comptables"(
  "facture_uuid"
);
CREATE INDEX "ecritures_comptables_production_utilisateur_uuid_idx" on "ecritures_comptables_production"(
  "utilisateur_uuid"
);
CREATE INDEX "ecritures_comptables_production_piece_comptable_uuid_idx" on "ecritures_comptables_production"(
  "piece_comptable_uuid"
);
CREATE INDEX "ecritures_comptables_production_journal_uuid_idx" on "ecritures_comptables_production"(
  "journal_uuid"
);
CREATE INDEX "ecritures_comptables_production_compte_credit_uuid_idx" on "ecritures_comptables_production"(
  "compte_credit_uuid"
);
CREATE INDEX "ecritures_comptables_production_compte_debit_uuid_idx" on "ecritures_comptables_production"(
  "compte_debit_uuid"
);
CREATE INDEX "entrees_stock_valide_par_uuid_idx" on "entrees_stock"(
  "valide_par_uuid"
);
CREATE INDEX "entrees_stock_agence_origine_uuid_idx" on "entrees_stock"(
  "agence_origine_uuid"
);
CREATE INDEX "entrees_stock_entrepot_source_uuid_idx" on "entrees_stock"(
  "entrepot_source_uuid"
);
CREATE INDEX "entrees_stock_entrepot_uuid_idx" on "entrees_stock"(
  "entrepot_uuid"
);
CREATE INDEX "entrees_stock_agence_destination_uuid_idx" on "entrees_stock"(
  "agence_destination_uuid"
);
CREATE INDEX "entrees_stock_agence_source_uuid_idx" on "entrees_stock"(
  "agence_source_uuid"
);
CREATE INDEX "entrees_stock_cree_par_uuid_idx" on "entrees_stock"(
  "cree_par_uuid"
);
CREATE INDEX "entrees_stock_modifie_par_uuid_idx" on "entrees_stock"(
  "modifie_par_uuid"
);
CREATE INDEX "entrees_stock_supprime_par_uuid_idx" on "entrees_stock"(
  "supprime_par_uuid"
);
CREATE INDEX "facture_vente_directs_motif_remise_uuid_idx" on "facture_vente_directs"(
  "motif_remise_uuid"
);
CREATE INDEX "facture_vente_directs_remise_uuid_idx" on "facture_vente_directs"(
  "remise_uuid"
);
CREATE INDEX "facture_vente_directs_valide_par_uuid_idx" on "facture_vente_directs"(
  "valide_par_uuid"
);
CREATE INDEX "facture_vente_directs_confirme_par_uuid_idx" on "facture_vente_directs"(
  "confirme_par_uuid"
);
CREATE INDEX "facture_vente_directs_annule_par_uuid_idx" on "facture_vente_directs"(
  "annule_par_uuid"
);
CREATE INDEX "facture_vente_directs_agence_uuid_idx" on "facture_vente_directs"(
  "agence_uuid"
);
CREATE INDEX "facture_vente_directs_client_uuid_idx" on "facture_vente_directs"(
  "client_uuid"
);
CREATE INDEX "facture_vente_directs_commercial_uuid_idx" on "facture_vente_directs"(
  "commercial_uuid"
);
CREATE INDEX "facture_vente_directs_vendeur_uuid_idx" on "facture_vente_directs"(
  "vendeur_uuid"
);
CREATE INDEX "facture_vente_directs_mode_paiement_uuid_idx" on "facture_vente_directs"(
  "mode_paiement_uuid"
);
CREATE INDEX "facture_vente_directs_source_bordereau_uuid_idx" on "facture_vente_directs"(
  "source_bordereau_uuid"
);
CREATE INDEX "facture_vente_directs_created_by_uuid_idx" on "facture_vente_directs"(
  "created_by_uuid"
);
CREATE INDEX "inventaires_created_by_uuid_idx" on "inventaires"(
  "created_by_uuid"
);
CREATE INDEX "inventaires_valide_par_uuid_idx" on "inventaires"(
  "valide_par_uuid"
);
CREATE INDEX "inventaires_entrepot_uuid_idx" on "inventaires"("entrepot_uuid");
CREATE INDEX "ligne_bons_commande_article_uuid_idx" on "ligne_bons_commande"(
  "article_uuid"
);
CREATE INDEX "ligne_bons_commande_bon_commande_uuid_idx" on "ligne_bons_commande"(
  "bon_commande_uuid"
);
CREATE INDEX "ligne_facture_vente_directs_article_uuid_idx" on "ligne_facture_vente_directs"(
  "article_uuid"
);
CREATE INDEX "ligne_facture_vente_directs_facture_vente_direct_uuid_idx" on "ligne_facture_vente_directs"(
  "facture_vente_direct_uuid"
);
CREATE INDEX "ligne_factures_article_uuid_idx" on "ligne_factures"(
  "article_uuid"
);
CREATE INDEX "ligne_factures_facture_uuid_idx" on "ligne_factures"(
  "facture_uuid"
);
CREATE INDEX "ligne_inventaires_entrepot_uuid_idx" on "ligne_inventaires"(
  "entrepot_uuid"
);
CREATE INDEX "ligne_inventaires_article_uuid_idx" on "ligne_inventaires"(
  "article_uuid"
);
CREATE INDEX "ligne_inventaires_inventaire_uuid_idx" on "ligne_inventaires"(
  "inventaire_uuid"
);
CREATE INDEX "ligne_ordre_production_m_p_s_ordre_production_m_p_uuid_idx" on "ligne_ordre_production_m_p_s"(
  "ordre_production_m_p_uuid"
);
CREATE INDEX "idx_792f04363d4ad68d6b71b76bc36596f0" on "ligne_ordre_production_marchandises"(
  "ordre_production_marchandise_uuid"
);
CREATE INDEX "ligne_proformas_article_uuid_idx" on "ligne_proformas"(
  "article_uuid"
);
CREATE INDEX "ligne_proformas_proforma_uuid_idx" on "ligne_proformas"(
  "proforma_uuid"
);
CREATE INDEX "lignes_avoirs_avoir_uuid_idx" on "lignes_avoirs"("avoir_uuid");
CREATE INDEX "lignes_avoirs_article_uuid_idx" on "lignes_avoirs"(
  "article_uuid"
);
CREATE INDEX "lignes_ecritures_ecriture_uuid_idx" on "lignes_ecritures"(
  "ecriture_uuid"
);
CREATE INDEX "lignes_entree_stock_production_uuid_idx" on "lignes_entree_stock"(
  "production_uuid"
);
CREATE INDEX "lignes_entree_stock_entrepot_uuid_idx" on "lignes_entree_stock"(
  "entrepot_uuid"
);
CREATE INDEX "lignes_entree_stock_entree_stock_uuid_idx" on "lignes_entree_stock"(
  "entree_stock_uuid"
);
CREATE INDEX "lignes_entree_stock_article_uuid_idx" on "lignes_entree_stock"(
  "article_uuid"
);
CREATE INDEX "lignes_entree_stock_categorie_uuid_idx" on "lignes_entree_stock"(
  "categorie_uuid"
);
CREATE INDEX "lignes_ordre_production_matiere_premiere_uuid_idx" on "lignes_ordre_production"(
  "matiere_premiere_uuid"
);
CREATE INDEX "lignes_ordre_production_ordre_production_uuid_idx" on "lignes_ordre_production"(
  "ordre_production_uuid"
);
CREATE INDEX "magasiniers_agence_uuid_idx" on "magasiniers"("agence_uuid");
CREATE INDEX "marchandises_responsable_uuid_idx" on "marchandises"(
  "responsable_uuid"
);
CREATE INDEX "marchandises_categorie_uuid_idx" on "marchandises"(
  "categorie_uuid"
);
CREATE INDEX "marchandises_produites_updated_by_uuid_idx" on "marchandises_produites"(
  "updated_by_uuid"
);
CREATE INDEX "marchandises_produites_created_by_uuid_idx" on "marchandises_produites"(
  "created_by_uuid"
);
CREATE INDEX "marchandises_produites_operateur_uuid_idx" on "marchandises_produites"(
  "operateur_uuid"
);
CREATE INDEX "marchandises_produites_marchandise_uuid_idx" on "marchandises_produites"(
  "marchandise_uuid"
);
CREATE INDEX "marchandises_produites_ordre_production_uuid_idx" on "marchandises_produites"(
  "ordre_production_uuid"
);
CREATE INDEX "matieres_premieres_responsable_uuid_idx" on "matieres_premieres"(
  "responsable_uuid"
);
CREATE INDEX "matieres_premieres_categorie_uuid_idx" on "matieres_premieres"(
  "categorie_uuid"
);
CREATE INDEX "matieres_premieres_produites_matiere_premiere_uuid_idx" on "matieres_premieres_produites"(
  "matiere_premiere_uuid"
);
CREATE INDEX "matieres_premieres_produites_ordre_production_m_p_uuid_idx" on "matieres_premieres_produites"(
  "ordre_production_m_p_uuid"
);
CREATE INDEX "mode_paiements_updated_by_uuid_idx" on "mode_paiements"(
  "updated_by_uuid"
);
CREATE INDEX "mode_paiements_created_by_uuid_idx" on "mode_paiements"(
  "created_by_uuid"
);
CREATE INDEX "motifs_remise_updated_by_uuid_idx" on "motifs_remise"(
  "updated_by_uuid"
);
CREATE INDEX "motifs_remise_created_by_uuid_idx" on "motifs_remise"(
  "created_by_uuid"
);
CREATE INDEX "mouvements_caisse_modified_by_uuid_idx" on "mouvements_caisse"(
  "modified_by_uuid"
);
CREATE INDEX "mouvements_caisse_caisse_uuid_idx" on "mouvements_caisse"(
  "caisse_uuid"
);
CREATE INDEX "mouvements_caisse_caissier_uuid_idx" on "mouvements_caisse"(
  "caissier_uuid"
);
CREATE INDEX "mouvements_caisse_caisse_destination_uuid_idx" on "mouvements_caisse"(
  "caisse_destination_uuid"
);
CREATE INDEX "mouvements_stock_production_utilisateur_uuid_idx" on "mouvements_stock_production"(
  "utilisateur_uuid"
);
CREATE INDEX "mouvements_stock_production_entrepot_uuid_idx" on "mouvements_stock_production"(
  "entrepot_uuid"
);
CREATE INDEX "mouvements_stock_production_article_uuid_idx" on "mouvements_stock_production"(
  "article_uuid"
);
CREATE INDEX "operations_bancaires_compte_bancaire_uuid_idx" on "operations_bancaires"(
  "compte_bancaire_uuid"
);
CREATE INDEX "ordre_production_m_p_s_responsable_uuid_idx" on "ordre_production_m_p_s"(
  "responsable_uuid"
);
CREATE INDEX "ordre_production_m_p_s_matiere_premiere_uuid_idx" on "ordre_production_m_p_s"(
  "matiere_premiere_uuid"
);
CREATE INDEX "ordre_production_marchandises_marchandise_uuid_idx" on "ordre_production_marchandises"(
  "marchandise_uuid"
);
CREATE INDEX "ordre_production_marchandises_responsable_uuid_idx" on "ordre_production_marchandises"(
  "responsable_uuid"
);
CREATE INDEX "ordre_production_marchandises_created_by_uuid_idx" on "ordre_production_marchandises"(
  "created_by_uuid"
);
CREATE INDEX "ordre_production_marchandises_updated_by_uuid_idx" on "ordre_production_marchandises"(
  "updated_by_uuid"
);
CREATE INDEX "ordres_production_responsable_uuid_idx" on "ordres_production"(
  "responsable_uuid"
);
CREATE INDEX "ordres_production_article_produit_uuid_idx" on "ordres_production"(
  "article_produit_uuid"
);
CREATE INDEX "paiements_facture_uuid_idx" on "paiements"("facture_uuid");
CREATE INDEX "paiements_facture_vente_direct_uuid_idx" on "paiements"(
  "facture_vente_direct_uuid"
);
CREATE INDEX "paiements_mode_paiement_uuid_idx" on "paiements"(
  "mode_paiement_uuid"
);
CREATE INDEX "paiements_valide_par_uuid_idx" on "paiements"("valide_par_uuid");
CREATE INDEX "paiements_utilisateur_uuid_idx" on "paiements"(
  "utilisateur_uuid"
);
CREATE INDEX "paiements_suivi_creance_uuid_idx" on "paiements"(
  "suivi_creance_uuid"
);
CREATE INDEX "productions_ordre_production_uuid_idx" on "productions"(
  "ordre_production_uuid"
);
CREATE INDEX "productions_article_uuid_idx" on "productions"("article_uuid");
CREATE INDEX "productions_responsable_uuid_idx" on "productions"(
  "responsable_uuid"
);
CREATE INDEX "productions_valide_par_uuid_idx" on "productions"(
  "valide_par_uuid"
);
CREATE INDEX "remise_motif_motif_remise_uuid_idx" on "remise_motif"(
  "motif_remise_uuid"
);
CREATE INDEX "remise_motif_remise_uuid_idx" on "remise_motif"("remise_uuid");
CREATE INDEX "remises_updated_by_uuid_idx" on "remises"("updated_by_uuid");
CREATE INDEX "remises_created_by_uuid_idx" on "remises"("created_by_uuid");
CREATE INDEX "roles_parent_uuid_idx" on "roles"("parent_uuid");
CREATE INDEX "series_lots_fournisseur_uuid_idx" on "series_lots"(
  "fournisseur_uuid"
);
CREATE INDEX "series_lots_matiere_premiere_uuid_idx" on "series_lots"(
  "matiere_premiere_uuid"
);
CREATE INDEX "sorties_stock_supprime_par_uuid_idx" on "sorties_stock"(
  "supprime_par_uuid"
);
CREATE INDEX "sorties_stock_modifie_par_uuid_idx" on "sorties_stock"(
  "modifie_par_uuid"
);
CREATE INDEX "sorties_stock_cree_par_uuid_idx" on "sorties_stock"(
  "cree_par_uuid"
);
CREATE INDEX "sorties_stock_entrepot_destination_uuid_idx" on "sorties_stock"(
  "entrepot_destination_uuid"
);
CREATE INDEX "sorties_stock_entrepot_uuid_idx" on "sorties_stock"(
  "entrepot_uuid"
);
CREATE INDEX "sorties_stock_valide_par_uuid_idx" on "sorties_stock"(
  "valide_par_uuid"
);
CREATE INDEX "sorties_stock_mp_matiere_premiere_uuid_idx" on "sorties_stock_mp"(
  "matiere_premiere_uuid"
);
CREATE INDEX "stock_production_entrepot_uuid_idx" on "stock_production"(
  "entrepot_uuid"
);
CREATE INDEX "stock_production_article_uuid_idx" on "stock_production"(
  "article_uuid"
);
CREATE INDEX "stocks_par_agence_entrepot_uuid_idx" on "stocks_par_agence"(
  "entrepot_uuid"
);
CREATE INDEX "stocks_par_agence_article_uuid_idx" on "stocks_par_agence"(
  "article_uuid"
);
CREATE INDEX "suivi_creance_actions_suivi_creance_uuid_idx" on "suivi_creance_actions"(
  "suivi_creance_uuid"
);
CREATE INDEX "taux_precomptes_updated_by_uuid_idx" on "taux_precomptes"(
  "updated_by_uuid"
);
CREATE INDEX "taux_precomptes_created_by_uuid_idx" on "taux_precomptes"(
  "created_by_uuid"
);
CREATE INDEX "taux_tvas_updated_by_uuid_idx" on "taux_tvas"("updated_by_uuid");
CREATE INDEX "taux_tvas_created_by_uuid_idx" on "taux_tvas"("created_by_uuid");
CREATE INDEX "types_avoir_updated_by_uuid_idx" on "types_avoir"(
  "updated_by_uuid"
);
CREATE INDEX "types_avoir_created_by_uuid_idx" on "types_avoir"(
  "created_by_uuid"
);
CREATE INDEX "user_permissions_assigned_by_uuid_idx" on "user_permissions"(
  "assigned_by_uuid"
);
CREATE INDEX "user_permissions_permission_uuid_idx" on "user_permissions"(
  "permission_uuid"
);
CREATE INDEX "user_permissions_user_uuid_idx" on "user_permissions"(
  "user_uuid"
);
CREATE INDEX "vendeurs_agence_uuid_idx" on "vendeurs"("agence_uuid");
CREATE INDEX "villes_updated_by_uuid_idx" on "villes"("updated_by_uuid");
CREATE INDEX "villes_created_by_uuid_idx" on "villes"("created_by_uuid");
CREATE INDEX "cond_sous_cond_idx" on "conditionnements"(
  "sous_conditionnement_id"
);
CREATE INDEX "cond_sous_cond_uuid_idx" on "conditionnements"(
  "sous_conditionnement_uuid"
);
CREATE TABLE IF NOT EXISTS "bons_commande"(
  "id" integer primary key autoincrement not null,
  "code_bon_commande" varchar not null,
  "reference_externe" varchar,
  "client_id" integer,
  "client_detail" varchar,
  "agence_id" integer,
  "commercial_id" integer,
  "acheteur" varchar,
  "vendeur_id" integer,
  "vendeur" varchar,
  "mode_paiement" varchar,
  "mode_paiement_id" integer,
  "remise" numeric not null default('0'),
  "escompte" numeric not null default('0'),
  "tva" numeric not null default('0'),
  "precompte" numeric not null default('0'),
  "acompte" numeric not null default('0'),
  "total_ht" numeric not null default('0'),
  "montant_ht" numeric not null default('0'),
  "montant_tva" numeric not null default('0'),
  "montant_precompte" numeric not null default('0'),
  "montant_ttc" numeric not null default('0'),
  "total_ttc" numeric not null default('0'),
  "date_bon_commande" date not null,
  "date_livraison_souhaitee" date,
  "commentaire" text,
  "conditions_paiement" text,
  "converti" tinyint(1) not null default('0'),
  "facture_id" integer,
  "statut" varchar not null default('en_attente'),
  "motif_annulation" varchar,
  "date_annulation" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  "proforma_id" integer,
  "commentaire_impression" text,
  "date_confirmation" datetime,
  "created_by" integer,
  "confirme_par" integer,
  "valide_par" integer,
  "annule_par" integer,
  "source_location_id" integer,
  "uuid" varchar,
  "annule_par_uuid" varchar,
  "valide_par_uuid" varchar,
  "confirme_par_uuid" varchar,
  "created_by_uuid" varchar,
  "facture_uuid" varchar,
  "mode_paiement_uuid" varchar,
  "vendeur_uuid" varchar,
  "commercial_uuid" varchar,
  "agence_uuid" varchar,
  "client_uuid" varchar,
  "proforma_uuid" varchar,
  "source_location_uuid" varchar,
  foreign key("annule_par") references users("id") on delete set null on update no action,
  foreign key("valide_par") references users("id") on delete set null on update no action,
  foreign key("confirme_par") references users("id") on delete set null on update no action,
  foreign key("created_by") references users("id") on delete set null on update no action,
  foreign key("facture_id") references factures("id") on delete set null on update no action,
  foreign key("mode_paiement_id") references mode_paiements("id") on delete set null on update no action,
  foreign key("vendeur_id") references vendeurs("id") on delete set null on update no action,
  foreign key("commercial_id") references commerciaux("id") on delete set null on update no action,
  foreign key("agence_id") references agences("id") on delete set null on update no action,
  foreign key("client_id") references clients("id") on delete set null on update no action,
  foreign key("proforma_id") references proformas("id") on delete set null on update no action
);
CREATE INDEX "bons_commande_agence_uuid_idx" on "bons_commande"("agence_uuid");
CREATE INDEX "bons_commande_annule_par_uuid_idx" on "bons_commande"(
  "annule_par_uuid"
);
CREATE INDEX "bons_commande_client_uuid_idx" on "bons_commande"("client_uuid");
CREATE UNIQUE INDEX "bons_commande_code_bon_commande_unique" on "bons_commande"(
  "code_bon_commande"
);
CREATE INDEX "bons_commande_commercial_uuid_idx" on "bons_commande"(
  "commercial_uuid"
);
CREATE INDEX "bons_commande_confirme_par_uuid_idx" on "bons_commande"(
  "confirme_par_uuid"
);
CREATE INDEX "bons_commande_created_by_uuid_idx" on "bons_commande"(
  "created_by_uuid"
);
CREATE INDEX "bons_commande_facture_uuid_idx" on "bons_commande"(
  "facture_uuid"
);
CREATE INDEX "bons_commande_mode_paiement_uuid_idx" on "bons_commande"(
  "mode_paiement_uuid"
);
CREATE INDEX "bons_commande_proforma_uuid_idx" on "bons_commande"(
  "proforma_uuid"
);
CREATE INDEX "bons_commande_source_location_id_index" on "bons_commande"(
  "source_location_id"
);
CREATE UNIQUE INDEX "bons_commande_uuid_unique" on "bons_commande"("uuid");
CREATE INDEX "bons_commande_valide_par_uuid_idx" on "bons_commande"(
  "valide_par_uuid"
);
CREATE INDEX "bons_commande_vendeur_uuid_idx" on "bons_commande"(
  "vendeur_uuid"
);
CREATE TABLE IF NOT EXISTS "bordereaux_livraison"(
  "id" integer primary key autoincrement not null,
  "numero_bordereau" varchar not null,
  "date_bordereau" date not null,
  "client_id" integer,
  "facture_id" integer,
  "adresse_livraison" text,
  "contact_livraison" varchar,
  "total_articles" integer not null,
  "montant_ht" numeric not null,
  "montant_ttc" numeric not null,
  "transporteur_id" integer,
  "date_livraison_prevue" date,
  "heure_livraison" time,
  "observations" text,
  "statut" varchar not null default('en_attente'),
  "valide_par" integer,
  "date_validation" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  "montant_tva" numeric not null default('0'),
  "agence_id" integer,
  "montant_precompte" numeric,
  "bon_commande_id" integer,
  "facture_normale_id" integer,
  "type_document" varchar,
  "annule_par" integer,
  "date_annulation" datetime,
  "motif_annulation" text,
  "commentaire_impression" text,
  "facture_vente_direct_id" integer,
  "cree_par" integer,
  "source_location_id" integer,
  "uuid" varchar,
  "cree_par_uuid" varchar,
  "facture_vente_direct_uuid" varchar,
  "facture_normale_uuid" varchar,
  "bon_commande_uuid" varchar,
  "agence_uuid" varchar,
  "valide_par_uuid" varchar,
  "transporteur_uuid" varchar,
  "facture_uuid" varchar,
  "annule_par_uuid" varchar,
  "client_uuid" varchar,
  "source_location_uuid" varchar,
  foreign key("cree_par") references users("id") on delete set null on update no action,
  foreign key("facture_vente_direct_id") references facture_vente_directs("id") on delete set null on update no action,
  foreign key("facture_normale_id") references factures("id") on delete set null on update no action,
  foreign key("bon_commande_id") references bons_commande("id") on delete set null on update no action,
  foreign key("agence_id") references agences("id") on delete set null on update no action,
  foreign key("valide_par") references users("id") on delete set null on update no action,
  foreign key("transporteur_id") references transporteurs("id") on delete set null on update no action,
  foreign key("facture_id") references facture_vente_directs("id") on delete set null on update no action,
  foreign key("annule_par") references users("id") on delete set null on update no action,
  foreign key("client_id") references clients("id") on delete set null on update no action
);
CREATE INDEX "bordereaux_livraison_agence_uuid_idx" on "bordereaux_livraison"(
  "agence_uuid"
);
CREATE INDEX "bordereaux_livraison_annule_par_uuid_idx" on "bordereaux_livraison"(
  "annule_par_uuid"
);
CREATE INDEX "bordereaux_livraison_bon_commande_uuid_idx" on "bordereaux_livraison"(
  "bon_commande_uuid"
);
CREATE INDEX "bordereaux_livraison_client_uuid_idx" on "bordereaux_livraison"(
  "client_uuid"
);
CREATE INDEX "bordereaux_livraison_cree_par_uuid_idx" on "bordereaux_livraison"(
  "cree_par_uuid"
);
CREATE INDEX "bordereaux_livraison_facture_normale_uuid_idx" on "bordereaux_livraison"(
  "facture_normale_uuid"
);
CREATE INDEX "bordereaux_livraison_facture_uuid_idx" on "bordereaux_livraison"(
  "facture_uuid"
);
CREATE INDEX "bordereaux_livraison_facture_vente_direct_uuid_idx" on "bordereaux_livraison"(
  "facture_vente_direct_uuid"
);
CREATE UNIQUE INDEX "bordereaux_livraison_numero_bordereau_unique" on "bordereaux_livraison"(
  "numero_bordereau"
);
CREATE INDEX "bordereaux_livraison_source_location_id_index" on "bordereaux_livraison"(
  "source_location_id"
);
CREATE INDEX "bordereaux_livraison_transporteur_uuid_idx" on "bordereaux_livraison"(
  "transporteur_uuid"
);
CREATE UNIQUE INDEX "bordereaux_livraison_uuid_unique" on "bordereaux_livraison"(
  "uuid"
);
CREATE INDEX "bordereaux_livraison_valide_par_uuid_idx" on "bordereaux_livraison"(
  "valide_par_uuid"
);
CREATE TABLE IF NOT EXISTS "factures"(
  "id" integer primary key autoincrement not null,
  "code_facture" varchar not null,
  "reference_externe" varchar,
  "client_id" integer,
  "client_detail" varchar,
  "agence_id" integer,
  "commercial_id" integer,
  "acheteur" varchar,
  "vendeur_id" integer,
  "vendeur" varchar,
  "mode_paiement" varchar,
  "mode_paiement_id" integer,
  "remise" numeric not null default('0'),
  "escompte" numeric not null default('0'),
  "tva" numeric not null default('0'),
  "precompte" numeric not null default('0'),
  "acompte" numeric not null default('0'),
  "total_ht" numeric not null default('0'),
  "montant_ht" numeric not null default('0'),
  "montant_tva" numeric not null default('0'),
  "montant_precompte" numeric not null default('0'),
  "montant_ttc" numeric not null default('0'),
  "total_ttc" numeric not null default('0'),
  "date_facture" date not null,
  "date_echeance" date,
  "commentaire" text,
  "conditions_paiement" text,
  "source_bordereau_id" integer,
  "source_proforma_id" integer,
  "source_bon_commande_id" integer,
  "statut" varchar not null default('en_attente'),
  "motif_annulation" varchar,
  "date_annulation" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  "avance" numeric not null default('0'),
  "dernier_versement" numeric,
  "date_dernier_versement" datetime,
  "commentaire_impression" text,
  "source_location_id" integer,
  "uuid" varchar,
  "source_bordereau_uuid" varchar,
  "mode_paiement_uuid" varchar,
  "vendeur_uuid" varchar,
  "commercial_uuid" varchar,
  "agence_uuid" varchar,
  "client_uuid" varchar,
  "source_proforma_uuid" varchar,
  "source_bon_commande_uuid" varchar,
  "source_location_uuid" varchar,
  foreign key("source_bordereau_id") references bordereaux_livraison("id") on delete set null on update no action,
  foreign key("mode_paiement_id") references mode_paiements("id") on delete set null on update no action,
  foreign key("vendeur_id") references vendeurs("id") on delete set null on update no action,
  foreign key("commercial_id") references commerciaux("id") on delete set null on update no action,
  foreign key("agence_id") references agences("id") on delete set null on update no action,
  foreign key("client_id") references clients("id") on delete set null on update no action
);
CREATE INDEX "factures_agence_uuid_idx" on "factures"("agence_uuid");
CREATE INDEX "factures_client_uuid_idx" on "factures"("client_uuid");
CREATE UNIQUE INDEX "factures_code_facture_unique" on "factures"(
  "code_facture"
);
CREATE INDEX "factures_commercial_uuid_idx" on "factures"("commercial_uuid");
CREATE INDEX "factures_mode_paiement_uuid_idx" on "factures"(
  "mode_paiement_uuid"
);
CREATE INDEX "factures_source_bordereau_uuid_idx" on "factures"(
  "source_bordereau_uuid"
);
CREATE INDEX "factures_source_location_id_index" on "factures"(
  "source_location_id"
);
CREATE UNIQUE INDEX "factures_uuid_unique" on "factures"("uuid");
CREATE INDEX "factures_vendeur_uuid_idx" on "factures"("vendeur_uuid");
CREATE TABLE IF NOT EXISTS "proformas"(
  "id" integer primary key autoincrement not null,
  "code_proforma" varchar not null,
  "reference_externe" varchar,
  "client_id" integer,
  "client_detail" varchar,
  "agence_id" integer,
  "commercial_id" integer,
  "acheteur" varchar,
  "vendeur_id" integer,
  "vendeur" varchar,
  "mode_paiement" varchar,
  "mode_paiement_id" integer,
  "remise" numeric not null default('0'),
  "escompte" numeric not null default('0'),
  "tva" numeric not null default('0'),
  "precompte" numeric not null default('0'),
  "acompte" numeric not null default('0'),
  "total_ht" numeric not null default('0'),
  "montant_ht" numeric not null default('0'),
  "montant_tva" numeric not null default('0'),
  "montant_precompte" numeric not null default('0'),
  "montant_ttc" numeric not null default('0'),
  "total_ttc" numeric not null default('0'),
  "date_proforma" date not null,
  "date_validite" date,
  "commentaire" text,
  "conditions_paiement" text,
  "converti" tinyint(1) not null default('0'),
  "facture_id" integer,
  "statut" varchar not null default('en_attente'),
  "motif_annulation" varchar,
  "date_annulation" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  "confirme_par" integer,
  "date_confirmation" datetime,
  "valide_par" integer,
  "date_validation" datetime,
  "annule_par" integer,
  "bon_commande_id" integer,
  "commentaire_impression" text,
  "created_by" integer,
  "remise_id" integer,
  "motif_remise_id" integer,
  "justification_remise" text,
  "source_location_id" integer,
  "uuid" varchar,
  "motif_remise_uuid" varchar,
  "remise_uuid" varchar,
  "bon_commande_uuid" varchar,
  "client_uuid" varchar,
  "agence_uuid" varchar,
  "commercial_uuid" varchar,
  "vendeur_uuid" varchar,
  "mode_paiement_uuid" varchar,
  "facture_uuid" varchar,
  "created_by_uuid" varchar,
  "source_location_uuid" varchar,
  foreign key("motif_remise_id") references motifs_remise("id") on delete set null on update no action,
  foreign key("remise_id") references remises("id") on delete set null on update no action,
  foreign key("bon_commande_id") references bons_commande("id") on delete set null on update no action,
  foreign key("client_id") references clients("id") on delete set null on update no action,
  foreign key("agence_id") references agences("id") on delete set null on update no action,
  foreign key("commercial_id") references commerciaux("id") on delete set null on update no action,
  foreign key("vendeur_id") references vendeurs("id") on delete set null on update no action,
  foreign key("mode_paiement_id") references mode_paiements("id") on delete set null on update no action,
  foreign key("facture_id") references factures("id") on delete set null on update no action,
  foreign key("created_by") references users("id") on delete set null on update no action
);
CREATE INDEX "proformas_agence_uuid_idx" on "proformas"("agence_uuid");
CREATE INDEX "proformas_bon_commande_uuid_idx" on "proformas"(
  "bon_commande_uuid"
);
CREATE INDEX "proformas_client_uuid_idx" on "proformas"("client_uuid");
CREATE UNIQUE INDEX "proformas_code_proforma_unique" on "proformas"(
  "code_proforma"
);
CREATE INDEX "proformas_commercial_uuid_idx" on "proformas"("commercial_uuid");
CREATE INDEX "proformas_created_by_uuid_idx" on "proformas"("created_by_uuid");
CREATE INDEX "proformas_facture_uuid_idx" on "proformas"("facture_uuid");
CREATE INDEX "proformas_mode_paiement_uuid_idx" on "proformas"(
  "mode_paiement_uuid"
);
CREATE INDEX "proformas_motif_remise_uuid_idx" on "proformas"(
  "motif_remise_uuid"
);
CREATE INDEX "proformas_remise_uuid_idx" on "proformas"("remise_uuid");
CREATE INDEX "proformas_source_location_id_index" on "proformas"(
  "source_location_id"
);
CREATE UNIQUE INDEX "proformas_uuid_unique" on "proformas"("uuid");
CREATE INDEX "proformas_vendeur_uuid_idx" on "proformas"("vendeur_uuid");
CREATE TABLE IF NOT EXISTS "database_migrations_history"(
  "id" integer primary key autoincrement not null,
  "agence_id" integer,
  "agence_identifiant" varchar,
  "date_migration" date not null,
  "date_execution" date not null,
  "statut" varchar not null default('en_cours'),
  "nombre_tables" integer not null default('0'),
  "nombre_enregistrements" integer not null default('0'),
  "tables_migrees" text,
  "erreurs" text,
  "details" text,
  "debut_migration" datetime,
  "fin_migration" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  "agence_uuid" varchar
);
CREATE INDEX "database_migrations_history_agence_id_date_migration_index" on "database_migrations_history"(
  "agence_id",
  "date_migration"
);
CREATE INDEX "database_migrations_history_date_execution_index" on "database_migrations_history"(
  "date_execution"
);
CREATE INDEX "database_migrations_history_statut_index" on "database_migrations_history"(
  "statut"
);
CREATE UNIQUE INDEX "unique_agence_date_migration" on "database_migrations_history"(
  "agence_id",
  "date_migration",
  "date_execution"
);
CREATE TABLE IF NOT EXISTS "ligne_location_prolongations"(
  "id" integer primary key autoincrement not null,
  "location_prolongation_id" integer,
  "article_id" integer,
  "nom" varchar not null,
  "description" text,
  "quantite" numeric not null default('1'),
  "unite" varchar,
  "type_unite" varchar not null default('piece'),
  "multiplicateur" numeric not null default('1'),
  "type_article_location" varchar not null default('retournable'),
  "prix_unitaire_ht" numeric not null default('0'),
  "remise" numeric not null default('0'),
  "taux_tva" numeric not null default('0'),
  "total_ligne_ht" numeric not null default('0'),
  "total_ligne_ttc" numeric not null default('0'),
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "location_prolongation_uuid" varchar,
  "article_uuid" varchar
);
CREATE UNIQUE INDEX "ligne_location_prolongations_uuid_unique" on "ligne_location_prolongations"(
  "uuid"
);
CREATE INDEX "llpro_prolongation_idx" on "ligne_location_prolongations"(
  "location_prolongation_id"
);
CREATE TABLE IF NOT EXISTS "ligne_location_retours"(
  "id" integer primary key autoincrement not null,
  "location_retour_id" integer,
  "ligne_location_id" integer,
  "article_id" integer,
  "nom" varchar not null,
  "qte_attendue" numeric not null default('0'),
  "qte_retournee" numeric not null default('0'),
  "qte_endommagee" numeric not null default('0'),
  "qte_perdue" numeric not null default('0'),
  "etat" varchar not null default('ok'),
  "decision" varchar,
  "stock_reintegre" tinyint(1) not null default('0'),
  "commentaire" text,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "location_retour_uuid" varchar,
  "ligne_location_uuid" varchar,
  "article_uuid" varchar
);
CREATE UNIQUE INDEX "ligne_location_retours_uuid_unique" on "ligne_location_retours"(
  "uuid"
);
CREATE INDEX "llret_retour_idx" on "ligne_location_retours"(
  "location_retour_id"
);
CREATE TABLE IF NOT EXISTS "ligne_locations"(
  "id" integer primary key autoincrement not null,
  "location_id" integer,
  "article_id" integer,
  "nom" varchar not null,
  "description" text,
  "quantite" numeric not null default('1'),
  "unite" varchar,
  "type_unite" varchar not null default('piece'),
  "multiplicateur" numeric not null default('1'),
  "type_article_location" varchar not null default('retournable'),
  "base_facturation" varchar not null default('article'),
  "duree_facturee" numeric not null default('1'),
  "prix_unitaire_ht" numeric not null default('0'),
  "remise" numeric not null default('0'),
  "taux_tva" numeric not null default('0'),
  "total_ligne_ht" numeric not null default('0'),
  "total_ligne_ttc" numeric not null default('0'),
  "qte_sortie" numeric not null default('0'),
  "qte_retournee_ok" numeric not null default('0'),
  "qte_endommagee" numeric not null default('0'),
  "qte_perdue" numeric not null default('0'),
  "qte_consommee" numeric not null default('0'),
  "statut_retour" varchar not null default('en_location'),
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "location_uuid" varchar,
  "article_uuid" varchar
);
CREATE UNIQUE INDEX "ligne_locations_uuid_unique" on "ligne_locations"("uuid");
CREATE INDEX "lloc_loc_type_idx" on "ligne_locations"(
  "location_id",
  "type_article_location"
);
CREATE TABLE IF NOT EXISTS "livraison_point_articles"(
  "id" integer primary key autoincrement not null,
  "livraison_point_id" integer,
  "ligne_livraison_id" integer,
  "article_id" integer,
  "quantite" integer not null,
  "quantite_livree" integer,
  "type_unite" varchar,
  "conditionnement" varchar,
  "multiplicateur" numeric,
  "remarques" text,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "livraison_point_uuid" varchar,
  "ligne_livraison_uuid" varchar,
  "article_uuid" varchar
);
CREATE INDEX "livraison_point_articles_article_id_index" on "livraison_point_articles"(
  "article_id"
);
CREATE UNIQUE INDEX "livraison_point_articles_uuid_unique" on "livraison_point_articles"(
  "uuid"
);
CREATE UNIQUE INDEX "uq_point_ligne" on "livraison_point_articles"(
  "livraison_point_id",
  "ligne_livraison_id"
);
CREATE TABLE IF NOT EXISTS "livraison_points"(
  "id" integer primary key autoincrement not null,
  "livraison_id" integer,
  "ordre" integer not null default('1'),
  "libelle" varchar not null,
  "adresse" text,
  "contact" varchar,
  "date_prevue" datetime,
  "notes" text,
  "statut" varchar not null default('en_attente'),
  "latitude" numeric,
  "longitude" numeric,
  "precision_metres" integer,
  "rapport" text,
  "receptionnaire" varchar,
  "signature_client" text,
  "date_validation" datetime,
  "valide_par" integer,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "livraison_uuid" varchar
);
CREATE INDEX "livraison_points_livraison_id_ordre_index" on "livraison_points"(
  "livraison_id",
  "ordre"
);
CREATE INDEX "livraison_points_livraison_id_statut_index" on "livraison_points"(
  "livraison_id",
  "statut"
);
CREATE UNIQUE INDEX "livraison_points_uuid_unique" on "livraison_points"(
  "uuid"
);
CREATE TABLE IF NOT EXISTS "livraison_positions"(
  "id" integer primary key autoincrement not null,
  "livraison_id" integer,
  "livraison_point_id" integer,
  "user_id" integer,
  "action" varchar not null,
  "latitude" numeric,
  "longitude" numeric,
  "precision_metres" integer,
  "derogation" tinyint(1) not null default('0'),
  "motif_derogation" text,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "livraison_uuid" varchar,
  "livraison_point_uuid" varchar,
  "user_uuid" varchar
);
CREATE INDEX "livraison_positions_livraison_id_action_index" on "livraison_positions"(
  "livraison_id",
  "action"
);
CREATE UNIQUE INDEX "livraison_positions_uuid_unique" on "livraison_positions"(
  "uuid"
);
CREATE TABLE IF NOT EXISTS "livraisons"(
  "id" integer primary key autoincrement not null,
  "code_livraison" varchar not null,
  "date_livraison" date not null,
  "client_id" integer,
  "facture_id" integer,
  "type_livraison" varchar not null,
  "adresse_livraison" text not null,
  "contact_livraison" varchar not null,
  "transporteur_id" integer,
  "date_prevue" date not null,
  "heure_prevue" time,
  "date_effective" date,
  "heure_effective" time,
  "observations" text,
  "statut" varchar not null default('en_preparation'),
  "signature_livreur" text,
  "signature_client" text,
  "remarques_livraison" text,
  "created_at" datetime,
  "updated_at" datetime,
  "bordereau_id" integer,
  "date_debut" datetime,
  "annule_par" integer,
  "date_annulation" datetime,
  "motif_annulation" text,
  "commentaire_impression" text,
  "commence_par" integer,
  "termine_par" integer,
  "mode_livraison" varchar not null default('directe'),
  "geolocalisation" tinyint(1) not null default('0'),
  "tournee_id" integer,
  "ordre_tournee" integer,
  "rapport_livraison" text,
  "receptionnaire" varchar,
  "uuid" varchar,
  "termine_par_uuid" varchar,
  "commence_par_uuid" varchar,
  "annule_par_uuid" varchar,
  "bordereau_uuid" varchar,
  "transporteur_uuid" varchar,
  "client_uuid" varchar,
  "tournee_uuid" varchar,
  "facture_uuid" varchar,
  foreign key("termine_par") references users("id") on delete set null on update no action,
  foreign key("commence_par") references users("id") on delete set null on update no action,
  foreign key("annule_par") references users("id") on delete set null on update no action,
  foreign key("bordereau_id") references bordereaux_livraison("id") on delete set null on update no action,
  foreign key("transporteur_id") references transporteurs("id") on delete set null on update no action,
  foreign key("client_id") references clients("id") on delete set null on update no action
);
CREATE INDEX "livraisons_annule_par_uuid_idx" on "livraisons"(
  "annule_par_uuid"
);
CREATE INDEX "livraisons_bordereau_uuid_idx" on "livraisons"("bordereau_uuid");
CREATE INDEX "livraisons_client_uuid_idx" on "livraisons"("client_uuid");
CREATE INDEX "livraisons_commence_par_uuid_idx" on "livraisons"(
  "commence_par_uuid"
);
CREATE INDEX "livraisons_termine_par_uuid_idx" on "livraisons"(
  "termine_par_uuid"
);
CREATE INDEX "livraisons_tournee_id_index" on "livraisons"("tournee_id");
CREATE INDEX "livraisons_transporteur_uuid_idx" on "livraisons"(
  "transporteur_uuid"
);
CREATE UNIQUE INDEX "livraisons_uuid_unique" on "livraisons"("uuid");
CREATE TABLE IF NOT EXISTS "location_prolongations"(
  "id" integer primary key autoincrement not null,
  "code_prolongation" varchar not null,
  "location_id" integer,
  "type" varchar not null default('prorogation'),
  "reference_location" varchar,
  "date_fin_avant" datetime,
  "date_fin_apres" datetime,
  "jours_prolongation" numeric not null default('0'),
  "motif" text,
  "empechement" varchar,
  "impact_financier" tinyint(1) not null default('0'),
  "ajoute_articles" tinyint(1) not null default('0'),
  "mode_facturation" varchar,
  "details_calcul" text,
  "montant_ht" numeric not null default('0'),
  "montant_tva" numeric not null default('0'),
  "montant_ttc" numeric not null default('0'),
  "facture_id" integer,
  "statut" varchar not null default('brouillon'),
  "created_by" integer,
  "valide_par" integer,
  "date_validation" datetime,
  "commentaire" text,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "location_uuid" varchar,
  "facture_uuid" varchar,
  "date_echeance" date
);
CREATE UNIQUE INDEX "location_prolongations_code_prolongation_unique" on "location_prolongations"(
  "code_prolongation"
);
CREATE UNIQUE INDEX "location_prolongations_uuid_unique" on "location_prolongations"(
  "uuid"
);
CREATE INDEX "lpro_loc_type_stat_idx" on "location_prolongations"(
  "location_id",
  "type",
  "statut"
);
CREATE TABLE IF NOT EXISTS "location_retours"(
  "id" integer primary key autoincrement not null,
  "code_retour" varchar not null,
  "location_id" integer,
  "agence_id" integer,
  "client_id" integer,
  "date_retour" datetime not null,
  "type_retour" varchar not null default('partiel'),
  "statut" varchar not null default('brouillon'),
  "rapport_reception" text,
  "empechement_type" varchar,
  "empechement_details" text,
  "jours_prolongation_empechement" numeric not null default('0'),
  "prolongation_id" integer,
  "has_anomalie" tinyint(1) not null default('0'),
  "anomalie_details" text,
  "facture_anomalie_id" integer,
  "receptionne_par" integer,
  "created_by" integer,
  "commentaire" text,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "location_uuid" varchar,
  "agence_uuid" varchar,
  "client_uuid" varchar,
  "prolongation_uuid" varchar,
  "facture_anomalie_uuid" varchar
);
CREATE UNIQUE INDEX "location_retours_code_retour_unique" on "location_retours"(
  "code_retour"
);
CREATE UNIQUE INDEX "location_retours_uuid_unique" on "location_retours"(
  "uuid"
);
CREATE INDEX "lret_loc_stat_date_idx" on "location_retours"(
  "location_id",
  "statut",
  "date_retour"
);
CREATE TABLE IF NOT EXISTS "locations"(
  "id" integer primary key autoincrement not null,
  "code_location" varchar not null,
  "reference_externe" varchar,
  "client_id" integer,
  "client_detail" varchar,
  "agence_id" integer,
  "commercial_id" integer,
  "acheteur" varchar,
  "vendeur_id" integer,
  "vendeur" varchar,
  "mode_paiement_id" integer,
  "mode_paiement" varchar,
  "date_location" date not null,
  "date_debut" datetime,
  "date_fin_prevue" datetime,
  "date_fin_effective" datetime,
  "duree_valeur" numeric,
  "duree_unite" varchar,
  "lieu_nom" varchar,
  "adresse_location" text,
  "ville_id" integer,
  "contact_sur_place" varchar,
  "telephone_sur_place" varchar,
  "instructions_lieu" text,
  "mode_facturation" varchar not null default('par_article'),
  "detail_mode_facturation" text,
  "prorata_actif" tinyint(1) not null default('0'),
  "prorata_base" varchar,
  "tarif_global_ht" numeric not null default('0'),
  "tarif_journalier_ht" numeric not null default('0'),
  "distance_km" numeric,
  "tarif_distance_ht" numeric not null default('0'),
  "remise" numeric not null default('0'),
  "escompte" numeric not null default('0'),
  "tva" numeric not null default('0'),
  "precompte" numeric not null default('0'),
  "acompte" numeric not null default('0'),
  "montant_ht" numeric not null default('0'),
  "montant_tva" numeric not null default('0'),
  "montant_precompte" numeric not null default('0'),
  "montant_ttc" numeric not null default('0'),
  "total_ht" numeric not null default('0'),
  "total_ttc" numeric not null default('0'),
  "caution_active" tinyint(1) not null default('0'),
  "montant_caution" numeric not null default('0'),
  "type_caution" varchar,
  "statut_caution" varchar not null default('non_requise'),
  "date_encaissement_caution" date,
  "date_restitution_caution" date,
  "montant_caution_retenu" numeric not null default('0'),
  "motif_retenue_caution" varchar,
  "facture_id" integer,
  "proforma_id" integer,
  "bon_commande_id" integer,
  "bordereau_livraison_id" integer,
  "statut" varchar not null default('brouillon'),
  "date_validation" datetime,
  "valide_par" integer,
  "motif_annulation" varchar,
  "date_annulation" datetime,
  "annule_par" integer,
  "created_by" integer,
  "commentaire" text,
  "commentaire_impression" text,
  "conditions_paiement" text,
  "created_at" datetime,
  "updated_at" datetime,
  "motif_fin" varchar,
  "uuid" varchar,
  "client_uuid" varchar,
  "agence_uuid" varchar,
  "commercial_uuid" varchar,
  "vendeur_uuid" varchar,
  "mode_paiement_uuid" varchar,
  "ville_uuid" varchar,
  "facture_uuid" varchar,
  "proforma_uuid" varchar,
  "bon_commande_uuid" varchar,
  "bordereau_livraison_uuid" varchar,
  "ville_libre" varchar,
  "date_echeance" date
);
CREATE INDEX "locations_client_id_agence_id_index" on "locations"(
  "client_id",
  "agence_id"
);
CREATE UNIQUE INDEX "locations_code_location_unique" on "locations"(
  "code_location"
);
CREATE INDEX "locations_statut_date_location_index" on "locations"(
  "statut",
  "date_location"
);
CREATE UNIQUE INDEX "locations_uuid_unique" on "locations"("uuid");
CREATE TABLE IF NOT EXISTS "tournees"(
  "id" integer primary key autoincrement not null,
  "code_tournee" varchar not null,
  "date_tournee" date not null,
  "agence_id" integer,
  "transporteur_id" integer,
  "statut" varchar not null default('brouillon'),
  "geolocalisation" tinyint(1) not null default('0'),
  "observations" text,
  "date_debut" datetime,
  "date_effective" datetime,
  "commence_par" integer,
  "termine_par" integer,
  "annule_par" integer,
  "date_annulation" datetime,
  "motif_annulation" text,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "agence_uuid" varchar,
  "transporteur_uuid" varchar
);
CREATE UNIQUE INDEX "tournees_code_tournee_unique" on "tournees"(
  "code_tournee"
);
CREATE UNIQUE INDEX "tournees_uuid_unique" on "tournees"("uuid");
CREATE TABLE IF NOT EXISTS "user_presences"(
  "session_hash" varchar not null,
  "user_id" integer,
  "connected_at" datetime not null,
  "last_seen_at" datetime not null,
  "uuid" varchar,
  "user_uuid" varchar,
  primary key("session_hash")
);
CREATE INDEX "user_presences_last_seen_at_index" on "user_presences"(
  "last_seen_at"
);
CREATE INDEX "user_presences_user_id_index" on "user_presences"("user_id");
CREATE UNIQUE INDEX "user_presences_uuid_unique" on "user_presences"("uuid");
CREATE TABLE IF NOT EXISTS "lignes_bordereau_livraison"(
  "id" integer primary key autoincrement not null,
  "bordereau_livraison_id" integer not null,
  "article_id" integer,
  "quantite_commande" integer not null,
  "quantite_livree" integer not null default('0'),
  "quantite_partielle" integer not null,
  "prix_unitaire" numeric not null,
  "montant_ht" numeric not null,
  "montant_tva" numeric not null,
  "montant_ttc" numeric not null,
  "created_at" datetime,
  "updated_at" datetime,
  "taux_tva" numeric,
  "montant_precompte" numeric,
  "type_unite" varchar not null default('pack'),
  "conditionnement" varchar,
  "multiplicateur" numeric not null default('1'),
  "uuid" varchar,
  "article_uuid" varchar,
  "bordereau_livraison_uuid" varchar,
  foreign key("article_id") references articles("id") on delete cascade on update no action,
  foreign key("bordereau_livraison_id") references bordereaux_livraison("id") on delete cascade on update no action
);
CREATE INDEX "lignes_bordereau_livraison_article_uuid_idx" on "lignes_bordereau_livraison"(
  "article_uuid"
);
CREATE INDEX "lignes_bordereau_livraison_bordereau_livraison_uuid_idx" on "lignes_bordereau_livraison"(
  "bordereau_livraison_uuid"
);
CREATE UNIQUE INDEX "lignes_bordereau_livraison_uuid_unique" on "lignes_bordereau_livraison"(
  "uuid"
);
CREATE TABLE IF NOT EXISTS "lignes_livraison"(
  "id" integer primary key autoincrement not null,
  "livraison_id" integer not null,
  "article_id" integer,
  "quantite" integer not null,
  "conditionnement" varchar,
  "statut" varchar not null default('en_preparation'),
  "remarques" text,
  "created_at" datetime,
  "updated_at" datetime,
  "type_unite" varchar not null default('pack'),
  "multiplicateur" numeric not null default('1'),
  "quantite_livree" integer,
  "uuid" varchar,
  "article_uuid" varchar,
  "livraison_uuid" varchar,
  foreign key("article_id") references articles("id") on delete cascade on update no action,
  foreign key("livraison_id") references livraisons("id") on delete cascade on update no action
);
CREATE INDEX "lignes_livraison_article_uuid_idx" on "lignes_livraison"(
  "article_uuid"
);
CREATE INDEX "lignes_livraison_livraison_uuid_idx" on "lignes_livraison"(
  "livraison_uuid"
);
CREATE UNIQUE INDEX "lignes_livraison_uuid_unique" on "lignes_livraison"(
  "uuid"
);
CREATE TABLE IF NOT EXISTS "lignes_sorties_stock"(
  "id" integer primary key autoincrement not null,
  "sortie_stock_id" integer,
  "article_id" integer,
  "quantite" integer not null,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "article_uuid" varchar,
  "sortie_stock_uuid" varchar,
  foreign key("sortie_stock_id") references sorties_stock("id") on delete cascade on update no action,
  foreign key("article_id") references articles("id") on delete cascade on update no action
);
CREATE INDEX "lignes_sorties_stock_article_uuid_idx" on "lignes_sorties_stock"(
  "article_uuid"
);
CREATE INDEX "lignes_sorties_stock_sortie_stock_uuid_idx" on "lignes_sorties_stock"(
  "sortie_stock_uuid"
);
CREATE UNIQUE INDEX "lignes_sorties_stock_uuid_unique" on "lignes_sorties_stock"(
  "uuid"
);
CREATE TABLE IF NOT EXISTS "mouvements_stock"(
  "id" integer primary key autoincrement not null,
  "type" varchar not null,
  "date" date not null,
  "numero" varchar not null,
  "article_id" integer,
  "agence_id" integer,
  "quantite" integer not null,
  "prix_unitaire" numeric,
  "montant_total_ht" numeric,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "agence_uuid" varchar,
  "article_uuid" varchar,
  foreign key("agence_id") references agences("id") on delete set null on update no action,
  foreign key("article_id") references articles("id") on delete cascade on update no action
);
CREATE INDEX "mouvements_stock_agence_uuid_idx" on "mouvements_stock"(
  "agence_uuid"
);
CREATE INDEX "mouvements_stock_article_uuid_idx" on "mouvements_stock"(
  "article_uuid"
);
CREATE UNIQUE INDEX "mouvements_stock_uuid_unique" on "mouvements_stock"(
  "uuid"
);
CREATE TABLE IF NOT EXISTS "role_permissions"(
  "id" integer primary key autoincrement not null,
  "role_id" integer,
  "permission_id" integer not null,
  "granted" tinyint(1) not null default('1'),
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "permission_uuid" varchar,
  "role_uuid" varchar,
  foreign key("permission_id") references permissions("id") on delete cascade on update no action,
  foreign key("role_id") references roles("id") on delete cascade on update no action
);
CREATE INDEX "role_permissions_permission_uuid_idx" on "role_permissions"(
  "permission_uuid"
);
CREATE INDEX "role_permissions_role_id_permission_id_index" on "role_permissions"(
  "role_id",
  "permission_id"
);
CREATE UNIQUE INDEX "role_permissions_role_id_permission_id_unique" on "role_permissions"(
  "role_id",
  "permission_id"
);
CREATE INDEX "role_permissions_role_uuid_idx" on "role_permissions"(
  "role_uuid"
);
CREATE UNIQUE INDEX "role_permissions_uuid_unique" on "role_permissions"(
  "uuid"
);
CREATE TABLE IF NOT EXISTS "user_roles"(
  "id" integer primary key autoincrement not null,
  "user_id" integer,
  "role_id" integer not null,
  "assigned_by" integer,
  "assigned_at" datetime not null default(CURRENT_TIMESTAMP),
  "expires_at" datetime,
  "is_active" tinyint(1) not null default('1'),
  "metadata" text,
  "created_at" datetime,
  "updated_at" datetime,
  "uuid" varchar,
  "assigned_by_uuid" varchar,
  "role_uuid" varchar,
  "user_uuid" varchar,
  foreign key("assigned_by") references users("id") on delete set null on update no action,
  foreign key("role_id") references roles("id") on delete cascade on update no action,
  foreign key("user_id") references users("id") on delete cascade on update no action
);
CREATE INDEX "user_roles_assigned_by_assigned_at_index" on "user_roles"(
  "assigned_by",
  "assigned_at"
);
CREATE INDEX "user_roles_assigned_by_uuid_idx" on "user_roles"(
  "assigned_by_uuid"
);
CREATE INDEX "user_roles_role_uuid_idx" on "user_roles"("role_uuid");
CREATE INDEX "user_roles_user_id_role_id_index" on "user_roles"(
  "user_id",
  "role_id"
);
CREATE UNIQUE INDEX "user_roles_user_id_role_id_unique" on "user_roles"(
  "user_id",
  "role_id"
);
CREATE INDEX "user_roles_user_uuid_idx" on "user_roles"("user_uuid");
CREATE UNIQUE INDEX "user_roles_uuid_unique" on "user_roles"("uuid");
CREATE TABLE IF NOT EXISTS "suivi_creances"(
  "id" integer primary key autoincrement not null,
  "facture_id" integer not null,
  "client_id" integer not null,
  "montant_initial" numeric not null,
  "acompte_initial" numeric not null default('0'),
  "montant_restant" numeric not null,
  "pourcentage_paye" numeric not null default('0'),
  "statut_suivi" varchar not null default('actif'),
  "date_dernier_paiement" date,
  "date_derniere_relance" date,
  "nombre_relances" integer not null default('0'),
  "nombre_rappel" integer not null default('0'),
  "commentaires_suivi" text,
  "created_at" datetime,
  "updated_at" datetime,
  "reference" varchar,
  "uuid" varchar,
  "client_uuid" varchar,
  "facture_uuid" varchar,
  foreign key("client_id") references clients("id") on delete cascade on update no action,
  foreign key("facture_id") references facture_vente_directs("id") on delete cascade on update no action
);
CREATE INDEX "suivi_creances_client_id_index" on "suivi_creances"("client_id");
CREATE INDEX "suivi_creances_client_uuid_idx" on "suivi_creances"(
  "client_uuid"
);
CREATE INDEX "suivi_creances_date_dernier_paiement_index" on "suivi_creances"(
  "date_dernier_paiement"
);
CREATE INDEX "suivi_creances_facture_id_index" on "suivi_creances"(
  "facture_id"
);
CREATE INDEX "suivi_creances_facture_uuid_idx" on "suivi_creances"(
  "facture_uuid"
);
CREATE UNIQUE INDEX "suivi_creances_reference_unique" on "suivi_creances"(
  "reference"
);
CREATE INDEX "suivi_creances_statut_suivi_index" on "suivi_creances"(
  "statut_suivi"
);
CREATE UNIQUE INDEX "suivi_creances_uuid_unique" on "suivi_creances"("uuid");
CREATE TABLE IF NOT EXISTS "exploitation_sites"(
  "id" integer primary key autoincrement not null,
  "uuid" varchar not null,
  "type" varchar not null,
  "libelle" varchar not null,
  "localisation" varchar,
  "actif" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime
);
CREATE INDEX "exploitation_sites_actif_type_index" on "exploitation_sites"(
  "actif",
  "type"
);
CREATE UNIQUE INDEX "exploitation_sites_uuid_unique" on "exploitation_sites"(
  "uuid"
);
CREATE TABLE IF NOT EXISTS "exploitations"(
  "id" integer primary key autoincrement not null,
  "uuid" varchar not null,
  "numero" varchar not null,
  "site_id" integer,
  "site_uuid" varchar,
  "agence_id" integer,
  "agence_uuid" varchar,
  "intitule" varchar not null,
  "description" text,
  "date_debut" date not null,
  "date_fin_prevue" date not null,
  "date_fin_reelle" date,
  "quantite_totale" numeric not null,
  "unite" varchar not null,
  "statut" varchar not null default 'brouillon',
  "demarre_le" datetime,
  "close_le" datetime,
  "annule_le" datetime,
  "motif_annulation" text,
  "created_by" integer,
  "validated_by" integer,
  "created_at" datetime,
  "updated_at" datetime
);
CREATE INDEX "exploitations_statut_date_debut_index" on "exploitations"(
  "statut",
  "date_debut"
);
CREATE INDEX "exploitations_site_id_agence_id_index" on "exploitations"(
  "site_id",
  "agence_id"
);
CREATE UNIQUE INDEX "exploitations_uuid_unique" on "exploitations"("uuid");
CREATE UNIQUE INDEX "exploitations_numero_unique" on "exploitations"("numero");
CREATE TABLE IF NOT EXISTS "exploitation_lignes"(
  "id" integer primary key autoincrement not null,
  "uuid" varchar not null,
  "exploitation_id" integer not null,
  "exploitation_uuid" varchar not null,
  "bien_id" integer not null,
  "bien_uuid" varchar not null,
  "unite" varchar not null,
  "quantite_prevue" numeric not null,
  "quantite_consommee" numeric not null default '0',
  "quantite_restante" numeric not null default '0',
  "statut" varchar not null default 'en_attente',
  "created_at" datetime,
  "updated_at" datetime
);
CREATE INDEX "exploitation_lignes_exploitation_id_bien_id_index" on "exploitation_lignes"(
  "exploitation_id",
  "bien_id"
);
CREATE UNIQUE INDEX "exploitation_lignes_uuid_unique" on "exploitation_lignes"(
  "uuid"
);
CREATE INDEX "sorties_stock_exploitation_idx" on "sorties_stock"(
  "exploitation_uuid",
  "exploitation_ligne_uuid"
);
CREATE TABLE IF NOT EXISTS "exploitation_bs_lignes"(
  "id" integer primary key autoincrement not null,
  "uuid" varchar not null,
  "sortie_stock_id" integer not null,
  "sortie_stock_uuid" varchar not null,
  "exploitation_ligne_id" integer not null,
  "exploitation_ligne_uuid" varchar not null,
  "quantite" numeric not null,
  "created_at" datetime,
  "updated_at" datetime
);
CREATE INDEX "ebl_sortie_ligne_idx" on "exploitation_bs_lignes"(
  "sortie_stock_id",
  "exploitation_ligne_id"
);
CREATE UNIQUE INDEX "exploitation_bs_lignes_uuid_unique" on "exploitation_bs_lignes"(
  "uuid"
);
CREATE TABLE IF NOT EXISTS "tache_utilisateur"(
  "id" integer primary key autoincrement not null,
  "uuid" varchar not null,
  "tache_id" integer not null,
  "tache_uuid" varchar not null,
  "user_id" integer not null,
  "user_uuid" varchar not null,
  "role" varchar not null default 'executant',
  "created_at" datetime,
  "updated_at" datetime
);
CREATE UNIQUE INDEX "tache_utilisateur_tache_uuid_user_uuid_unique" on "tache_utilisateur"(
  "tache_uuid",
  "user_uuid"
);
CREATE INDEX "tache_utilisateur_user_uuid_index" on "tache_utilisateur"(
  "user_uuid"
);
CREATE UNIQUE INDEX "tache_utilisateur_uuid_unique" on "tache_utilisateur"(
  "uuid"
);
CREATE TABLE IF NOT EXISTS "tache_articles"(
  "id" integer primary key autoincrement not null,
  "uuid" varchar not null,
  "tache_id" integer not null,
  "tache_uuid" varchar not null,
  "article_id" integer not null,
  "article_uuid" varchar not null,
  "quantite_prevue" numeric not null default '0',
  "quantite_consommee" numeric not null default '0',
  "quantite_retournee" numeric not null default '0',
  "retourner_en_fin" tinyint(1) not null default '0',
  "unite" varchar,
  "sortie_stock_id" integer,
  "sortie_stock_uuid" varchar,
  "entree_stock_retour_id" integer,
  "entree_stock_retour_uuid" varchar,
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime
);
CREATE UNIQUE INDEX "tache_articles_tache_uuid_article_uuid_unique" on "tache_articles"(
  "tache_uuid",
  "article_uuid"
);
CREATE INDEX "tache_articles_article_uuid_index" on "tache_articles"(
  "article_uuid"
);
CREATE UNIQUE INDEX "tache_articles_uuid_unique" on "tache_articles"("uuid");
CREATE TABLE IF NOT EXISTS "rapports_cloture"(
  "id" integer primary key autoincrement not null,
  "uuid" varchar not null,
  "tache_id" integer not null,
  "tache_uuid" varchar not null,
  "code" varchar not null,
  "date_cloture" date not null,
  "travaux_realises" text not null,
  "observations" text,
  "quantites_finales" text,
  "piece_jointe" varchar,
  "cloture_par" integer,
  "cloture_par_uuid" varchar,
  "created_at" datetime,
  "updated_at" datetime
);
CREATE UNIQUE INDEX "rapports_cloture_tache_uuid_unique" on "rapports_cloture"(
  "tache_uuid"
);
CREATE INDEX "rapports_cloture_cloture_par_uuid_index" on "rapports_cloture"(
  "cloture_par_uuid"
);
CREATE UNIQUE INDEX "rapports_cloture_uuid_unique" on "rapports_cloture"(
  "uuid"
);
CREATE UNIQUE INDEX "rapports_cloture_code_unique" on "rapports_cloture"(
  "code"
);
CREATE TABLE IF NOT EXISTS "evenements_projet"(
  "id" integer primary key autoincrement not null,
  "uuid" varchar not null,
  "projet_id" integer not null,
  "projet_uuid" varchar not null,
  "tache_id" integer,
  "tache_uuid" varchar,
  "code_evenement" varchar not null,
  "type" varchar not null,
  "libelle" varchar not null,
  "donnees" text,
  "user_id" integer,
  "user_uuid" varchar,
  "created_at" datetime,
  "updated_at" datetime
);
CREATE INDEX "evenements_projet_projet_uuid_index" on "evenements_projet"(
  "projet_uuid"
);
CREATE INDEX "evenements_projet_tache_uuid_index" on "evenements_projet"(
  "tache_uuid"
);
CREATE INDEX "evenements_projet_type_index" on "evenements_projet"("type");
CREATE UNIQUE INDEX "evenements_projet_uuid_unique" on "evenements_projet"(
  "uuid"
);
CREATE UNIQUE INDEX "evenements_projet_code_evenement_unique" on "evenements_projet"(
  "code_evenement"
);
CREATE TABLE IF NOT EXISTS "sequences_documents"(
  "id" integer primary key autoincrement not null,
  "type" varchar not null,
  "scope_key" varchar not null,
  "next_value" integer not null default '1',
  "created_at" datetime,
  "updated_at" datetime
);
CREATE UNIQUE INDEX "sequences_documents_type_scope_key_unique" on "sequences_documents"(
  "type",
  "scope_key"
);
CREATE INDEX "sorties_stock_reference_evenement_index" on "sorties_stock"(
  "reference_evenement"
);
CREATE INDEX "sorties_stock_tache_uuid_index" on "sorties_stock"("tache_uuid");
CREATE INDEX "entrees_stock_reference_evenement_index" on "entrees_stock"(
  "reference_evenement"
);
CREATE INDEX "entrees_stock_tache_uuid_index" on "entrees_stock"("tache_uuid");
CREATE TABLE IF NOT EXISTS "projets"(
  "id" integer primary key autoincrement not null,
  "uuid" varchar not null,
  "code" varchar not null,
  "libelle" varchar not null,
  "description" text,
  "client_id" integer,
  "ordre_production_id" integer,
  "agence_id" integer,
  "date_debut_prevue" datetime,
  "date_fin_prevue" datetime,
  "date_debut_reelle" date,
  "date_fin_reelle" date,
  "statut" varchar not null default('brouillon'),
  "motif_annulation" text,
  "annule_par" integer,
  "date_annulation" datetime,
  "cree_par" integer,
  "interruption_auto" tinyint(1) not null default('0'),
  "version" integer not null default('1'),
  "client_uuid" varchar,
  "ordre_production_uuid" varchar,
  "agence_uuid" varchar,
  "annule_par_uuid" varchar,
  "cree_par_uuid" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "archived_at" datetime
);
CREATE INDEX "projets_agence_uuid_index" on "projets"("agence_uuid");
CREATE INDEX "projets_client_uuid_index" on "projets"("client_uuid");
CREATE UNIQUE INDEX "projets_code_unique" on "projets"("code");
CREATE INDEX "projets_statut_index" on "projets"("statut");
CREATE UNIQUE INDEX "projets_uuid_unique" on "projets"("uuid");
CREATE TABLE IF NOT EXISTS "etapes_projet"(
  "id" integer primary key autoincrement not null,
  "uuid" varchar not null,
  "projet_id" integer not null,
  "projet_uuid" varchar not null,
  "code" varchar not null,
  "libelle" varchar not null,
  "description" text,
  "ordre" integer not null default('0'),
  "date_debut_prevue" datetime,
  "date_fin_prevue" datetime,
  "statut" varchar not null default('a_faire'),
  "version" integer not null default('1'),
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime
);
CREATE UNIQUE INDEX "etapes_projet_code_unique" on "etapes_projet"("code");
CREATE INDEX "etapes_projet_projet_uuid_index" on "etapes_projet"(
  "projet_uuid"
);
CREATE INDEX "etapes_projet_projet_uuid_ordre_index" on "etapes_projet"(
  "projet_uuid",
  "ordre"
);
CREATE INDEX "etapes_projet_statut_index" on "etapes_projet"("statut");
CREATE UNIQUE INDEX "etapes_projet_uuid_unique" on "etapes_projet"("uuid");
CREATE TABLE IF NOT EXISTS "taches_projet"(
  "id" integer primary key autoincrement not null,
  "uuid" varchar not null,
  "etape_id" integer not null,
  "etape_uuid" varchar not null,
  "projet_id" integer not null,
  "projet_uuid" varchar not null,
  "code" varchar not null,
  "libelle" varchar not null,
  "description" text,
  "ordre" integer not null default('0'),
  "priorite" varchar not null default('normale'),
  "date_debut_prevue" datetime,
  "date_fin_prevue" datetime,
  "date_debut_reelle" date,
  "date_fin_reelle" date,
  "duree_estimee_minutes" integer not null default('0'),
  "duree_reelle_minutes" integer not null default('0'),
  "demarrage_auto" tinyint(1) not null default('0'),
  "statut" varchar not null default('a_faire'),
  "version" integer not null default('1'),
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime
);
CREATE UNIQUE INDEX "taches_projet_code_unique" on "taches_projet"("code");
CREATE INDEX "taches_projet_etape_uuid_index" on "taches_projet"("etape_uuid");
CREATE INDEX "taches_projet_etape_uuid_ordre_index" on "taches_projet"(
  "etape_uuid",
  "ordre"
);
CREATE INDEX "taches_projet_projet_uuid_index" on "taches_projet"(
  "projet_uuid"
);
CREATE INDEX "taches_projet_statut_index" on "taches_projet"("statut");
CREATE UNIQUE INDEX "taches_projet_uuid_unique" on "taches_projet"("uuid");
CREATE TABLE IF NOT EXISTS "fournisseurs"(
  "id" integer primary key autoincrement not null,
  "uuid" varchar not null,
  "code" varchar not null,
  "nom" varchar not null,
  "abrege" varchar,
  "contact_nom" varchar,
  "telephone" varchar,
  "email" varchar,
  "adresse" varchar,
  "ville_id" integer,
  "ville_uuid" varchar,
  "nui" varchar,
  "rcc" varchar,
  "bp" varchar,
  "conditions_paiement" varchar,
  "delai_echeance" integer not null default '0',
  "plafond_credit" numeric not null default '0',
  "solde" numeric not null default '0',
  "statut" varchar not null default 'actif',
  "notes" text,
  "agence_id" integer,
  "agence_uuid" varchar,
  "created_by" integer,
  "created_by_uuid" varchar,
  "created_at" datetime,
  "updated_at" datetime
);
CREATE INDEX "fournisseurs_statut_nom_index" on "fournisseurs"(
  "statut",
  "nom"
);
CREATE UNIQUE INDEX "fournisseurs_uuid_unique" on "fournisseurs"("uuid");
CREATE UNIQUE INDEX "fournisseurs_code_unique" on "fournisseurs"("code");
CREATE TABLE IF NOT EXISTS "ordres_achat"(
  "id" integer primary key autoincrement not null,
  "uuid" varchar not null,
  "numero" varchar not null,
  "fournisseur_id" integer not null,
  "fournisseur_uuid" varchar,
  "agence_id" integer,
  "agence_uuid" varchar,
  "entrepot_id" integer not null,
  "entrepot_uuid" varchar,
  "caisse_id" integer,
  "caisse_uuid" varchar,
  "date_commande" date not null,
  "date_livraison_prevue" date,
  "date_echeance" date,
  "mode_reglement" varchar not null default 'credit',
  "montant_avance" numeric not null default '0',
  "total_ht" numeric not null default '0',
  "total_tva" numeric not null default '0',
  "total_ttc" numeric not null default '0',
  "montant_paye" numeric not null default '0',
  "montant_avoir" numeric not null default '0',
  "statut" varchar not null default 'en_attente_validation',
  "commentaire" text,
  "motif_rejet" text,
  "motif_annulation" text,
  "created_by" integer,
  "created_by_uuid" varchar,
  "valide_par" integer,
  "valide_par_uuid" varchar,
  "valide_le" datetime,
  "rejete_par" integer,
  "rejete_par_uuid" varchar,
  "rejete_le" datetime,
  "cloture_le" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  "masque" tinyint(1) not null default '0',
  "masque_le" datetime,
  foreign key("fournisseur_id") references "fournisseurs"("id") on delete restrict,
  foreign key("entrepot_id") references "agences"("id") on delete restrict,
  foreign key("caisse_id") references "caisses"("id") on delete set null
);
CREATE INDEX "ordres_achat_statut_date_commande_index" on "ordres_achat"(
  "statut",
  "date_commande"
);
CREATE INDEX "ordres_achat_fournisseur_id_statut_index" on "ordres_achat"(
  "fournisseur_id",
  "statut"
);
CREATE UNIQUE INDEX "ordres_achat_uuid_unique" on "ordres_achat"("uuid");
CREATE UNIQUE INDEX "ordres_achat_numero_unique" on "ordres_achat"("numero");
CREATE TABLE IF NOT EXISTS "lignes_ordre_achat"(
  "id" integer primary key autoincrement not null,
  "uuid" varchar not null,
  "ordre_achat_id" integer not null,
  "ordre_achat_uuid" varchar,
  "article_id" integer not null,
  "article_uuid" varchar,
  "designation" varchar,
  "quantite" numeric not null,
  "unite" varchar not null,
  "type_saisie" varchar not null default 'piece',
  "multiplicateur" numeric not null default '1',
  "conditionnement" varchar,
  "prix_unitaire_ht" numeric not null default '0',
  "taux_tva" numeric not null default '0',
  "montant_ht" numeric not null default '0',
  "montant_tva" numeric not null default '0',
  "montant_ttc" numeric not null default '0',
  "quantite_recue" numeric not null default '0',
  "quantite_endommagee" numeric not null default '0',
  "quantite_annulee" numeric not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("ordre_achat_id") references "ordres_achat"("id") on delete cascade,
  foreign key("article_id") references "articles"("id") on delete restrict
);
CREATE INDEX "lignes_ordre_achat_ordre_achat_id_index" on "lignes_ordre_achat"(
  "ordre_achat_id"
);
CREATE UNIQUE INDEX "lignes_ordre_achat_uuid_unique" on "lignes_ordre_achat"(
  "uuid"
);
CREATE TABLE IF NOT EXISTS "receptions_achat"(
  "id" integer primary key autoincrement not null,
  "uuid" varchar not null,
  "numero" varchar not null,
  "ordre_achat_id" integer not null,
  "ordre_achat_uuid" varchar,
  "entrepot_id" integer not null,
  "entrepot_uuid" varchar,
  "entree_stock_id" integer,
  "entree_stock_uuid" varchar,
  "date_reception" date not null,
  "statut" varchar not null default 'validee',
  "montant_avoir" numeric not null default '0',
  "commentaire" text,
  "created_by" integer,
  "created_by_uuid" varchar,
  "valide_par" integer,
  "valide_par_uuid" varchar,
  "valide_le" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("ordre_achat_id") references "ordres_achat"("id") on delete cascade,
  foreign key("entrepot_id") references "agences"("id") on delete restrict,
  foreign key("entree_stock_id") references "entrees_stock"("id") on delete set null
);
CREATE INDEX "receptions_achat_ordre_achat_id_date_reception_index" on "receptions_achat"(
  "ordre_achat_id",
  "date_reception"
);
CREATE UNIQUE INDEX "receptions_achat_uuid_unique" on "receptions_achat"(
  "uuid"
);
CREATE UNIQUE INDEX "receptions_achat_numero_unique" on "receptions_achat"(
  "numero"
);
CREATE TABLE IF NOT EXISTS "lignes_reception_achat"(
  "id" integer primary key autoincrement not null,
  "uuid" varchar not null,
  "reception_achat_id" integer not null,
  "reception_achat_uuid" varchar,
  "ligne_ordre_achat_id" integer not null,
  "ligne_ordre_achat_uuid" varchar,
  "article_id" integer not null,
  "article_uuid" varchar,
  "quantite_commandee" numeric not null default '0',
  "quantite_recue" numeric not null default '0',
  "quantite_endommagee" numeric not null default '0',
  "quantite_manquante" numeric not null default '0',
  "prix_unitaire_ht" numeric not null default '0',
  "taux_tva" numeric not null default '0',
  "montant_ht" numeric not null default '0',
  "montant_ttc" numeric not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("reception_achat_id") references "receptions_achat"("id") on delete cascade,
  foreign key("ligne_ordre_achat_id") references "lignes_ordre_achat"("id") on delete cascade,
  foreign key("article_id") references "articles"("id") on delete restrict
);
CREATE INDEX "lignes_reception_achat_reception_achat_id_index" on "lignes_reception_achat"(
  "reception_achat_id"
);
CREATE UNIQUE INDEX "lignes_reception_achat_uuid_unique" on "lignes_reception_achat"(
  "uuid"
);
CREATE TABLE IF NOT EXISTS "paiements_fournisseurs"(
  "id" integer primary key autoincrement not null,
  "uuid" varchar not null,
  "fournisseur_id" integer not null,
  "fournisseur_uuid" varchar,
  "ordre_achat_id" integer,
  "ordre_achat_uuid" varchar,
  "caisse_id" integer,
  "caisse_uuid" varchar,
  "mouvement_caisse_id" integer,
  "mouvement_caisse_uuid" varchar,
  "montant" numeric not null,
  "type" varchar not null default 'solde',
  "mode_paiement" varchar not null default 'espece',
  "reference" varchar,
  "date_paiement" date not null,
  "notes" text,
  "created_by" integer,
  "created_by_uuid" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("fournisseur_id") references "fournisseurs"("id") on delete restrict,
  foreign key("ordre_achat_id") references "ordres_achat"("id") on delete set null,
  foreign key("caisse_id") references "caisses"("id") on delete set null,
  foreign key("mouvement_caisse_id") references "mouvements_caisse"("id") on delete set null
);
CREATE INDEX "paiements_fournisseurs_fournisseur_id_date_paiement_index" on "paiements_fournisseurs"(
  "fournisseur_id",
  "date_paiement"
);
CREATE UNIQUE INDEX "paiements_fournisseurs_uuid_unique" on "paiements_fournisseurs"(
  "uuid"
);
CREATE TABLE IF NOT EXISTS "parametre_comptables"(
  "id" integer primary key autoincrement not null,
  "uuid" varchar,
  "longueur_compte_general" integer not null default '8',
  "longueur_compte_analytique" integer not null default '10',
  "longueur_compte_auxiliaire" integer not null default '8',
  "monnaie_nom" varchar not null default 'Franc CFA',
  "monnaie_sigle" varchar not null default 'FCFA',
  "monnaie_code_iso" varchar not null default 'XAF',
  "monnaie_decimales" integer not null default '0',
  "monnaie_decimales_active" tinyint(1) not null default '0',
  "created_at" datetime,
  "updated_at" datetime
);
CREATE UNIQUE INDEX "parametre_comptables_uuid_unique" on "parametre_comptables"(
  "uuid"
);
CREATE TABLE IF NOT EXISTS "transporteur_frais_expeditions"(
  "id" integer primary key autoincrement not null,
  "uuid" varchar,
  "transporteur_id" integer not null,
  "transporteur_uuid" varchar,
  "libelle" varchar,
  "mode_calcul" varchar not null,
  "montant_base" numeric not null default '0',
  "montant_par_unite" numeric not null default '0',
  "unite" varchar,
  "actif" tinyint(1) not null default '1',
  "par_defaut" tinyint(1) not null default '0',
  "ordre" integer not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("transporteur_id") references "transporteurs"("id") on delete cascade
);
CREATE INDEX "transporteur_frais_expeditions_transporteur_id_actif_index" on "transporteur_frais_expeditions"(
  "transporteur_id",
  "actif"
);
CREATE UNIQUE INDEX "transporteur_frais_expeditions_uuid_unique" on "transporteur_frais_expeditions"(
  "uuid"
);
CREATE INDEX "transporteur_frais_expeditions_transporteur_uuid_index" on "transporteur_frais_expeditions"(
  "transporteur_uuid"
);

INSERT INTO migrations VALUES(1,'0001_01_01_000000_create_users_table',1);
INSERT INTO migrations VALUES(2,'0001_01_01_000001_create_cache_table',1);
INSERT INTO migrations VALUES(3,'0001_01_01_000002_create_jobs_table',1);
INSERT INTO migrations VALUES(4,'2024_01_01_000002_create_comptes_bancaires_table',1);
INSERT INTO migrations VALUES(5,'2024_01_01_000003_create_operations_bancaires_table',1);
INSERT INTO migrations VALUES(6,'2025_01_01_000001_create_roles_table',1);
INSERT INTO migrations VALUES(7,'2025_01_01_000002_create_permissions_table',1);
INSERT INTO migrations VALUES(8,'2025_01_01_000003_create_role_permissions_table',1);
INSERT INTO migrations VALUES(9,'2025_01_01_000004_create_user_roles_table',1);
INSERT INTO migrations VALUES(10,'2025_01_01_000005_create_activity_logs_table',1);
INSERT INTO migrations VALUES(11,'2025_01_01_000006_seed_roles_and_permissions',1);
INSERT INTO migrations VALUES(12,'2025_01_01_000007_create_user_permissions_table',1);
INSERT INTO migrations VALUES(13,'2025_01_15_add_code_to_activity_logs',1);
INSERT INTO migrations VALUES(14,'2025_01_20_000000_create_motifs_remise_table',1);
INSERT INTO migrations VALUES(15,'2025_01_20_000000_create_stocks_par_entrepot_table',1);
INSERT INTO migrations VALUES(16,'2025_01_20_000001_create_remise_motif_table',1);
INSERT INTO migrations VALUES(17,'2025_01_20_000002_seeder_motifs_remise_default',1);
INSERT INTO migrations VALUES(18,'2025_01_21_000000_rename_stocks_par_entrepot_to_stocks_par_agence',1);
INSERT INTO migrations VALUES(19,'2025_01_25_000000_enhance_agences_table_for_erp',1);
INSERT INTO migrations VALUES(20,'2025_01_27_000000_enhance_transporteurs_table',1);
INSERT INTO migrations VALUES(21,'2025_01_28_000000_convert_ville_to_ville_id_in_clients_table',1);
INSERT INTO migrations VALUES(22,'2025_01_28_000000_create_taux_precomptes_table',1);
INSERT INTO migrations VALUES(23,'2025_07_14_084501_create_banques_table',1);
INSERT INTO migrations VALUES(24,'2025_07_14_103411_create_agences_table',1);
INSERT INTO migrations VALUES(25,'2025_07_14_113853_create_parametre_societes_table',1);
INSERT INTO migrations VALUES(26,'2025_07_14_122723_create_utilisateurs_table',1);
INSERT INTO migrations VALUES(27,'2025_07_21_100442_create_clients_table',1);
INSERT INTO migrations VALUES(28,'2025_07_23_070534_commerciaux',1);
INSERT INTO migrations VALUES(29,'2025_07_23_080326_chiffres_affaires',1);
INSERT INTO migrations VALUES(30,'2025_07_23_143918_create_articles_table',1);
INSERT INTO migrations VALUES(31,'2025_07_25_094807_create_categorie_articles_table',1);
INSERT INTO migrations VALUES(32,'2025_07_28_105711_create_taux_tvas_table',1);
INSERT INTO migrations VALUES(33,'2025_07_28_142805_create_remises_table',1);
INSERT INTO migrations VALUES(34,'2025_07_29_145114_create_entree_stocks_table',1);
INSERT INTO migrations VALUES(35,'2025_07_30_084252_create_sortie_stocks_table',1);
INSERT INTO migrations VALUES(36,'2025_07_30_104059_create_mouvement_stocks_table',1);
INSERT INTO migrations VALUES(37,'2025_07_31_085019_create_facture_vente_directs_table',1);
INSERT INTO migrations VALUES(38,'2025_07_31_085020_create_ligne_facture_vente_directs_table',1);
INSERT INTO migrations VALUES(39,'2025_08_01_143338_add_annulation_fields_to_facture_vente_directs_table',1);
INSERT INTO migrations VALUES(40,'2025_08_02_114909_create_plans_comptables_standards_table',1);
INSERT INTO migrations VALUES(41,'2025_08_02_114946_create_comptes_standards_table',1);
INSERT INTO migrations VALUES(42,'2025_08_02_122245_create_ecritures_comptables_table',1);
INSERT INTO migrations VALUES(43,'2025_08_02_122304_create_lignes_ecritures_table',1);
INSERT INTO migrations VALUES(44,'2025_08_02_185553_add_agence_id_to_facture_vente_directs_table',1);
INSERT INTO migrations VALUES(45,'2025_08_02_190000_create_mode_paiements_table',1);
INSERT INTO migrations VALUES(46,'2025_08_02_200000_create_vendeurs_table',1);
INSERT INTO migrations VALUES(47,'2025_08_03_150000_create_paiements_table',1);
INSERT INTO migrations VALUES(48,'2025_08_03_205503_add_date_echeance_to_facture_vente_directs_table',1);
INSERT INTO migrations VALUES(49,'2025_08_04_094127_add_type_element_to_categorie_articles_table',1);
INSERT INTO migrations VALUES(50,'2025_08_04_100000_create_type_elements_comptes_table',1);
INSERT INTO migrations VALUES(51,'2025_08_05_000000_modify_echeance_in_clients_table',1);
INSERT INTO migrations VALUES(52,'2025_08_05_000001_add_delai_echeance_to_mode_paiements_table',1);
INSERT INTO migrations VALUES(53,'2025_08_05_231243_make_utilisateur_id_nullable_in_paiements_table',1);
INSERT INTO migrations VALUES(54,'2025_08_06_085723_create_matieres_premieres_table',1);
INSERT INTO migrations VALUES(55,'2025_08_06_094629_create_consommations_mp_table',1);
INSERT INTO migrations VALUES(56,'2025_08_06_094918_add_quantite_restante_to_series_lots_table',1);
INSERT INTO migrations VALUES(57,'2025_08_06_100246_create_categories_mp_table',1);
INSERT INTO migrations VALUES(58,'2025_08_06_120000_create_sorties_stock_mp_table',1);
INSERT INTO migrations VALUES(59,'2025_08_06_124422_drop_consommations_mp_table',1);
INSERT INTO migrations VALUES(60,'2025_08_06_130000_add_type_source_to_ecritures_comptables_table',1);
INSERT INTO migrations VALUES(61,'2025_08_06_134024_add_type_source_to_ecritures_comptables_table',1);
INSERT INTO migrations VALUES(62,'2025_08_06_155003_add_stock_actuel_to_articles_table',1);
INSERT INTO migrations VALUES(63,'2025_08_06_190224_update_ordres_production_table',1);
INSERT INTO migrations VALUES(64,'2025_08_06_192158_recreate_ordres_production_table',1);
INSERT INTO migrations VALUES(65,'2025_08_06_194336_add_real_dates_to_ordres_production',1);
INSERT INTO migrations VALUES(66,'2025_08_08_082701_add_agence_id_to_vendeurs_table',1);
INSERT INTO migrations VALUES(67,'2025_08_08_093423_create_avoirs_table',1);
INSERT INTO migrations VALUES(68,'2025_08_08_093702_create_lignes_avoirs_table',1);
INSERT INTO migrations VALUES(69,'2025_08_08_100000_add_motif_fields_to_avoirs_table',1);
INSERT INTO migrations VALUES(70,'2025_08_08_100001_add_correction_fields_to_lignes_avoirs_table',1);
INSERT INTO migrations VALUES(71,'2025_08_10_140722_add_type_facture_to_factures_vente_direct_table',1);
INSERT INTO migrations VALUES(72,'2025_08_11_133314_add_agence_id_to_facture_vente_directs_table',1);
INSERT INTO migrations VALUES(73,'2025_08_11_213716_add_converti_to_facture_vente_directs_table',1);
INSERT INTO migrations VALUES(74,'2025_08_13_090400_add_fields_to_categories_mp_table',1);
INSERT INTO migrations VALUES(75,'2025_08_13_090435_add_fields_to_categories_mp_table',1);
INSERT INTO migrations VALUES(76,'2025_08_13_092047_create_parametres_comptables_mp_table',1);
INSERT INTO migrations VALUES(77,'2025_08_13_095607_add_type_to_articles_table',1);
INSERT INTO migrations VALUES(78,'2025_08_13_103450_enhance_taux_tvas_table',1);
INSERT INTO migrations VALUES(79,'2025_08_13_111144_enhance_remises_table',1);
INSERT INTO migrations VALUES(80,'2025_08_13_121138_enhance_mode_paiements_table_for_erp',1);
INSERT INTO migrations VALUES(81,'2025_08_13_140818_fix_matieres_premieres_categorie_foreign_key',1);
INSERT INTO migrations VALUES(82,'2025_08_13_143554_add_erp_fields_to_matieres_premieres_table',1);
INSERT INTO migrations VALUES(83,'2025_08_13_151812_create_categorie_marchandises_table',1);
INSERT INTO migrations VALUES(84,'2025_08_13_163824_create_marchandises_table',1);
INSERT INTO migrations VALUES(85,'2025_08_13_204457_create_ordre_production_m_p_s_table',1);
INSERT INTO migrations VALUES(86,'2025_08_13_204536_create_ligne_ordre_production_m_p_s_table',1);
INSERT INTO migrations VALUES(87,'2025_08_13_215259_create_matieres_premieres_produites_table',1);
INSERT INTO migrations VALUES(88,'2025_08_13_223015_create_ecriture_comptable_productions_table',1);
INSERT INTO migrations VALUES(89,'2025_08_14_000000_add_sync_fields_to_categorie_articles_table',1);
INSERT INTO migrations VALUES(90,'2025_08_14_102831_create_ordre_production_marchandises_table',1);
INSERT INTO migrations VALUES(91,'2025_08_14_102923_create_ligne_ordre_production_marchandises_table',1);
INSERT INTO migrations VALUES(92,'2025_08_14_102959_create_marchandises_produites_table',1);
INSERT INTO migrations VALUES(93,'2025_08_14_105046_add_type_production_to_ecriture_comptable_productions_table',1);
INSERT INTO migrations VALUES(94,'2025_08_14_115011_add_marchandise_produite_id_to_ecriture_comptable_productions_table',1);
INSERT INTO migrations VALUES(95,'2025_08_14_205922_update_ordre_production_marchandises_table_fields',1);
INSERT INTO migrations VALUES(96,'2025_08_14_210005_update_ligne_ordre_production_marchandises_table_fields',1);
INSERT INTO migrations VALUES(97,'2025_08_14_215429_fix_ecriture_comptable_productions_nullable_fields',1);
INSERT INTO migrations VALUES(98,'2025_08_15_000000_make_compte_comptable_nullable_in_categorie_articles',1);
INSERT INTO migrations VALUES(99,'2025_08_15_130139_add_sync_fields_to_articles_table',1);
INSERT INTO migrations VALUES(100,'2025_08_17_122956_add_motif_specific_fields_to_entrees_stock_table',1);
INSERT INTO migrations VALUES(101,'2025_08_17_125012_add_motif_specific_fields_to_sorties_stock_table',1);
INSERT INTO migrations VALUES(102,'2025_08_17_134334_add_validation_fields_to_sorties_stock_table',1);
INSERT INTO migrations VALUES(103,'2025_08_18_081156_fix_remise_stock_possible_column_type_in_entrees_stock_table',1);
INSERT INTO migrations VALUES(104,'2025_08_18_084713_fix_clients_table_structure',1);
INSERT INTO migrations VALUES(105,'2025_08_18_090219_enhance_commerciaux_table',1);
INSERT INTO migrations VALUES(106,'2025_08_18_100000_enhance_vendeurs_table',1);
INSERT INTO migrations VALUES(107,'2025_08_18_121220_fix_vendeurs_prenom_nullable',1);
INSERT INTO migrations VALUES(108,'2025_08_19_083124_create_transporteurs_table',1);
INSERT INTO migrations VALUES(109,'2025_08_19_083208_create_bordereaux_livraison_table',1);
INSERT INTO migrations VALUES(110,'2025_08_19_083249_create_lignes_bordereau_livraison_table',1);
INSERT INTO migrations VALUES(111,'2025_08_19_083332_create_livraisons_table',1);
INSERT INTO migrations VALUES(112,'2025_08_19_083423_create_lignes_livraison_table',1);
INSERT INTO migrations VALUES(113,'2025_08_19_113150_update_bordereaux_livraison_table_add_montant_tva',1);
INSERT INTO migrations VALUES(114,'2025_08_19_114527_make_facture_id_nullable_in_bordereaux_livraison',1);
INSERT INTO migrations VALUES(115,'2025_08_20_102437_add_bordereau_id_to_livraisons_table',1);
INSERT INTO migrations VALUES(116,'2025_08_20_103422_remove_facture_id_foreign_key_from_livraisons',1);
INSERT INTO migrations VALUES(117,'2025_08_20_104059_fix_foreign_keys_livraisons_table',1);
INSERT INTO migrations VALUES(118,'2025_08_20_142703_make_facture_id_nullable_in_livraisons',1);
INSERT INTO migrations VALUES(119,'2025_08_20_144020_add_date_debut_to_livraisons_table',1);
INSERT INTO migrations VALUES(120,'2025_08_20_145634_add_agence_id_to_bordereaux_livraison',1);
INSERT INTO migrations VALUES(121,'2025_08_21_000001_fix_facture_vente_directs_for_conversion',1);
INSERT INTO migrations VALUES(122,'2025_08_21_000002_fix_ligne_facture_vente_directs_for_conversion',1);
INSERT INTO migrations VALUES(123,'2025_08_21_000003_create_conversions_bordereau_factures_table',1);
INSERT INTO migrations VALUES(124,'2025_08_21_090000_create_types_avoir_table',1);
INSERT INTO migrations VALUES(125,'2025_08_21_100404_create_parametres_comptables_gescom_table',1);
INSERT INTO migrations VALUES(126,'2025_08_21_193844_add_comptes_fields_to_parametres_comptables_mp_table',1);
INSERT INTO migrations VALUES(127,'2025_08_21_194746_add_production_comptes_to_parametres_comptables_mp_table',1);
INSERT INTO migrations VALUES(128,'2025_08_21_200209_remove_achats_stock_from_parametres_comptables_mp_table',1);
INSERT INTO migrations VALUES(129,'2025_08_21_205826_create_productions_table',1);
INSERT INTO migrations VALUES(130,'2025_08_21_205852_create_stock_production_table',1);
INSERT INTO migrations VALUES(131,'2025_08_21_205905_create_ecritures_comptables_production_table',1);
INSERT INTO migrations VALUES(132,'2025_08_21_205925_create_parametres_comptables_gespro_table',1);
INSERT INTO migrations VALUES(133,'2025_08_21_210210_create_composants_ordre_production_table',1);
INSERT INTO migrations VALUES(134,'2025_08_21_210257_create_composants_production_table',1);
INSERT INTO migrations VALUES(135,'2025_08_21_210349_create_mouvements_stock_production_table',1);
INSERT INTO migrations VALUES(136,'2025_08_21_224601_create_parametre_comptable_stocks_table',1);
INSERT INTO migrations VALUES(137,'2025_08_22_002945_add_erp_fields_to_categorie_articles_table',1);
INSERT INTO migrations VALUES(138,'2025_08_22_072425_extend_article_types',1);
INSERT INTO migrations VALUES(139,'2025_08_23_101859_fix_ordres_production_table_structure',1);
INSERT INTO migrations VALUES(140,'2025_08_23_202500_remove_entrepot_foreign_key_from_productions',1);
INSERT INTO migrations VALUES(141,'2025_08_23_220638_add_ordre_production_id_to_ecriture_comptable_productions_table',1);
INSERT INTO migrations VALUES(142,'2025_08_24_164218_add_entrepot_id_to_lignes_entree_stock_table',1);
INSERT INTO migrations VALUES(143,'2025_08_24_193334_add_foreign_keys_to_entree_stock_tables',1);
INSERT INTO migrations VALUES(144,'2025_08_25_080548_add_transfert_fields_to_entrees_stock_table',1);
INSERT INTO migrations VALUES(145,'2025_08_25_090328_add_production_id_to_lignes_entree_stock_table',1);
INSERT INTO migrations VALUES(146,'2025_08_25_105653_add_stock_actuel_to_productions_table',1);
INSERT INTO migrations VALUES(147,'2025_08_26_122316_add_taux_tva_id_to_clients_table',1);
INSERT INTO migrations VALUES(148,'2025_08_26_123711_add_prix_grossiste_prix_detailant_to_articles_table',1);
INSERT INTO migrations VALUES(149,'2025_08_26_124830_remove_taux_tva_prix_vente_ht_from_articles_table',1);
INSERT INTO migrations VALUES(150,'2025_08_26_143630_make_conditionnement_nullable_in_categorie_articles_table',1);
INSERT INTO migrations VALUES(151,'2025_08_26_143640_add_conditionnement_to_articles_table',1);
INSERT INTO migrations VALUES(152,'2025_08_30_232424_modify_ligne_facture_vente_directs_for_proforma',1);
INSERT INTO migrations VALUES(153,'2025_08_30_233825_add_unite_to_ligne_facture_vente_directs',1);
INSERT INTO migrations VALUES(154,'2025_08_31_114830_create_suivi_creances_table',1);
INSERT INTO migrations VALUES(155,'2025_08_31_114859_create_alertes_creances_table',1);
INSERT INTO migrations VALUES(156,'2025_08_31_114919_add_columns_to_paiements_table',1);
INSERT INTO migrations VALUES(157,'2025_08_31_123338_fix_mode_paiements_colors',1);
INSERT INTO migrations VALUES(158,'2025_09_01_133423_create_comptes_comptables_tresorerie_table',1);
INSERT INTO migrations VALUES(159,'2025_09_01_151849_add_deleted_at_to_banques_table',1);
INSERT INTO migrations VALUES(160,'2025_09_01_152413_add_missing_columns_to_comptes_bancaires_table',1);
INSERT INTO migrations VALUES(161,'2025_09_16_085446_fix_agences_type_agence_enum',1);
INSERT INTO migrations VALUES(162,'2025_09_16_141709_add_new_fields_to_entrees_stock_table',1);
INSERT INTO migrations VALUES(163,'2025_09_16_144617_add_approvisionnement_fields_to_entrees_stock_table',1);
INSERT INTO migrations VALUES(164,'2025_09_22_092200_create_villes_table',1);
INSERT INTO migrations VALUES(165,'2025_09_22_100924_add_ville_id_to_agences_table',1);
INSERT INTO migrations VALUES(166,'2025_09_24_094753_add_taux_precompte_id_to_clients_table',1);
INSERT INTO migrations VALUES(167,'2025_09_24_103806_add_is_export_to_clients_table',1);
INSERT INTO migrations VALUES(168,'2025_09_24_145536_add_categorie_to_clients_table',1);
INSERT INTO migrations VALUES(169,'2025_09_29_083956_remove_unique_constraint_from_clients_code',1);
INSERT INTO migrations VALUES(170,'2025_09_29_091232_create_conditionnements_table',1);
INSERT INTO migrations VALUES(171,'2025_09_29_094932_add_type_document_to_facture_vente_directs_table',1);
INSERT INTO migrations VALUES(172,'2025_09_29_112643_add_montant_precompte_to_facture_vente_directs_table',1);
INSERT INTO migrations VALUES(173,'2025_09_29_165752_add_montant_precompte_to_avoirs_table',1);
INSERT INTO migrations VALUES(174,'2025_09_30_090030_create_caissiers_table',1);
INSERT INTO migrations VALUES(175,'2025_09_30_091927_create_caisses_table',1);
INSERT INTO migrations VALUES(176,'2025_09_30_092025_create_mouvements_caisse_table',1);
INSERT INTO migrations VALUES(177,'2025_09_30_135728_add_precompte_to_facture_vente_directs_table',1);
INSERT INTO migrations VALUES(178,'2025_10_01_152952_add_document_to_mouvements_caisse_table',1);
INSERT INTO migrations VALUES(179,'2025_10_01_153030_update_type_mouvement_enum_in_mouvements_caisse_table',1);
INSERT INTO migrations VALUES(180,'2025_10_01_201021_add_authenticatable_fields_to_users_table',1);
INSERT INTO migrations VALUES(181,'2025_10_02_000001_add_crud_permissions',1);
INSERT INTO migrations VALUES(182,'2025_10_03_203948_add_role_to_users_table',1);
INSERT INTO migrations VALUES(183,'2025_10_06_000001_add_missing_permissions',1);
INSERT INTO migrations VALUES(184,'2025_10_06_090625_update_conditionnement_to_text_in_categorie_articles',1);
INSERT INTO migrations VALUES(185,'2025_10_06_093341_update_conditionnement_to_text_in_articles',1);
INSERT INTO migrations VALUES(186,'2025_10_06_105706_add_liste_mouvements_permissions',1);
INSERT INTO migrations VALUES(187,'2025_10_06_130000_add_audit_fields_to_entrees_stock_table',1);
INSERT INTO migrations VALUES(188,'2025_10_06_130100_add_soft_deletes_to_entrees_stock_table',1);
INSERT INTO migrations VALUES(189,'2025_10_06_151139_add_stock_actuel_column_to_articles_table',1);
INSERT INTO migrations VALUES(190,'2025_10_08_000001_normaliser_statuts_factures_vente_direct',1);
INSERT INTO migrations VALUES(191,'2025_10_08_213957_make_categorie_articles_fields_nullable',1);
INSERT INTO migrations VALUES(192,'2025_10_08_222217_make_articles_fields_nullable_for_import',1);
INSERT INTO migrations VALUES(193,'2025_10_08_223804_make_articles_price_fields_nullable',1);
INSERT INTO migrations VALUES(194,'2025_10_08_232349_normaliser_statuts_factures_vente_direct',1);
INSERT INTO migrations VALUES(195,'2025_10_09_000001_change_statut_to_string_in_bordereaux_livraison',1);
INSERT INTO migrations VALUES(196,'2025_10_09_000002_add_taux_tva_to_lignes_bordereau_livraison',1);
INSERT INTO migrations VALUES(197,'2025_10_11_000001_create_factures_table',1);
INSERT INTO migrations VALUES(198,'2025_10_11_000002_create_ligne_factures_table',1);
INSERT INTO migrations VALUES(199,'2025_10_11_000003_create_proformas_table',1);
INSERT INTO migrations VALUES(200,'2025_10_11_000004_create_ligne_proformas_table',1);
INSERT INTO migrations VALUES(201,'2025_10_11_000005_create_bons_commande_table',1);
INSERT INTO migrations VALUES(202,'2025_10_11_000006_create_ligne_bons_commande_table',1);
INSERT INTO migrations VALUES(203,'2025_10_11_120000_add_user_tracking_fields_to_facture_vente_directs_table',1);
INSERT INTO migrations VALUES(204,'2025_10_11_224703_add_tracability_fields_to_proformas_table',1);
INSERT INTO migrations VALUES(205,'2025_10_11_225721_add_bon_commande_id_to_proformas_table',1);
INSERT INTO migrations VALUES(206,'2025_10_12_000001_add_bon_commande_permissions',1);
INSERT INTO migrations VALUES(207,'2025_10_12_114308_add_proforma_id_to_bons_commande_table',1);
INSERT INTO migrations VALUES(208,'2025_10_14_043313_add_versement_fields_to_factures_table',1);
INSERT INTO migrations VALUES(209,'2025_10_14_045831_add_facture_id_to_paiements_table',1);
INSERT INTO migrations VALUES(210,'2025_10_14_090907_add_utilisateur_id_to_paiements_table',1);
INSERT INTO migrations VALUES(211,'2025_10_14_091442_make_facture_vente_direct_id_nullable_in_paiements',1);
INSERT INTO migrations VALUES(212,'2025_10_14_210957_fix_type_mouvement_enum_for_sqlite',1);
INSERT INTO migrations VALUES(213,'2025_10_15_000001_add_type_unite_to_ligne_bons_commande_table',1);
INSERT INTO migrations VALUES(214,'2025_10_15_000002_add_type_unite_to_ligne_factures_table',1);
INSERT INTO migrations VALUES(215,'2025_10_15_000003_add_type_unite_to_ligne_proformas_table',1);
INSERT INTO migrations VALUES(216,'2025_10_15_000004_add_type_unite_to_lignes_bordereau_livraison_table',1);
INSERT INTO migrations VALUES(217,'2025_10_15_231806_make_livraison_fields_nullable_in_bordereaux_livraison_table',1);
INSERT INTO migrations VALUES(218,'2025_10_15_233304_add_document_reference_to_bordereaux_livraison_table',1);
INSERT INTO migrations VALUES(219,'2025_10_16_001756_fix_conversions_bordereau_factures_foreign_key',1);
INSERT INTO migrations VALUES(220,'2025_10_16_135005_add_annulation_fields_to_livraisons_table',1);
INSERT INTO migrations VALUES(221,'2025_10_16_141149_remove_unique_constraint_from_livraisons_code_livraison',1);
INSERT INTO migrations VALUES(222,'2025_10_16_204555_add_type_unite_and_type_prix_saisi_to_ligne_facture_vente_directs_table',1);
INSERT INTO migrations VALUES(223,'2025_10_16_add_annulation_fields_to_bordereaux_livraison_table',1);
INSERT INTO migrations VALUES(224,'2025_10_17_090521_update_parametre_societes_make_fields_nullable_and_add_siret',1);
INSERT INTO migrations VALUES(225,'2025_10_24_114420_add_commentaire_impression_to_facture_vente_directs_table',1);
INSERT INTO migrations VALUES(226,'2025_10_24_125452_add_commentaire_impression_to_proformas_table',1);
INSERT INTO migrations VALUES(227,'2025_10_24_130855_add_commentaire_impression_to_avoirs_table',1);
INSERT INTO migrations VALUES(228,'2025_10_24_132955_add_commentaire_impression_to_bons_commande_table',1);
INSERT INTO migrations VALUES(229,'2025_10_24_140538_add_commentaire_impression_to_bordereaux_livraison_table',1);
INSERT INTO migrations VALUES(230,'2025_10_24_140551_add_commentaire_impression_to_livraisons_table',1);
INSERT INTO migrations VALUES(231,'2025_10_24_160000_add_commentaire_impression_to_factures_table',1);
INSERT INTO migrations VALUES(232,'2025_10_31_000001_add_facture_vente_direct_id_to_bordereaux_livraison_table',1);
INSERT INTO migrations VALUES(233,'2025_10_31_000002_make_client_id_nullable_in_bordereaux_livraison',1);
INSERT INTO migrations VALUES(234,'2025_10_31_000003_make_client_id_nullable_in_livraisons',1);
INSERT INTO migrations VALUES(235,'2025_11_10_120000_add_parametres_mp_permissions_to_root_role',1);
INSERT INTO migrations VALUES(236,'2025_11_14_202122_add_ville_to_clients_table',1);
INSERT INTO migrations VALUES(237,'2025_11_17_084418_make_all_clients_fields_nullable_except_nom',1);
INSERT INTO migrations VALUES(238,'2025_11_17_090000_make_all_commerciaux_fields_nullable_except_nom',1);
INSERT INTO migrations VALUES(239,'2025_11_17_214740_enhance_agences_table_for_erp_v2',1);
INSERT INTO migrations VALUES(240,'2025_11_17_215003_enhance_transporteurs_table_v2',1);
INSERT INTO migrations VALUES(241,'2025_11_17_215224_convert_ville_to_ville_id_in_clients_table_v2',1);
INSERT INTO migrations VALUES(242,'2025_11_19_081855_create_inventaires_table',1);
INSERT INTO migrations VALUES(243,'2025_11_19_081900_create_ligne_inventaires_table',1);
INSERT INTO migrations VALUES(244,'2025_11_19_082422_add_liste_inventaires_permission',1);
INSERT INTO migrations VALUES(245,'2025_11_19_141206_make_client_id_nullable_in_avoirs_table',1);
INSERT INTO migrations VALUES(246,'2025_11_19_142736_make_client_id_nullable_in_avoirs_table',1);
INSERT INTO migrations VALUES(247,'2025_11_19_215754_add_email_and_site_web_to_parametre_societes_table',1);
INSERT INTO migrations VALUES(248,'2025_11_20_125411_update_statut_enum_in_bons_commande_table',1);
INSERT INTO migrations VALUES(249,'2025_11_20_135545_update_statut_enum_in_proformas_table',1);
INSERT INTO migrations VALUES(250,'2025_11_20_153651_add_prix_relationnel_passager_supermarche_caviste_to_articles_table',1);
INSERT INTO migrations VALUES(251,'2025_11_24_081050_reorganize_permissions_according_to_menu_hierarchy',1);
INSERT INTO migrations VALUES(252,'2025_11_24_082706_force_reorganize_all_permissions',1);
INSERT INTO migrations VALUES(253,'2025_11_24_082947_fix_remaining_permissions_metadata',1);
INSERT INTO migrations VALUES(254,'2025_11_24_084028_fix_remise_and_motif_remise_permissions',1);
INSERT INTO migrations VALUES(255,'2025_11_24_084234_fix_all_permissions_with_empty_metadata',1);
INSERT INTO migrations VALUES(256,'2025_11_24_105659_fix_permissions_duplicates_and_missing',1);
INSERT INTO migrations VALUES(257,'2025_11_24_110141_fix_permissions_duplicates_and_missing',1);
INSERT INTO migrations VALUES(258,'2025_11_25_110046_update_statut_enum_in_facture_vente_directs_table',1);
INSERT INTO migrations VALUES(259,'2025_12_01_000000_add_statut_to_entrees_stock_table',1);
INSERT INTO migrations VALUES(260,'2025_12_02_000000_add_new_fields_to_parametre_societes_table',1);
INSERT INTO migrations VALUES(261,'2025_12_11_092635_fix_entrepot_foreign_keys_to_agences',1);
INSERT INTO migrations VALUES(262,'2025_12_11_093840_add_foreign_keys_to_proformas_tracking_fields',1);
INSERT INTO migrations VALUES(263,'2025_12_11_101335_add_import_mapping_permission',1);
INSERT INTO migrations VALUES(264,'2025_12_11_103229_update_import_mapping_permission_module',1);
INSERT INTO migrations VALUES(265,'2025_12_11_105544_add_prix_pour_and_multiplicateur_to_ligne_facture_vente_directs_table',1);
INSERT INTO migrations VALUES(266,'2025_12_11_110410_add_prix_pour_and_multiplicateur_to_ligne_bons_commande_table',1);
INSERT INTO migrations VALUES(267,'2025_12_19_095045_add_modele_header_footer_to_parametre_societes_table',1);
INSERT INTO migrations VALUES(268,'2025_12_25_105935_add_modele_facture_fields_to_parametre_societes_table',1);
INSERT INTO migrations VALUES(269,'2025_12_25_154006_create_database_migrations_history_table',1);
INSERT INTO migrations VALUES(270,'2025_12_28_090018_add_type_saisie_retour_to_lignes_avoirs_table',1);
INSERT INTO migrations VALUES(271,'2025_12_29_175010_add_type_unite_to_lignes_livraison_table',1);
INSERT INTO migrations VALUES(272,'2025_12_29_192415_add_system_roles_magasinier_superviseur',1);
INSERT INTO migrations VALUES(273,'2025_12_29_225021_add_parametre_reseau_permissions',1);
INSERT INTO migrations VALUES(274,'2025_12_29_225328_update_parametre_reseau_permissions_metadata',1);
INSERT INTO migrations VALUES(275,'2025_12_31_101500_add_rejete_statut_to_mouvements_caisse_table',1);
INSERT INTO migrations VALUES(276,'2025_12_31_103023_create_magasiniers_table',1);
INSERT INTO migrations VALUES(277,'2026_01_04_205017_create_clotures_journalieres_table',1);
INSERT INTO migrations VALUES(278,'2026_01_04_211702_add_ecarts_to_clotures_journalieres_table',1);
INSERT INTO migrations VALUES(279,'2026_01_04_214145_add_rcc_and_bp_to_clients_table',1);
INSERT INTO migrations VALUES(280,'2026_01_05_202450_add_email_to_clients_table',1);
INSERT INTO migrations VALUES(281,'2026_01_09_085907_add_afficher_agences_construction_to_parametre_societes_table',1);
INSERT INTO migrations VALUES(282,'2026_01_09_130052_refactor_articles_permissions_structure',1);
INSERT INTO migrations VALUES(283,'2026_01_09_132856_add_created_by_updated_by_to_categorie_articles_table',1);
INSERT INTO migrations VALUES(284,'2026_01_09_133700_add_created_by_updated_by_to_articles_table',1);
INSERT INTO migrations VALUES(285,'2026_01_09_140847_refactor_mouvements_permissions_structure',1);
INSERT INTO migrations VALUES(286,'2026_01_09_145056_clean_duplicate_stock_permissions_and_fix_structure',1);
INSERT INTO migrations VALUES(287,'2026_01_09_145853_clean_articles_subcategory_permissions',1);
INSERT INTO migrations VALUES(288,'2026_01_09_150114_remove_obsolete_stock_permissions',1);
INSERT INTO migrations VALUES(289,'2026_01_09_151227_clean_mouvements_subcategory_permissions',1);
INSERT INTO migrations VALUES(290,'2026_01_09_151543_clean_stocks_entrepot_subcategory_permissions',1);
INSERT INTO migrations VALUES(291,'2026_01_09_214444_clean_inventaire_subcategory_permissions',1);
INSERT INTO migrations VALUES(292,'2026_01_09_221326_refactor_clients_permissions_structure',1);
INSERT INTO migrations VALUES(293,'2026_01_09_222248_add_created_by_updated_by_to_clients_table',1);
INSERT INTO migrations VALUES(294,'2026_01_09_224300_fix_clients_permissions_module_to_gestion_commerciale',1);
INSERT INTO migrations VALUES(295,'2026_01_09_225116_refactor_ventes_permissions_structure',1);
INSERT INTO migrations VALUES(296,'2026_01_10_072139_clean_ventes_subcategory_permissions',1);
INSERT INTO migrations VALUES(297,'2026_01_10_072649_remove_obsolete_consultation_permissions',1);
INSERT INTO migrations VALUES(298,'2026_01_10_090206_add_created_by_to_facture_vente_directs_table',1);
INSERT INTO migrations VALUES(299,'2026_01_10_095139_add_created_by_to_proformas_table',1);
INSERT INTO migrations VALUES(300,'2026_01_10_095232_add_user_tracking_to_avoirs_table',1);
INSERT INTO migrations VALUES(301,'2026_01_10_095240_add_user_tracking_to_bons_commande_table',1);
INSERT INTO migrations VALUES(302,'2026_01_10_173516_add_confirme_par_to_bons_commande_table',1);
INSERT INTO migrations VALUES(303,'2026_01_10_202141_add_cree_par_to_bordereaux_livraison_table',1);
INSERT INTO migrations VALUES(304,'2026_01_10_205721_add_commence_par_and_termine_par_to_livraisons_table',1);
INSERT INTO migrations VALUES(305,'2026_01_11_004202_clean_livraisons_subcategory_permissions',1);
INSERT INTO migrations VALUES(306,'2026_01_11_004300_simplify_livraisons_permissions_to_one_per_item',1);
INSERT INTO migrations VALUES(307,'2026_01_11_073341_migrate_old_ventes_permissions_to_new_structure',1);
INSERT INTO migrations VALUES(308,'2026_01_13_210210_create_parametres_facturation_table',1);
INSERT INTO migrations VALUES(309,'2026_01_15_102952_add_parametres_facturation_permissions',1);
INSERT INTO migrations VALUES(310,'2026_01_16_094106_add_audit_fields_to_sorties_stock_table',1);
INSERT INTO migrations VALUES(311,'2026_01_19_142721_update_creances_permissions_new_system',1);
INSERT INTO migrations VALUES(312,'2026_01_22_182543_add_contact_fields_to_clients_table',1);
INSERT INTO migrations VALUES(313,'2026_01_27_062652_add_modified_fields_to_mouvements_caisse_table',1);
INSERT INTO migrations VALUES(314,'2026_02_04_100000_allow_avoirs_facture_reference_to_factures',1);
INSERT INTO migrations VALUES(315,'2026_02_04_120000_add_facture_type_to_avoirs_table',1);
INSERT INTO migrations VALUES(316,'2026_02_25_120000_fix_paiements_facture_vente_direct_attribution',1);
INSERT INTO migrations VALUES(317,'2026_02_26_100000_add_suivi_creance_id_to_paiements_table',1);
INSERT INTO migrations VALUES(318,'2026_03_04_143658_create_stock_movements_table',1);
INSERT INTO migrations VALUES(319,'2026_03_04_145716_add_stock_follow_permissions',1);
INSERT INTO migrations VALUES(320,'2026_03_04_182756_move_stock_follow_permissions_to_stocks_par_entrepot',1);
INSERT INTO migrations VALUES(321,'2026_03_06_111256_add_manage_billing_formats_permission',1);
INSERT INTO migrations VALUES(322,'2026_03_06_111256_create_billing_formats_table',1);
INSERT INTO migrations VALUES(323,'2026_03_10_220942_add_reference_to_suivi_creances_table',1);
INSERT INTO migrations VALUES(324,'2026_03_10_221046_create_suivi_creance_actions_table',1);
INSERT INTO migrations VALUES(325,'2026_03_10_221206_make_paiements_reference_unique',1);
INSERT INTO migrations VALUES(326,'2026_06_24_000001_add_multi_societe_fields_to_parametre_societes_table',1);
INSERT INTO migrations VALUES(327,'2026_07_26_180000_add_remise_details_to_facture_vente_directs_table',1);
INSERT INTO migrations VALUES(328,'2026_07_26_190000_add_complete_edit_fields_to_proformas',1);
INSERT INTO migrations VALUES(329,'2026_08_13_070000_add_precompte_to_lignes_avoirs_table',1);
INSERT INTO migrations VALUES(330,'2026_09_01_200627_add_packaging_details_to_lignes_entree_stock_table',1);
INSERT INTO migrations VALUES(331,'2026_09_02_222153_add_multiplicateur_to_conditionnements_table',1);
INSERT INTO migrations VALUES(332,'2026_09_03_052338_add_conditionnement_snapshot_to_commercial_document_lines',1);
INSERT INTO migrations VALUES(333,'2026_09_03_053917_add_conditionnement_name_to_conditionnements_table',1);
INSERT INTO migrations VALUES(334,'2026_09_17_193729_preserve_units_and_decimal_quantities_on_lignes_avoirs',1);
INSERT INTO migrations VALUES(335,'2026_09_18_090643_create_user_presences_table',1);
INSERT INTO migrations VALUES(336,'2026_11_07_000001_add_suivi_fields_to_livraisons_table',1);
INSERT INTO migrations VALUES(337,'2026_11_07_000002_create_livraison_points_tables',1);
INSERT INTO migrations VALUES(338,'2026_11_07_000003_add_suivi_livraisons_permission',1);
INSERT INTO migrations VALUES(339,'2026_11_08_000000_add_motif_fields_to_stock_tables',1);
INSERT INTO migrations VALUES(340,'2026_11_08_064419_add_presence_visible_roles_to_parametre_societes_table',1);
INSERT INTO migrations VALUES(341,'2026_11_11_000001_create_tournees_table',1);
INSERT INTO migrations VALUES(342,'2026_11_20_000001_move_suivi_livraisons_permission_to_livraisons',1);
INSERT INTO migrations VALUES(343,'2026_11_22_100000_create_locations_table',1);
INSERT INTO migrations VALUES(344,'2026_11_22_100001_create_ligne_locations_table',1);
INSERT INTO migrations VALUES(345,'2026_11_22_100002_create_location_prolongations_table',1);
INSERT INTO migrations VALUES(346,'2026_11_22_100003_create_ligne_location_prolongations_table',1);
INSERT INTO migrations VALUES(347,'2026_11_22_100004_create_location_retours_table',1);
INSERT INTO migrations VALUES(348,'2026_11_22_100005_create_ligne_location_retours_table',1);
INSERT INTO migrations VALUES(349,'2026_11_22_100006_add_source_location_id_to_documents_tables',1);
INSERT INTO migrations VALUES(350,'2026_11_22_100007_add_location_permissions',1);
INSERT INTO migrations VALUES(351,'2026_11_23_000001_add_fenetre_to_clotures_journalieres_table',1);
INSERT INTO migrations VALUES(352,'2026_11_23_100000_add_motif_fin_to_locations_table',1);
INSERT INTO migrations VALUES(353,'2026_11_23_223038_create_caissier_caisse_table',1);
INSERT INTO migrations VALUES(354,'2026_11_24_000001_create_sync_tables',1);
INSERT INTO migrations VALUES(355,'2026_11_24_000002_add_uuid_to_sync_tables',1);
INSERT INTO migrations VALUES(356,'2026_11_24_000003_add_uuid_foreign_keys_to_sync_tables',1);
INSERT INTO migrations VALUES(357,'2026_11_26_000001_drop_integer_foreign_keys_from_sync_tables',1);
INSERT INTO migrations VALUES(358,'2026_11_26_000824_add_sous_conditionnement_to_conditionnements_table',1);
INSERT INTO migrations VALUES(359,'2026_11_26_000900_add_sous_conditionnement_uuid_to_conditionnements_table',1);
INSERT INTO migrations VALUES(360,'2026_11_27_194300_backfill_uuid_in_user_presences_table',1);
INSERT INTO migrations VALUES(361,'2026_11_27_200000_backfill_import_mapping_foreign_keys',1);
INSERT INTO migrations VALUES(362,'2026_11_27_210000_backfill_import_mapping_foreign_keys_round2',1);
INSERT INTO migrations VALUES(363,'2026_11_27_220000_backfill_import_mapping_foreign_keys_round3',1);
INSERT INTO migrations VALUES(364,'2026_11_27_230000_apply_default_transporteur_to_bordereaux',1);
INSERT INTO migrations VALUES(365,'2026_11_27_240000_backfill_bordereaux_livraison_foreign_keys',1);
INSERT INTO migrations VALUES(366,'2026_11_27_250000_backfill_factures_bons_commande_mappings',1);
INSERT INTO migrations VALUES(367,'2026_11_27_260000_backfill_proforma_id_from_reference',1);
INSERT INTO migrations VALUES(368,'2026_11_28_000000_add_missing_uuid_columns_to_factures',1);
INSERT INTO migrations VALUES(369,'2026_11_28_010000_backfill_proformas_foreign_keys',1);
INSERT INTO migrations VALUES(370,'2026_11_28_020000_add_missing_uuid_columns_to_remaining_tables',1);
INSERT INTO migrations VALUES(371,'2026_11_28_030000_drop_caissier_caisse_uuid_columns',1);
INSERT INTO migrations VALUES(372,'2026_11_28_040000_add_uuid_columns_to_polymorphic_and_remaining_tables',1);
INSERT INTO migrations VALUES(373,'2026_11_28_050000_repair_remaining_uuid_backfills',1);
INSERT INTO migrations VALUES(374,'2026_11_28_073021_clear_orphan_legacy_uuid_ids',1);
INSERT INTO migrations VALUES(375,'2026_11_30_000000_expand_suivi_creances_reference',1);
INSERT INTO migrations VALUES(376,'2026_11_30_105528_add_ville_libre_to_locations_table',1);
INSERT INTO migrations VALUES(377,'2026_11_30_165227_create_exploitation_sites_table',1);
INSERT INTO migrations VALUES(378,'2026_11_30_165228_create_exploitation_biens_table',1);
INSERT INTO migrations VALUES(379,'2026_11_30_165229_create_exploitations_table',1);
INSERT INTO migrations VALUES(380,'2026_11_30_165231_create_exploitation_lignes_table',1);
INSERT INTO migrations VALUES(381,'2026_11_30_165232_add_exploitation_columns_to_sorties_stock_table',1);
INSERT INTO migrations VALUES(382,'2026_11_30_165233_add_exploitation_permissions',1);
INSERT INTO migrations VALUES(383,'2026_11_30_165633_create_exploitation_bs_lignes_table',1);
INSERT INTO migrations VALUES(384,'2026_11_30_165634_drop_exploitation_biens_table',1);
INSERT INTO migrations VALUES(385,'2026_12_01_000000_add_date_echeance_to_locations',1);
INSERT INTO migrations VALUES(386,'2026_12_01_000001_add_date_echeance_to_location_prolongations',1);
INSERT INTO migrations VALUES(387,'2026_12_01_000001_create_projets_table',1);
INSERT INTO migrations VALUES(388,'2026_12_01_000002_create_etapes_projet_table',1);
INSERT INTO migrations VALUES(389,'2026_12_01_000003_create_taches_projet_table',1);
INSERT INTO migrations VALUES(390,'2026_12_01_000004_create_tache_utilisateur_table',1);
INSERT INTO migrations VALUES(391,'2026_12_01_000005_create_tache_articles_table',1);
INSERT INTO migrations VALUES(392,'2026_12_01_000006_create_rapports_cloture_table',1);
INSERT INTO migrations VALUES(393,'2026_12_01_000007_create_evenements_projet_table',1);
INSERT INTO migrations VALUES(394,'2026_12_01_000008_create_sequences_documents_table',1);
INSERT INTO migrations VALUES(395,'2026_12_01_000009_add_projet_fields_to_stock_tables',1);
INSERT INTO migrations VALUES(396,'2026_12_01_191928_add_demarrage_auto_to_taches_projet_table',1);
INSERT INTO migrations VALUES(397,'2026_12_01_192537_change_planned_dates_to_datetime_in_projets_tables',1);
INSERT INTO migrations VALUES(398,'2026_12_01_192703_add_interruption_auto_to_projets_table',1);
INSERT INTO migrations VALUES(399,'2026_12_02_000001_add_archived_at_to_projets_table',1);
INSERT INTO migrations VALUES(400,'2026_12_03_000000_enhance_inventaire_module',2);
INSERT INTO migrations VALUES(401,'2026_12_06_000000_add_type_document_to_entrees_stock_table',3);
INSERT INTO migrations VALUES(402,'2026_12_06_000001_create_achats_module_tables',3);
INSERT INTO migrations VALUES(403,'2026_12_06_000002_add_achats_permissions',3);
INSERT INTO migrations VALUES(404,'2026_12_06_213759_add_masque_to_ordres_achat_table',4);
INSERT INTO migrations VALUES(405,'2026_12_07_000001_move_conditionnement_permissions_to_parametre_stock',5);
INSERT INTO migrations VALUES(406,'2026_12_07_111435_add_company_identity_fields_to_parametre_societes_table',5);
INSERT INTO migrations VALUES(407,'2026_12_07_111903_create_parametre_comptables_table',5);
INSERT INTO migrations VALUES(408,'2026_12_07_121434_add_systeme_to_mode_paiements_table',5);
INSERT INTO migrations VALUES(409,'2026_12_07_133216_create_transporteur_frais_expeditions_table',6);
