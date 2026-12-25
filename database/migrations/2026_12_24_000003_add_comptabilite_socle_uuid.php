<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection($this->getConnection());

        $schema->table('ecritures_comptables', function (Blueprint $table): void {
            $table->string('journal_uuid', 36)->nullable()->index();
            $table->unsignedBigInteger('journal_id')->nullable()->index();
            $table->string('exercice_uuid', 36)->nullable()->index();
            $table->unsignedBigInteger('exercice_id')->nullable()->index();
            $table->string('periode_uuid', 36)->nullable()->index();
            $table->unsignedBigInteger('periode_id')->nullable()->index();
            $table->string('societe_uuid', 36)->nullable()->index();
            $table->unsignedBigInteger('societe_id')->nullable()->index();
            $table->string('agence_uuid', 36)->nullable()->index();
            $table->unsignedBigInteger('agence_id')->nullable()->index();
            $table->string('piece', 100)->nullable();
            $table->date('piece_date')->nullable();
            $table->date('date_valeur')->nullable();
            $table->dateTime('date_saisie')->nullable();
            $table->dateTime('date_validation')->nullable();
            $table->string('utilisateur_saisie_uuid', 36)->nullable();
            $table->unsignedBigInteger('utilisateur_saisie_id')->nullable();
            $table->string('utilisateur_validation_uuid', 36)->nullable();
            $table->unsignedBigInteger('utilisateur_validation_id')->nullable();
            $table->string('devise', 10)->nullable()->default('XAF');
            $table->decimal('montant_devise', 15, 2)->nullable();
            $table->decimal('taux_change', 15, 6)->nullable();
            $table->string('lot_import_uuid', 36)->nullable();
            $table->unsignedInteger('numero_sequence')->nullable();
            $table->string('hash', 64)->nullable();
            $table->string('hash_precedent', 64)->nullable();
            $table->string('ecriture_origine_uuid', 36)->nullable();
            $table->text('motif_annulation')->nullable();
            $table->boolean('verrouillee')->default(false);
        });

        $schema->table('lignes_ecritures', function (Blueprint $table): void {
            $table->string('journal_uuid', 36)->nullable()->index();
            $table->string('auxiliaire_uuid', 36)->nullable();
            $table->string('auxiliaire_code', 50)->nullable();
            $table->string('compte_collectif', 20)->nullable();
            $table->string('lettrage_uuid', 36)->nullable()->index();
            $table->date('date_lettrage')->nullable();
        });

        if (! $schema->hasTable('exercices_comptables')) {
            $schema->create('exercices_comptables', function (Blueprint $table): void {
                $table->id();
                $table->string('uuid', 36)->unique();
                $table->string('societe_uuid', 36)->nullable()->index();
                $table->unsignedBigInteger('societe_id')->nullable()->index();
                $table->string('libelle', 100);
                $table->date('date_debut');
                $table->date('date_fin');
                $table->string('statut', 20)->default('ouvert');
                $table->dateTime('cloture_at')->nullable();
                $table->string('cloture_par_uuid', 36)->nullable();
                $table->string('created_by_uuid', 36)->nullable();
                $table->timestamps();
                $table->index(['societe_uuid', 'date_debut', 'date_fin']);
            });
        }

        if (! $schema->hasTable('periodes_comptables')) {
            $schema->create('periodes_comptables', function (Blueprint $table): void {
                $table->id();
                $table->string('uuid', 36)->unique();
                $table->string('exercice_uuid', 36)->nullable()->index();
                $table->unsignedBigInteger('exercice_id')->nullable()->index();
                $table->string('libelle', 100);
                $table->date('date_debut');
                $table->date('date_fin');
                $table->string('statut', 20)->default('ouverte');
                $table->boolean('verroulee')->default(false);
                $table->dateTime('verrouille_at')->nullable();
                $table->string('verrouille_par_uuid', 36)->nullable();
                $table->dateTime('date_edition')->nullable();
                $table->dateTime('cloture_at')->nullable();
                $table->timestamps();
                $table->index(['exercice_uuid', 'date_debut', 'date_fin']);
            });
        }

        if (! $schema->hasTable('journal_technique_audits')) {
            $schema->create('journal_technique_audits', function (Blueprint $table): void {
                $table->id();
                $table->string('uuid', 36)->unique();
                $table->string('societe_uuid', 36)->nullable()->index();
                $table->string('table_cible', 100);
                $table->string('enregistrement_uuid', 36)->nullable()->index();
                $table->string('action', 50)->index();
                $table->json('valeurs_avant')->nullable();
                $table->json('valeurs_apres')->nullable();
                $table->unsignedBigInteger('utilisateur_id')->nullable();
                $table->string('utilisateur_uuid', 36)->nullable()->index();
                $table->string('ip', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->dateTime('horodatage')->index();
                $table->string('hash', 64)->nullable();
                $table->string('hash_precedent', 64)->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }

        if (! $schema->hasTable('remises_fec')) {
            $schema->create('remises_fec', function (Blueprint $table): void {
                $table->id();
                $table->string('uuid', 36)->unique();
                $table->string('societe_uuid', 36)->nullable()->index();
                $table->string('exercice_uuid', 36)->nullable()->index();
                $table->date('periode_debut');
                $table->date('periode_fin');
                $table->dateTime('date_remise');
                $table->string('utilisateur_uuid', 36)->nullable();
                $table->string('fichier_path')->nullable();
                $table->string('sha256', 64)->nullable();
                $table->string('manifeste_path')->nullable();
                $table->string('statut_gel', 20)->default('actif');
                $table->dateTime('gel_at')->nullable();
                $table->string('gel_par_uuid', 36)->nullable();
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('pieces_justificatives')) {
            $schema->create('pieces_justificatives', function (Blueprint $table): void {
                $table->id();
                $table->string('uuid', 36)->unique();
                $table->string('societe_uuid', 36)->nullable()->index();
                $table->string('source_type', 100)->nullable();
                $table->string('source_uuid', 36)->nullable()->index();
                $table->string('ecriture_uuid', 36)->nullable()->index();
                $table->string('libelle', 255);
                $table->string('chemin')->nullable();
                $table->string('mime', 100)->nullable();
                $table->string('sha256', 64)->nullable();
                $table->date('date_piece')->nullable();
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('etats_generes')) {
            $schema->create('etats_generes', function (Blueprint $table): void {
                $table->id();
                $table->string('uuid', 36)->unique();
                $table->string('societe_uuid', 36)->nullable()->index();
                $table->string('type', 50)->index();
                $table->date('periode_debut')->nullable();
                $table->date('periode_fin')->nullable();
                $table->string('numero', 50)->nullable();
                $table->dateTime('date_edition');
                $table->unsignedInteger('version')->default(1);
                $table->string('fichier_hash', 64)->nullable();
                $table->string('utilisateur_uuid', 36)->nullable();
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('parametres_comptabilisation')) {
            $schema->create('parametres_comptabilisation', function (Blueprint $table): void {
                $table->id();
                $table->string('uuid', 36)->unique();
                $table->string('societe_uuid', 36)->nullable()->index();
                $table->string('cle', 150);
                $table->text('valeur')->nullable();
                $table->string('type', 20)->default('string');
                $table->boolean('actif')->default(true);
                $table->unsignedInteger('version')->default(1);
                $table->text('description')->nullable();
                $table->string('created_by_uuid', 36)->nullable();
                $table->timestamps();
                $table->unique(['societe_uuid', 'cle', 'version'], 'param_compta_societe_cle_version_unique');
            });
        }
    }

    public function down(): void
    {
        $schema = Schema::connection($this->getConnection());

        foreach ([
            'parametres_comptabilisation', 'etats_generes', 'pieces_justificatives',
            'remises_fec', 'journal_technique_audits', 'periodes_comptables', 'exercices_comptables',
        ] as $table) {
            $schema->dropIfExists($table);
        }

        if ($schema->hasTable('lignes_ecritures')) {
            $schema->table('lignes_ecritures', function (Blueprint $table): void {
                $table->dropColumn([
                    'journal_uuid', 'auxiliaire_uuid', 'auxiliaire_code',
                    'compte_collectif', 'lettrage_uuid', 'date_lettrage',
                ]);
            });
        }

        if ($schema->hasTable('ecritures_comptables')) {
            $schema->table('ecritures_comptables', function (Blueprint $table): void {
                $table->dropColumn([
                    'journal_uuid', 'journal_id', 'exercice_uuid', 'exercice_id',
                    'periode_uuid', 'periode_id', 'societe_uuid', 'societe_id',
                    'agence_uuid', 'agence_id', 'piece', 'piece_date', 'date_valeur',
                    'date_saisie', 'date_validation', 'utilisateur_saisie_uuid',
                    'utilisateur_saisie_id', 'utilisateur_validation_uuid',
                    'utilisateur_validation_id', 'devise', 'montant_devise', 'taux_change',
                    'lot_import_uuid', 'numero_sequence', 'hash', 'hash_precedent',
                    'ecriture_origine_uuid', 'motif_annulation', 'verrouillee',
                ]);
            });
        }
    }
};
