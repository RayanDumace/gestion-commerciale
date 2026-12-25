<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('axes_analytiques', function (Blueprint $table): void {
            if (! Schema::hasColumn('axes_analytiques', 'type_axe')) {
                $table->string('type_axe', 30)->default('centre_cout')->after('libelle');
            } // centre_cout, centre_profit, activite, projet, geographique
            if (! Schema::hasColumn('axes_analytiques', 'description')) {
                $table->string('description')->nullable()->after('type_axe');
            }
            if (! Schema::hasColumn('axes_analytiques', 'plan_code')) {
                $table->string('plan_code', 30)->nullable()->after('description');
            }
            if (! Schema::hasColumn('axes_analytiques', 'structure_niveaux')) {
                $table->text('structure_niveaux')->nullable()->after('plan_code');
            } // JSON ex: [2,2,2]
            if (! Schema::hasColumn('axes_analytiques', 'longueur_code')) {
                $table->unsignedSmallInteger('longueur_code')->nullable()->after('structure_niveaux');
            }
            if (! Schema::hasColumn('axes_analytiques', 'obligatoire')) {
                $table->boolean('obligatoire')->default(false)->after('longueur_code');
            }
            if (! Schema::hasColumn('axes_analytiques', 'report_a_nouveau')) {
                $table->boolean('report_a_nouveau')->default(true)->after('obligatoire');
            }
            if (! Schema::hasColumn('axes_analytiques', 'cloture_automatique')) {
                $table->boolean('cloture_automatique')->default(false)->after('report_a_nouveau');
            }
        });

        Schema::table('sections_analytiques', function (Blueprint $table): void {
            if (! Schema::hasColumn('sections_analytiques', 'parent_uuid')) {
                $table->uuid('parent_uuid')->nullable()->index()->after('axe_uuid');
            }
            if (! Schema::hasColumn('sections_analytiques', 'niveau')) {
                $table->unsignedSmallInteger('niveau')->default(1)->after('parent_uuid');
            }
            if (! Schema::hasColumn('sections_analytiques', 'type_section')) {
                $table->string('type_section', 30)->default('principale')->after('niveau');
            } // principale, auxiliaire, regroupement
            if (! Schema::hasColumn('sections_analytiques', 'sens')) {
                $table->string('sens', 10)->default('debit')->after('type_section');
            } // debit, credit, mixte
            if (! Schema::hasColumn('sections_analytiques', 'report_a_nouveau')) {
                $table->boolean('report_a_nouveau')->default(false)->after('sens');
            }
            if (! Schema::hasColumn('sections_analytiques', 'solde_ouverture')) {
                $table->decimal('solde_ouverture', 18, 2)->default(0)->after('report_a_nouveau');
            }
            if (! Schema::hasColumn('sections_analytiques', 'accepte_saisie')) {
                $table->boolean('accepte_saisie')->default(true)->after('solde_ouverture');
            }
        });

        if (! Schema::hasTable('ventilations_analytiques')) {
            Schema::create('ventilations_analytiques', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->uuid('societe_uuid')->nullable()->index();
                $table->string('code', 40)->index();
                $table->string('libelle');
                $table->string('compte_general', 20)->nullable()->index(); // si lié à un compte
                $table->uuid('axe_uuid')->nullable()->index();
                $table->string('type_repartition', 20)->default('pourcentage'); // pourcentage, montant, quantite
                $table->boolean('actif')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ventilations_analytiques_lignes')) {
            Schema::create('ventilations_analytiques_lignes', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->uuid('ventilation_uuid')->index();
                $table->uuid('section_analytique_uuid')->index();
                $table->decimal('pourcentage', 8, 4)->nullable();
                $table->decimal('montant_fixe', 18, 2)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('lignes_ecritures_analytiques')) {
            Schema::create('lignes_ecritures_analytiques', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->uuid('ligne_ecriture_uuid')->index();
                $table->uuid('ecriture_uuid')->nullable()->index();
                $table->uuid('axe_uuid')->nullable()->index();
                $table->uuid('section_analytique_uuid')->index();
                $table->decimal('montant', 18, 2);
                $table->decimal('pourcentage', 8, 4)->nullable();
                $table->string('sens', 10)->default('debit'); // debit/credit
                $table->string('libelle')->nullable();
                $table->date('date_ecriture')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lignes_ecritures_analytiques');
        Schema::dropIfExists('ventilations_analytiques_lignes');
        Schema::dropIfExists('ventilations_analytiques');
        // colonnes non supprimées (SQLite)
    }
};
