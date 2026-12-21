<?php

use App\Support\Database\LegacyForeignKey;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $isMysql = DB::getDriverName() === 'mysql';

        LegacyForeignKey::flushCache();

        if (! Schema::hasTable('fournisseurs')) {
            Schema::create('fournisseurs', function (Blueprint $table): void {
                $table->id();
                $table->char('uuid', 36)->unique();
                $table->string('code')->unique();
                $table->string('nom');
                $table->string('abrege')->nullable();
                $table->string('contact_nom')->nullable();
                $table->string('telephone')->nullable();
                $table->string('email')->nullable();
                $table->string('adresse')->nullable();
                $table->unsignedBigInteger('ville_id')->nullable();
                $table->char('ville_uuid', 36)->nullable();
                $table->string('nui')->nullable();
                $table->string('rcc')->nullable();
                $table->string('bp')->nullable();
                $table->string('conditions_paiement')->nullable();
                $table->unsignedInteger('delai_echeance')->default(0);
                $table->decimal('plafond_credit', 15, 2)->default(0);
                $table->decimal('solde', 15, 2)->default(0);
                $table->string('statut')->default('actif');
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('agence_id')->nullable();
                $table->char('agence_uuid', 36)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->char('created_by_uuid', 36)->nullable();
                $table->timestamps();

                $table->index(['statut', 'nom']);
            });
        }

        if (! Schema::hasTable('ordres_achat')) {
            Schema::create('ordres_achat', function (Blueprint $table) use ($isMysql): void {
                $table->id();
                $table->char('uuid', 36)->unique();
                $table->string('numero')->unique();

                LegacyForeignKey::idColumn($table, 'fournisseur_id', 'fournisseurs');
                $table->char('fournisseur_uuid', 36)->nullable();
                $table->unsignedBigInteger('agence_id')->nullable();
                $table->char('agence_uuid', 36)->nullable();
                LegacyForeignKey::idColumn($table, 'entrepot_id', 'agences');
                $table->char('entrepot_uuid', 36)->nullable();
                LegacyForeignKey::idColumn($table, 'caisse_id', 'caisses', true);
                $table->char('caisse_uuid', 36)->nullable();

                $table->date('date_commande');
                $table->date('date_livraison_prevue')->nullable();
                $table->date('date_echeance')->nullable();
                $table->string('mode_reglement')->default('credit');
                $table->decimal('montant_avance', 15, 2)->default(0);

                $table->decimal('total_ht', 15, 2)->default(0);
                $table->decimal('total_tva', 15, 2)->default(0);
                $table->decimal('total_ttc', 15, 2)->default(0);
                $table->decimal('montant_paye', 15, 2)->default(0);
                $table->decimal('montant_avoir', 15, 2)->default(0);

                $table->string('statut')->default('en_attente_validation');
                $table->text('commentaire')->nullable();
                $table->text('motif_rejet')->nullable();
                $table->text('motif_annulation')->nullable();

                $table->unsignedBigInteger('created_by')->nullable();
                $table->char('created_by_uuid', 36)->nullable();
                $table->unsignedBigInteger('valide_par')->nullable();
                $table->char('valide_par_uuid', 36)->nullable();
                $table->timestamp('valide_le')->nullable();
                $table->unsignedBigInteger('rejete_par')->nullable();
                $table->char('rejete_par_uuid', 36)->nullable();
                $table->timestamp('rejete_le')->nullable();
                $table->timestamp('cloture_le')->nullable();
                $table->timestamps();

                $table->index(['statut', 'date_commande']);
                $table->index(['fournisseur_id', 'statut']);
                if (! $isMysql) {
                    $table->foreign('fournisseur_id')->references('id')->on('fournisseurs')->onDelete('restrict');
                    $table->foreign('entrepot_id')->references('id')->on('agences')->onDelete('restrict');
                    $table->foreign('caisse_id')->references('id')->on('caisses')->onDelete('set null');
                }
            });
        }

        if (! Schema::hasTable('lignes_ordre_achat')) {
            Schema::create('lignes_ordre_achat', function (Blueprint $table) use ($isMysql): void {
                $table->id();
                $table->char('uuid', 36)->unique();
                LegacyForeignKey::idColumn($table, 'ordre_achat_id', 'ordres_achat');
                $table->char('ordre_achat_uuid', 36)->nullable();
                LegacyForeignKey::idColumn($table, 'article_id', 'articles');
                $table->char('article_uuid', 36)->nullable();

                $table->string('designation')->nullable();
                $table->decimal('quantite', 15, 3);
                $table->string('unite');
                $table->string('type_saisie')->default('piece');
                $table->decimal('multiplicateur', 15, 4)->default(1);
                $table->string('conditionnement')->nullable();
                $table->decimal('prix_unitaire_ht', 15, 2)->default(0);
                $table->decimal('taux_tva', 5, 2)->default(0);
                $table->decimal('montant_ht', 15, 2)->default(0);
                $table->decimal('montant_tva', 15, 2)->default(0);
                $table->decimal('montant_ttc', 15, 2)->default(0);
                $table->decimal('quantite_recue', 15, 3)->default(0);
                $table->decimal('quantite_endommagee', 15, 3)->default(0);
                $table->decimal('quantite_annulee', 15, 3)->default(0);
                $table->timestamps();

                $table->index(['ordre_achat_id']);
                if (! $isMysql) {
                    $table->foreign('ordre_achat_id')->references('id')->on('ordres_achat')->onDelete('cascade');
                    $table->foreign('article_id')->references('id')->on('articles')->onDelete('restrict');
                }
            });
        }

        if (! Schema::hasTable('receptions_achat')) {
            Schema::create('receptions_achat', function (Blueprint $table) use ($isMysql): void {
                $table->id();
                $table->char('uuid', 36)->unique();
                $table->string('numero')->unique();
                LegacyForeignKey::idColumn($table, 'ordre_achat_id', 'ordres_achat');
                $table->char('ordre_achat_uuid', 36)->nullable();
                LegacyForeignKey::idColumn($table, 'entrepot_id', 'agences');
                $table->char('entrepot_uuid', 36)->nullable();
                LegacyForeignKey::idColumn($table, 'entree_stock_id', 'entrees_stock', true);
                $table->char('entree_stock_uuid', 36)->nullable();

                $table->date('date_reception');
                $table->string('statut')->default('validee');
                $table->decimal('montant_avoir', 15, 2)->default(0);
                $table->text('commentaire')->nullable();

                $table->unsignedBigInteger('created_by')->nullable();
                $table->char('created_by_uuid', 36)->nullable();
                $table->unsignedBigInteger('valide_par')->nullable();
                $table->char('valide_par_uuid', 36)->nullable();
                $table->timestamp('valide_le')->nullable();
                $table->timestamps();

                $table->index(['ordre_achat_id', 'date_reception']);
                if (! $isMysql) {
                    $table->foreign('ordre_achat_id')->references('id')->on('ordres_achat')->onDelete('cascade');
                    $table->foreign('entrepot_id')->references('id')->on('agences')->onDelete('restrict');
                    $table->foreign('entree_stock_id')->references('id')->on('entrees_stock')->onDelete('set null');
                }
            });
        }

        if (! Schema::hasTable('lignes_reception_achat')) {
            Schema::create('lignes_reception_achat', function (Blueprint $table) use ($isMysql): void {
                $table->id();
                $table->char('uuid', 36)->unique();
                LegacyForeignKey::idColumn($table, 'reception_achat_id', 'receptions_achat');
                $table->char('reception_achat_uuid', 36)->nullable();
                LegacyForeignKey::idColumn($table, 'ligne_ordre_achat_id', 'lignes_ordre_achat');
                $table->char('ligne_ordre_achat_uuid', 36)->nullable();
                LegacyForeignKey::idColumn($table, 'article_id', 'articles');
                $table->char('article_uuid', 36)->nullable();

                $table->decimal('quantite_commandee', 15, 3)->default(0);
                $table->decimal('quantite_recue', 15, 3)->default(0);
                $table->decimal('quantite_endommagee', 15, 3)->default(0);
                $table->decimal('quantite_manquante', 15, 3)->default(0);
                $table->decimal('prix_unitaire_ht', 15, 2)->default(0);
                $table->decimal('taux_tva', 5, 2)->default(0);
                $table->decimal('montant_ht', 15, 2)->default(0);
                $table->decimal('montant_ttc', 15, 2)->default(0);
                $table->timestamps();

                $table->index(['reception_achat_id']);
                if (! $isMysql) {
                    $table->foreign('reception_achat_id')->references('id')->on('receptions_achat')->onDelete('cascade');
                    $table->foreign('ligne_ordre_achat_id')->references('id')->on('lignes_ordre_achat')->onDelete('cascade');
                    $table->foreign('article_id')->references('id')->on('articles')->onDelete('restrict');
                }
            });
        }

        if (! Schema::hasTable('paiements_fournisseurs')) {
            Schema::create('paiements_fournisseurs', function (Blueprint $table) use ($isMysql): void {
                $table->id();
                $table->char('uuid', 36)->unique();
                LegacyForeignKey::idColumn($table, 'fournisseur_id', 'fournisseurs');
                $table->char('fournisseur_uuid', 36)->nullable();
                LegacyForeignKey::idColumn($table, 'ordre_achat_id', 'ordres_achat', true);
                $table->char('ordre_achat_uuid', 36)->nullable();
                LegacyForeignKey::idColumn($table, 'caisse_id', 'caisses', true);
                $table->char('caisse_uuid', 36)->nullable();
                LegacyForeignKey::idColumn($table, 'mouvement_caisse_id', 'mouvements_caisse', true);
                $table->char('mouvement_caisse_uuid', 36)->nullable();

                $table->decimal('montant', 15, 2);
                $table->string('type')->default('solde');
                $table->string('mode_paiement')->default('espece');
                $table->string('reference')->nullable();
                $table->date('date_paiement');
                $table->text('notes')->nullable();

                $table->unsignedBigInteger('created_by')->nullable();
                $table->char('created_by_uuid', 36)->nullable();
                $table->timestamps();

                $table->index(['fournisseur_id', 'date_paiement']);
                if (! $isMysql) {
                    $table->foreign('fournisseur_id')->references('id')->on('fournisseurs')->onDelete('restrict');
                    $table->foreign('ordre_achat_id')->references('id')->on('ordres_achat')->onDelete('set null');
                    $table->foreign('caisse_id')->references('id')->on('caisses')->onDelete('set null');
                    $table->foreign('mouvement_caisse_id')->references('id')->on('mouvements_caisse')->onDelete('set null');
                }
            });
        }

        if ($isMysql) {
            LegacyForeignKey::addIfMissing('ordres_achat', 'fournisseur_id', 'fournisseurs', 'restrict');
            LegacyForeignKey::addIfMissing('ordres_achat', 'entrepot_id', 'agences', 'restrict');
            LegacyForeignKey::addIfMissing('ordres_achat', 'caisse_id', 'caisses', 'set null');

            LegacyForeignKey::addIfMissing('lignes_ordre_achat', 'ordre_achat_id', 'ordres_achat', 'cascade');
            LegacyForeignKey::addIfMissing('lignes_ordre_achat', 'article_id', 'articles', 'restrict');

            LegacyForeignKey::addIfMissing('receptions_achat', 'ordre_achat_id', 'ordres_achat', 'cascade');
            LegacyForeignKey::addIfMissing('receptions_achat', 'entrepot_id', 'agences', 'restrict');
            LegacyForeignKey::addIfMissing('receptions_achat', 'entree_stock_id', 'entrees_stock', 'set null');

            LegacyForeignKey::addIfMissing('lignes_reception_achat', 'reception_achat_id', 'receptions_achat', 'cascade');
            LegacyForeignKey::addIfMissing('lignes_reception_achat', 'ligne_ordre_achat_id', 'lignes_ordre_achat', 'cascade');
            LegacyForeignKey::addIfMissing('lignes_reception_achat', 'article_id', 'articles', 'restrict');

            LegacyForeignKey::addIfMissing('paiements_fournisseurs', 'fournisseur_id', 'fournisseurs', 'restrict');
            LegacyForeignKey::addIfMissing('paiements_fournisseurs', 'ordre_achat_id', 'ordres_achat', 'set null');
            LegacyForeignKey::addIfMissing('paiements_fournisseurs', 'caisse_id', 'caisses', 'set null');
            LegacyForeignKey::addIfMissing('paiements_fournisseurs', 'mouvement_caisse_id', 'mouvements_caisse', 'set null');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lignes_reception_achat');
        Schema::dropIfExists('receptions_achat');
        Schema::dropIfExists('paiements_fournisseurs');
        Schema::dropIfExists('lignes_ordre_achat');
        Schema::dropIfExists('ordres_achat');
        Schema::dropIfExists('fournisseurs');
    }
};
