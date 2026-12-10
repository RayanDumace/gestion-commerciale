<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('categorie_articles')) {
            return;
        }

        Schema::table('categorie_articles', function (Blueprint $table): void {
            if (! Schema::hasColumn('categorie_articles', 'compte_comptable')) {
                $table->string('compte_comptable')->nullable()->after('conditionnement');
            }
            if (! Schema::hasColumn('categorie_articles', 'perissable')) {
                $table->boolean('perissable')->default(false)->after('duree_conservation');
            }
            if (! Schema::hasColumn('categorie_articles', 'methode_valorisation')) {
                $table->string('methode_valorisation', 30)->nullable()->after('perissable');
            }
            if (! Schema::hasColumn('categorie_articles', 'gestion_lot')) {
                $table->boolean('gestion_lot')->default(false)->after('methode_valorisation');
            }
            if (! Schema::hasColumn('categorie_articles', 'prefixe_lot')) {
                $table->string('prefixe_lot', 50)->nullable()->after('gestion_lot');
            }
            if (! Schema::hasColumn('categorie_articles', 'section_analytique')) {
                $table->string('section_analytique')->nullable()->after('prefixe_lot');
            }
            if (! Schema::hasColumn('categorie_articles', 'code_analytique')) {
                $table->string('code_analytique')->nullable()->after('section_analytique');
            }
            if (! Schema::hasColumn('categorie_articles', 'remises_autorisees')) {
                $table->json('remises_autorisees')->nullable()->after('code_analytique');
            }
            if (! Schema::hasColumn('categorie_articles', 'responsable_nom')) {
                $table->string('responsable_nom')->nullable()->after('responsable_id');
            }
            if (! Schema::hasColumn('categorie_articles', 'responsable_contact')) {
                $table->string('responsable_contact')->nullable()->after('responsable_nom');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('categorie_articles')) {
            return;
        }

        Schema::table('categorie_articles', function (Blueprint $table): void {
            $columns = [
                'responsable_contact',
                'responsable_nom',
                'remises_autorisees',
                'code_analytique',
                'section_analytique',
                'prefixe_lot',
                'gestion_lot',
                'methode_valorisation',
                'perissable',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('categorie_articles', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
