<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('comptes_auxiliaires')) {
            Schema::create('comptes_auxiliaires', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->uuid('societe_uuid')->nullable()->index();
                $table->string('type_tiers', 30); // client, fournisseur, salarie, autre
                $table->uuid('tiers_uuid')->nullable()->index();
                $table->string('code', 30)->index();
                $table->string('compte_collectif', 20)->index(); // 411, 401...
                $table->string('intitule');
                $table->boolean('actif')->default(true);
                $table->timestamps();
                $table->index(['societe_uuid', 'compte_collectif', 'code'], 'comptes_aux_societe_collectif_code_idx');
            });
        }

        if (! Schema::hasTable('lettrages_comptables')) {
            Schema::create('lettrages_comptables', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->uuid('societe_uuid')->nullable()->index();
                $table->string('code', 30)->index();
                $table->uuid('compte_auxiliaire_uuid')->nullable()->index();
                $table->string('compte_collectif', 20)->nullable()->index();
                $table->date('date_lettrage')->nullable();
                $table->string('statut', 20)->default('partiel'); // partiel, solde
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('axes_analytiques')) {
            Schema::create('axes_analytiques', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->uuid('societe_uuid')->nullable()->index();
                $table->string('code', 20);
                $table->string('libelle');
                $table->boolean('actif')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('sections_analytiques')) {
            Schema::create('sections_analytiques', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->uuid('axe_uuid')->nullable()->index();
                $table->uuid('societe_uuid')->nullable()->index();
                $table->string('code', 30);
                $table->string('libelle');
                $table->boolean('actif')->default(true);
                $table->timestamps();
                $table->index(['societe_uuid', 'axe_uuid', 'code'], 'sections_analytique_societe_axe_code_idx');
            });
        }

        if (! Schema::hasTable('budgets')) {
            Schema::create('budgets', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->uuid('societe_uuid')->nullable()->index();
                $table->uuid('exercice_uuid')->nullable()->index();
                $table->string('code', 30);
                $table->string('libelle');
                $table->string('statut', 20)->default('actif');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('lignes_budget')) {
            Schema::create('lignes_budget', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->uuid('budget_uuid')->index();
                $table->string('compte', 20)->index();
                $table->uuid('section_analytique_uuid')->nullable()->index();
                $table->string('periode', 7)->nullable(); // YYYY-MM
                $table->decimal('montant_prevu', 18, 2)->default(0);
                $table->decimal('montant_realise', 18, 2)->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('immobilisations')) {
            Schema::create('immobilisations', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->uuid('societe_uuid')->nullable()->index();
                $table->string('code', 30)->index();
                $table->string('libelle');
                $table->string('compte_immobilisation', 20)->index(); // 2xxx
                $table->string('compte_amortissement', 20)->nullable(); // 28xx
                $table->string('compte_dotation', 20)->nullable(); // 68x
                $table->date('date_acquisition');
                $table->date('date_mise_en_service')->nullable();
                $table->decimal('valeur_brute', 18, 2);
                $table->decimal('valeur_residuelle', 18, 2)->default(0);
                $table->unsignedInteger('duree_mois');
                $table->string('methode', 20)->default('lineaire');
                $table->string('statut', 20)->default('actif');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('amortissements_immobilisations')) {
            Schema::create('amortissements_immobilisations', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->uuid('immobilisation_uuid')->index();
                $table->uuid('ecriture_uuid')->nullable()->index();
                $table->date('date_echeance');
                $table->decimal('montant', 18, 2);
                $table->decimal('cumul', 18, 2)->default(0);
                $table->decimal('vnc', 18, 2)->default(0);
                $table->string('statut', 20)->default('prevu'); // prevu, comptabilise
                $table->timestamps();
            });
        }

        Schema::table('lignes_ecritures', function (Blueprint $table): void {
            if (! Schema::hasColumn('lignes_ecritures', 'section_analytique_uuid')) {
                $table->uuid('section_analytique_uuid')->nullable()->index();
            }
            if (! Schema::hasColumn('lignes_ecritures', 'axe_analytique_uuid')) {
                $table->uuid('axe_analytique_uuid')->nullable()->index();
            }
            if (! Schema::hasColumn('lignes_ecritures', 'budget_ligne_uuid')) {
                $table->uuid('budget_ligne_uuid')->nullable()->index();
            }
            if (! Schema::hasColumn('lignes_ecritures', 'immobilisation_uuid')) {
                $table->uuid('immobilisation_uuid')->nullable()->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('lignes_ecritures', function (Blueprint $table): void {
            foreach (['section_analytique_uuid', 'axe_analytique_uuid', 'budget_ligne_uuid', 'immobilisation_uuid'] as $col) {
                if (Schema::hasColumn('lignes_ecritures', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('amortissements_immobilisations');
        Schema::dropIfExists('immobilisations');
        Schema::dropIfExists('lignes_budget');
        Schema::dropIfExists('budgets');
        Schema::dropIfExists('sections_analytiques');
        Schema::dropIfExists('axes_analytiques');
        Schema::dropIfExists('lettrages_comptables');
        Schema::dropIfExists('comptes_auxiliaires');
    }
};
